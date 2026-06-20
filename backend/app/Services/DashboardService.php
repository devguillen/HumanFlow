<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Vacation;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employeeRepository,
    ) {}

    public function getExecutiveDashboard(int $companyId): array
    {
        return Cache::remember("dashboard.executive.{$companyId}", 300, function () use ($companyId) {
            return [
                'kpis'              => $this->getKpis($companyId),
                'pending_actions'   => $this->getPendingActions($companyId),
                'vacation_calendar' => $this->getUpcomingVacations($companyId),
                'headcount_by_dept' => $this->employeeRepository->getHeadcountByDepartment($companyId),
                'growth_chart'      => $this->employeeRepository->getGrowthByMonth($companyId),
                'alerts'            => $this->getAlerts($companyId),
            ];
        });
    }

    private function getKpis(int $companyId): array
    {
        return [
            'total_employees'         => $this->employeeRepository->getActiveCount($companyId),
            'hired_this_month'        => $this->employeeRepository->getHiredThisMonth($companyId),
            'terminated_this_month'   => $this->employeeRepository->getTerminatedThisMonth($companyId),
            'turnover_rate'           => $this->employeeRepository->getTurnoverRate($companyId, now()->year, now()->month),
            'pending_vacations'       => $this->getPendingVacationsCount($companyId),
            'pending_evaluations'     => $this->getPendingEvaluationsCount($companyId),
            'expiring_documents'      => $this->getExpiringDocumentsCount($companyId),
        ];
    }

    private function getPendingActions(int $companyId): array
    {
        $userId = auth()->id();

        return [
            'vacations_to_approve' => Vacation::whereHas('employee', fn($q) => $q->where('company_id', $companyId))
                ->whereIn('status', ['pending', 'approved_manager'])
                ->count(),
            'evaluations_pending'  => Evaluation::whereHas('cycle', fn($q) => $q->where('company_id', $companyId))
                ->where('evaluator_id', auth()->user()?->employee?->id)
                ->where('status', 'pending')
                ->count(),
            'documents_to_sign'    => Document::where('company_id', $companyId)
                ->where('requires_signature', true)
                ->where('status', 'pending_signature')
                ->count(),
        ];
    }

    private function getUpcomingVacations(int $companyId): array
    {
        return Vacation::with(['employee:id,full_name'])
            ->whereHas('employee', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'approved_hr')
            ->where('start_date', '>=', now())
            ->where('start_date', '<=', now()->addDays(30))
            ->orderBy('start_date')
            ->limit(10)
            ->get()
            ->map(fn($v) => [
                'employee'   => $v->employee->display_name,
                'start_date' => $v->start_date->format('d/m/Y'),
                'end_date'   => $v->end_date->format('d/m/Y'),
                'days'       => $v->working_days,
            ])
            ->toArray();
    }

    private function getAlerts(int $companyId): array
    {
        $alerts = [];

        $expiring = Document::where('company_id', $companyId)
            ->expiring(30)
            ->with('employee:id,full_name')
            ->limit(5)
            ->get();

        foreach ($expiring as $doc) {
            $alerts[] = [
                'type'    => 'warning',
                'message' => "Documento '{$doc->title}' de {$doc->employee?->display_name} vence em " . $doc->expiry_date->format('d/m/Y'),
            ];
        }

        return $alerts;
    }

    private function getPendingVacationsCount(int $companyId): int
    {
        return Vacation::whereHas('employee', fn($q) => $q->where('company_id', $companyId))
            ->whereIn('status', ['pending', 'approved_manager'])
            ->count();
    }

    private function getPendingEvaluationsCount(int $companyId): int
    {
        return Evaluation::whereHas('cycle', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'pending')
            ->count();
    }

    private function getExpiringDocumentsCount(int $companyId): int
    {
        return Document::where('company_id', $companyId)->expiring(30)->count();
    }
}
