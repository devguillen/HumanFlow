<?php

namespace App\Repositories\Contracts;

use App\DTOs\Employee\EmployeeFilterDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface EmployeeRepositoryInterface extends RepositoryInterface
{
    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator;

    public function filter(EmployeeFilterDTO $filters, int $perPage = 15): LengthAwarePaginator;

    public function findByRegistration(string $registration, int $companyId): ?object;

    public function findByCpf(string $cpf, int $companyId): ?object;

    public function getByDepartment(int $departmentId): Collection;

    public function getByManager(int $managerId): Collection;

    public function getActiveCount(int $companyId): int;

    public function getHiredThisMonth(int $companyId): int;

    public function getTerminatedThisMonth(int $companyId): int;

    public function getTurnoverRate(int $companyId, int $year, int $month): float;

    public function getOrgChart(int $companyId): Collection;
}
