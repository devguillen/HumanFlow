<?php

namespace App\Services;

use App\DTOs\Employee\CreateEmployeeDTO;
use App\DTOs\Employee\EmployeeFilterDTO;
use App\Events\Employee\EmployeeCreated;
use App\Events\Employee\EmployeeTerminated;
use App\Events\Employee\EmployeeUpdated;
use App\Exceptions\BusinessException;
use App\Models\Employee;
use App\Models\EmployeeHistory;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeService
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $repository,
        private readonly AuditService $auditService,
    ) {}

    public function list(EmployeeFilterDTO $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository
            ->with(['department:id,name', 'position:id,title,level', 'manager:id,full_name'])
            ->filter($filters, $perPage);
    }

    public function findByUuid(string $uuid): Employee
    {
        return Employee::with([
            'department', 'position', 'manager',
            'user', 'history.changedBy',
            'vacationEntitlements', 'documents.category',
        ])->where('uuid', $uuid)->firstOrFail();
    }

    public function create(CreateEmployeeDTO $dto): Employee
    {
        return DB::transaction(function () use ($dto) {
            $this->ensureUniqueCpf($dto->cpf, $dto->companyId);
            $this->ensureUniqueRegistration($dto->registration, $dto->companyId);

            $data = $dto->toArray();
            $data['uuid'] = Str::uuid();
            if (empty($data['registration'])) {
                $data['registration'] = $this->generateRegistration($dto->companyId);
            }

            $employee = $this->repository->create($data);

            EmployeeHistory::create([
                'employee_id'  => $employee->id,
                'changed_by'   => auth()->id(),
                'event_type'   => 'hired',
                'title'        => 'Admissão',
                'description'  => "Funcionário admitido na empresa.",
                'new_data'     => ['salary' => $dto->salary, 'position_id' => $dto->positionId],
                'effective_date' => $dto->hireDate,
            ]);

            event(new EmployeeCreated($employee));

            $this->auditService->log('employee.created', 'Employee', (string) $employee->id, $employee->full_name);

            return $employee->load(['department', 'position', 'manager']);
        });
    }

    public function update(string $uuid, array $data): Employee
    {
        return DB::transaction(function () use ($uuid, $data) {
            $employee = $this->findByUuid($uuid);
            $previous = $employee->toArray();

            if (isset($data['cpf']) && $data['cpf'] !== $employee->cpf) {
                $this->ensureUniqueCpf($data['cpf'], $employee->company_id, $employee->id);
            }

            $employee->update($data);
            $employee->refresh();

            $changes = $this->detectSignificantChanges($previous, $employee->toArray());
            if ($changes) {
                EmployeeHistory::create([
                    'employee_id'    => $employee->id,
                    'changed_by'     => auth()->id(),
                    'event_type'     => $changes['type'],
                    'title'          => $changes['title'],
                    'description'    => $changes['description'],
                    'previous_data'  => $changes['previous'],
                    'new_data'       => $changes['new'],
                    'effective_date' => now()->toDateString(),
                ]);
            }

            event(new EmployeeUpdated($employee, $previous));
            $this->auditService->log('employee.updated', 'Employee', (string) $employee->id, $employee->full_name);

            return $employee;
        });
    }

    public function terminate(string $uuid, string $terminationDate, string $reason): Employee
    {
        return DB::transaction(function () use ($uuid, $terminationDate, $reason) {
            $employee = $this->findByUuid($uuid);

            if ($employee->status === 'terminated') {
                throw new BusinessException('Funcionário já está desligado.');
            }

            $employee->update([
                'status'           => 'terminated',
                'termination_date' => $terminationDate,
            ]);

            EmployeeHistory::create([
                'employee_id'    => $employee->id,
                'changed_by'     => auth()->id(),
                'event_type'     => 'terminated',
                'title'          => 'Desligamento',
                'description'    => $reason,
                'previous_data'  => ['status' => 'active'],
                'new_data'       => ['status' => 'terminated', 'termination_date' => $terminationDate],
                'effective_date' => $terminationDate,
            ]);

            event(new EmployeeTerminated($employee));
            $this->auditService->log('employee.terminated', 'Employee', (string) $employee->id, $employee->full_name);

            return $employee->refresh();
        });
    }

    public function getDashboardMetrics(int $companyId): array
    {
        return [
            'total_active'         => $this->repository->getActiveCount($companyId),
            'hired_this_month'     => $this->repository->getHiredThisMonth($companyId),
            'terminated_this_month'=> $this->repository->getTerminatedThisMonth($companyId),
            'turnover_rate'        => $this->repository->getTurnoverRate($companyId, now()->year, now()->month),
            'headcount_by_dept'    => $this->repository->getHeadcountByDepartment($companyId),
            'growth_chart'         => $this->repository->getGrowthByMonth($companyId),
        ];
    }

    public function getOrgChart(int $companyId): array
    {
        $roots = $this->repository->getOrgChart($companyId);
        return $this->buildOrgChartNodes($roots);
    }

    // ─── Private Helpers ────────────────────────────────────────────────────

    private function ensureUniqueCpf(?string $cpf, int $companyId, ?int $excludeId = null): void
    {
        if (!$cpf) return;
        $exists = $this->repository->findByCpf($cpf, $companyId);
        if ($exists && $exists->id !== $excludeId) {
            throw new BusinessException("Já existe um funcionário com o CPF {$cpf}.");
        }
    }

    private function ensureUniqueRegistration(?string $registration, int $companyId): void
    {
        if (!$registration) return;
        $exists = $this->repository->findByRegistration($registration, $companyId);
        if ($exists) {
            throw new BusinessException("Já existe um funcionário com a matrícula {$registration}.");
        }
    }

    private function generateRegistration(int $companyId): string
    {
        $last = Employee::where('company_id', $companyId)
            ->whereNotNull('registration')
            ->orderByDesc('id')
            ->value('registration');

        $next = $last ? (intval(preg_replace('/\D/', '', $last)) + 1) : 1;
        return str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function detectSignificantChanges(array $before, array $after): ?array
    {
        if (isset($before['salary']) && $before['salary'] != $after['salary']) {
            return [
                'type'        => 'salary_change',
                'title'       => 'Alteração Salarial',
                'description' => "Salário atualizado.",
                'previous'    => ['salary' => $before['salary']],
                'new'         => ['salary' => $after['salary']],
            ];
        }

        if (isset($before['position_id']) && $before['position_id'] !== $after['position_id']) {
            return [
                'type'        => 'position_change',
                'title'       => 'Mudança de Cargo',
                'description' => "Cargo atualizado.",
                'previous'    => ['position_id' => $before['position_id']],
                'new'         => ['position_id' => $after['position_id']],
            ];
        }

        if (isset($before['department_id']) && $before['department_id'] !== $after['department_id']) {
            return [
                'type'        => 'department_change',
                'title'       => 'Mudança de Departamento',
                'description' => "Departamento atualizado.",
                'previous'    => ['department_id' => $before['department_id']],
                'new'         => ['department_id' => $after['department_id']],
            ];
        }

        return null;
    }

    private function buildOrgChartNodes($employees): array
    {
        return $employees->map(function (Employee $emp) {
            return [
                'id'          => $emp->id,
                'uuid'        => $emp->uuid,
                'name'        => $emp->display_name,
                'photo'       => $emp->photo_url,
                'position'    => $emp->position?->title,
                'department'  => $emp->department?->name,
                'children'    => $this->buildOrgChartNodes($emp->subordinates),
            ];
        })->toArray();
    }
}
