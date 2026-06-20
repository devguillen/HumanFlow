<?php

namespace App\Services;

use App\Events\Vacation\VacationApproved;
use App\Events\Vacation\VacationRejected;
use App\Events\Vacation\VacationRequested;
use App\Exceptions\BusinessException;
use App\Models\Employee;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VacationService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly WorkflowService $workflowService,
    ) {}

    public function request(Employee $employee, array $data): Vacation
    {
        return DB::transaction(function () use ($employee, $data) {
            $startDate = Carbon::parse($data['start_date']);
            $endDate   = Carbon::parse($data['end_date']);
            $daysSold  = (int) ($data['days_sold'] ?? 0);

            $workingDays = $this->calculateWorkingDays($startDate, $endDate);

            $this->validateVacationRequest($employee, $startDate, $endDate, $workingDays, $daysSold);
            $this->checkConflicts($employee->id, $startDate, $endDate);

            $entitlement = $this->getAvailableEntitlement($employee->id, $workingDays + $daysSold);

            $vacation = Vacation::create([
                'uuid'          => \Illuminate\Support\Str::uuid(),
                'employee_id'   => $employee->id,
                'entitlement_id'=> $entitlement->id,
                'requested_by'  => auth()->id(),
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'working_days'  => $workingDays,
                'days_sold'     => $daysSold,
                'notes'         => $data['notes'] ?? null,
                'status'        => 'pending',
            ]);

            $this->workflowService->startWorkflow($vacation, 'vacation', auth()->user());

            event(new VacationRequested($vacation));
            $this->auditService->log('vacation.requested', 'Vacation', (string) $vacation->id);

            return $vacation->load(['employee', 'entitlement', 'approvalRequest']);
        });
    }

    public function approveByManager(Vacation $vacation, string $comments = ''): Vacation
    {
        if ($vacation->status !== 'pending') {
            throw new BusinessException('Esta solicitação não está pendente de aprovação do gestor.');
        }

        return DB::transaction(function () use ($vacation, $comments) {
            $vacation->update(['status' => 'approved_manager']);

            $this->workflowService->advanceWorkflow($vacation->approvalRequest, auth()->user(), 'approved', $comments);

            event(new VacationApproved($vacation, 'manager'));
            $this->auditService->log('vacation.approved_manager', 'Vacation', (string) $vacation->id);

            return $vacation->refresh();
        });
    }

    public function approveByHr(Vacation $vacation, string $comments = ''): Vacation
    {
        if ($vacation->status !== 'approved_manager') {
            throw new BusinessException('Esta solicitação precisa de aprovação do gestor primeiro.');
        }

        return DB::transaction(function () use ($vacation, $comments) {
            $vacation->update(['status' => 'approved_hr']);

            $entitlement = $vacation->entitlement;
            $entitlement->increment('days_taken', $vacation->working_days);
            $entitlement->increment('days_sold', $vacation->days_sold);
            $this->updateEntitlementStatus($entitlement);

            $vacation->employee->update(['status' => 'on_vacation']);

            $this->workflowService->completeWorkflow($vacation->approvalRequest, auth()->user(), 'approved', $comments);

            event(new VacationApproved($vacation, 'hr'));
            $this->auditService->log('vacation.approved_hr', 'Vacation', (string) $vacation->id);

            return $vacation->refresh();
        });
    }

    public function reject(Vacation $vacation, string $reason): Vacation
    {
        if (!$vacation->isPending()) {
            throw new BusinessException('Não é possível rejeitar esta solicitação no estado atual.');
        }

        return DB::transaction(function () use ($vacation, $reason) {
            $vacation->update(['status' => 'rejected']);

            $this->workflowService->completeWorkflow($vacation->approvalRequest, auth()->user(), 'rejected', $reason);

            event(new VacationRejected($vacation, $reason));
            $this->auditService->log('vacation.rejected', 'Vacation', (string) $vacation->id);

            return $vacation->refresh();
        });
    }

    public function getCalendar(int $companyId, int $year, int $month): array
    {
        $vacations = Vacation::with(['employee:id,full_name,photo_url,department_id', 'employee.department:id,name'])
            ->whereHas('employee', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'approved_hr')
            ->where(function ($q) use ($year, $month) {
                $q->whereYear('start_date', $year)->whereMonth('start_date', $month)
                  ->orWhereYear('end_date', $year)->whereMonth('end_date', $month);
            })
            ->get();

        return $vacations->map(fn($v) => [
            'id'         => $v->id,
            'employee'   => $v->employee->display_name,
            'department' => $v->employee->department?->name,
            'start'      => $v->start_date->format('Y-m-d'),
            'end'        => $v->end_date->format('Y-m-d'),
            'days'       => $v->working_days,
        ])->toArray();
    }

    // ─── Private ────────────────────────────────────────────────────────────

    private function calculateWorkingDays(Carbon $start, Carbon $end): int
    {
        $days = 0;
        $current = $start->copy();
        while ($current->lte($end)) {
            if (!$current->isWeekend()) {
                $days++;
            }
            $current->addDay();
        }
        return $days;
    }

    private function validateVacationRequest(
        Employee $employee,
        Carbon $start,
        Carbon $end,
        int $workingDays,
        int $daysSold
    ): void {
        if ($start->lte(now())) {
            throw new BusinessException('A data de início deve ser futura.');
        }

        $minNotice = config('humanflow.vacation.min_days_notice', 30);
        if (now()->diffInDays($start) < $minNotice) {
            throw new BusinessException("Solicitação deve ser feita com {$minNotice} dias de antecedência.");
        }

        $minDays = config('humanflow.vacation.min_split_days', 14);
        if ($workingDays < $minDays) {
            throw new BusinessException("Período mínimo de férias é de {$minDays} dias úteis.");
        }

        if ($daysSold > 10) {
            throw new BusinessException('Máximo de 10 dias podem ser convertidos em abono pecuniário.');
        }

        $this->getAvailableEntitlement($employee->id, $workingDays + $daysSold);
    }

    private function checkConflicts(int $employeeId, Carbon $start, Carbon $end): void
    {
        $conflict = Vacation::where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved_manager', 'approved_hr'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_date', [$start, $end])
                  ->orWhereBetween('end_date', [$start, $end])
                  ->orWhere(fn($q) => $q->where('start_date', '<=', $start)->where('end_date', '>=', $end));
            })
            ->exists();

        if ($conflict) {
            throw new BusinessException('Já existe uma solicitação de férias para este período.');
        }
    }

    private function getAvailableEntitlement(int $employeeId, int $daysNeeded): VacationEntitlement
    {
        $entitlement = VacationEntitlement::where('employee_id', $employeeId)
            ->whereIn('status', ['available', 'partial'])
            ->orderBy('acquisition_start')
            ->first();

        if (!$entitlement) {
            throw new BusinessException('Funcionário não possui saldo de férias disponível.');
        }

        if ($entitlement->days_balance < $daysNeeded) {
            throw new BusinessException(
                "Saldo insuficiente. Disponível: {$entitlement->days_balance} dias. Solicitado: {$daysNeeded} dias."
            );
        }

        return $entitlement;
    }

    private function updateEntitlementStatus(VacationEntitlement $entitlement): void
    {
        $entitlement->refresh();
        $status = match(true) {
            $entitlement->days_balance === 0 => 'exhausted',
            $entitlement->days_taken > 0     => 'partial',
            default                          => 'available',
        };
        $entitlement->update(['status' => $status]);
    }
}
