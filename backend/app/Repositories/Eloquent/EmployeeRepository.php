<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Employee\EmployeeFilterDTO;
use App\Models\Employee;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EmployeeRepository extends BaseRepository implements EmployeeRepositoryInterface
{
    public function __construct(Employee $model)
    {
        parent::__construct($model);
    }

    public function filter(EmployeeFilterDTO $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model
            ->with($this->with ?: ['department', 'position', 'manager'])
            ->where('company_id', $filters->companyId);

        if ($filters->search) {
            $query->search($filters->search);
        }

        if ($filters->departmentId) {
            $query->where('department_id', $filters->departmentId);
        }

        if ($filters->positionId) {
            $query->where('position_id', $filters->positionId);
        }

        if ($filters->status) {
            $query->where('status', $filters->status);
        }

        if ($filters->contractType) {
            $query->where('contract_type', $filters->contractType);
        }

        if ($filters->workRegime) {
            $query->where('work_regime', $filters->workRegime);
        }

        if ($filters->hireDateFrom) {
            $query->where('hire_date', '>=', $filters->hireDateFrom);
        }

        if ($filters->hireDateTo) {
            $query->where('hire_date', '<=', $filters->hireDateTo);
        }

        if ($filters->managerId) {
            $query->where('manager_id', $filters->managerId);
        }

        $sortColumn = $filters->sortBy ?? 'full_name';
        $sortDir    = $filters->sortDir ?? 'asc';
        $query->orderBy($sortColumn, $sortDir);

        $this->resetModifiers();

        return $query->paginate($perPage);
    }

    public function findByRegistration(string $registration, int $companyId): ?object
    {
        return $this->model
            ->where('company_id', $companyId)
            ->where('registration', $registration)
            ->first();
    }

    public function findByCpf(string $cpf, int $companyId): ?object
    {
        return $this->model
            ->where('company_id', $companyId)
            ->where('cpf', $cpf)
            ->first();
    }

    public function getByDepartment(int $departmentId): Collection
    {
        return $this->model
            ->with($this->with)
            ->where('department_id', $departmentId)
            ->active()
            ->orderBy('full_name')
            ->get();
    }

    public function getByManager(int $managerId): Collection
    {
        return $this->model
            ->with($this->with ?: ['department', 'position'])
            ->where('manager_id', $managerId)
            ->active()
            ->orderBy('full_name')
            ->get();
    }

    public function getActiveCount(int $companyId): int
    {
        return $this->model
            ->where('company_id', $companyId)
            ->active()
            ->count();
    }

    public function getHiredThisMonth(int $companyId): int
    {
        return $this->model
            ->where('company_id', $companyId)
            ->whereYear('hire_date', now()->year)
            ->whereMonth('hire_date', now()->month)
            ->count();
    }

    public function getTerminatedThisMonth(int $companyId): int
    {
        return $this->model
            ->where('company_id', $companyId)
            ->whereNotNull('termination_date')
            ->whereYear('termination_date', now()->year)
            ->whereMonth('termination_date', now()->month)
            ->count();
    }

    public function getTurnoverRate(int $companyId, int $year, int $month): float
    {
        $avgActive = $this->model
            ->where('company_id', $companyId)
            ->where('hire_date', '<=', now()->setYear($year)->setMonth($month)->endOfMonth())
            ->where(function ($q) use ($year, $month) {
                $q->whereNull('termination_date')
                  ->orWhere('termination_date', '>=', now()->setYear($year)->setMonth($month)->startOfMonth());
            })
            ->count();

        if ($avgActive === 0) return 0;

        $terminated = $this->getTerminatedThisMonth($companyId);

        return round(($terminated / $avgActive) * 100, 2);
    }

    public function getOrgChart(int $companyId): Collection
    {
        return $this->model
            ->with('subordinates.subordinates.subordinates')
            ->where('company_id', $companyId)
            ->whereNull('manager_id')
            ->active()
            ->get();
    }

    public function getHeadcountByDepartment(int $companyId): array
    {
        return $this->model
            ->select('department_id', DB::raw('count(*) as total'))
            ->where('company_id', $companyId)
            ->active()
            ->groupBy('department_id')
            ->with('department:id,name')
            ->get()
            ->toArray();
    }

    public function getGrowthByMonth(int $companyId, int $months = 12): array
    {
        return DB::select(
            "SELECT
                DATE_TRUNC('month', hire_date) AS month,
                COUNT(*) AS hired,
                SUM(CASE WHEN termination_date IS NOT NULL
                    AND DATE_TRUNC('month', termination_date) = DATE_TRUNC('month', hire_date)
                    THEN 1 ELSE 0 END) AS terminated
            FROM employees
            WHERE company_id = ?
              AND hire_date >= NOW() - INTERVAL '{$months} months'
              AND deleted_at IS NULL
            GROUP BY DATE_TRUNC('month', hire_date)
            ORDER BY month ASC",
            [$companyId]
        );
    }
}
