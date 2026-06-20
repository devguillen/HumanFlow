<?php

namespace App\DTOs\Employee;

readonly class EmployeeFilterDTO
{
    public function __construct(
        public int     $companyId,
        public ?string $search        = null,
        public ?int    $departmentId  = null,
        public ?int    $positionId    = null,
        public ?int    $managerId     = null,
        public ?string $status        = null,
        public ?string $contractType  = null,
        public ?string $workRegime    = null,
        public ?string $hireDateFrom  = null,
        public ?string $hireDateTo    = null,
        public ?string $sortBy        = 'full_name',
        public ?string $sortDir       = 'asc',
    ) {}

    public static function fromRequest(array $data, int $companyId): self
    {
        return new self(
            companyId:    $companyId,
            search:       $data['search'] ?? null,
            departmentId: isset($data['department_id']) ? (int) $data['department_id'] : null,
            positionId:   isset($data['position_id']) ? (int) $data['position_id'] : null,
            managerId:    isset($data['manager_id']) ? (int) $data['manager_id'] : null,
            status:       $data['status'] ?? null,
            contractType: $data['contract_type'] ?? null,
            workRegime:   $data['work_regime'] ?? null,
            hireDateFrom: $data['hire_date_from'] ?? null,
            hireDateTo:   $data['hire_date_to'] ?? null,
            sortBy:       $data['sort_by'] ?? 'full_name',
            sortDir:      $data['sort_dir'] ?? 'asc',
        );
    }
}
