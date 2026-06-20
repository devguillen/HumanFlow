<?php

use App\DTOs\Employee\CreateEmployeeDTO;
use App\DTOs\Employee\EmployeeFilterDTO;

// ── CreateEmployeeDTO ──────────────────────────────────────────────────────

it('creates DTO from request array with required fields', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name' => 'João Silva',
        'hire_date' => '2025-01-15',
    ], companyId: 1);

    expect($dto->fullName)->toBe('João Silva');
    expect($dto->hireDate)->toBe('2025-01-15');
    expect($dto->companyId)->toBe(1);
});

it('applies default values for optional fields', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Maria Costa',
        'hire_date' => '2025-06-01',
    ], companyId: 2);

    expect($dto->gender)->toBe('not_informed');
    expect($dto->nationality)->toBe('Brasileiro(a)');
    expect($dto->contractType)->toBe('clt');
    expect($dto->workRegime)->toBe('on_site');
    expect($dto->salary)->toBe(0.0);
    expect($dto->salaryType)->toBe('monthly');
});

it('maps all optional fields from request data', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name'      => 'Carlos Souza',
        'hire_date'      => '2025-03-01',
        'social_name'    => 'Carlinhos',
        'cpf'            => '12345678901',
        'gender'         => 'male',
        'birth_date'     => '1990-05-15',
        'corporate_email'=> 'carlos@company.com',
        'salary'         => 8500.00,
        'contract_type'  => 'pj',
        'work_regime'    => 'remote',
        'department_id'  => 3,
        'position_id'    => 5,
        'manager_id'     => 10,
    ], companyId: 1);

    expect($dto->socialName)->toBe('Carlinhos');
    expect($dto->cpf)->toBe('12345678901');
    expect($dto->gender)->toBe('male');
    expect($dto->corporateEmail)->toBe('carlos@company.com');
    expect($dto->salary)->toBe(8500.00);
    expect($dto->contractType)->toBe('pj');
    expect($dto->workRegime)->toBe('remote');
    expect($dto->departmentId)->toBe(3);
    expect($dto->positionId)->toBe(5);
    expect($dto->managerId)->toBe(10);
});

it('converts to array with all expected keys', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Ana Lima',
        'hire_date' => '2025-01-01',
        'salary'    => 5000.0,
    ], companyId: 1);

    $array = $dto->toArray();

    expect($array)->toHaveKeys([
        'company_id', 'full_name', 'hire_date', 'gender', 'nationality',
        'contract_type', 'work_regime', 'salary', 'salary_type', 'status',
    ]);
    expect($array['status'])->toBe('active');
    expect($array['full_name'])->toBe('Ana Lima');
    expect($array['company_id'])->toBe(1);
});

it('casts department_id, position_id and manager_id to integers', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name'     => 'Test',
        'hire_date'     => '2025-01-01',
        'department_id' => '7',
        'position_id'   => '12',
        'manager_id'    => '4',
    ], companyId: 1);

    expect($dto->departmentId)->toBeInt()->toBe(7);
    expect($dto->positionId)->toBeInt()->toBe(12);
    expect($dto->managerId)->toBeInt()->toBe(4);
});

it('handles null optional id fields', function () {
    $dto = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Test',
        'hire_date' => '2025-01-01',
    ], companyId: 1);

    expect($dto->departmentId)->toBeNull();
    expect($dto->positionId)->toBeNull();
    expect($dto->managerId)->toBeNull();
});

// ── EmployeeFilterDTO ──────────────────────────────────────────────────────

it('creates filter DTO from request array', function () {
    $dto = EmployeeFilterDTO::fromRequest([
        'search'        => 'João',
        'department_id' => '3',
        'status'        => 'active',
        'sort_by'       => 'hire_date',
        'sort_dir'      => 'desc',
    ], companyId: 1);

    expect($dto->search)->toBe('João');
    expect($dto->departmentId)->toBe(3);
    expect($dto->status)->toBe('active');
    expect($dto->sortBy)->toBe('hire_date');
    expect($dto->sortDir)->toBe('desc');
    expect($dto->companyId)->toBe(1);
});

it('applies default sort values in filter DTO', function () {
    $dto = EmployeeFilterDTO::fromRequest([], companyId: 1);

    expect($dto->sortBy)->toBe('full_name');
    expect($dto->sortDir)->toBe('asc');
    expect($dto->search)->toBeNull();
    expect($dto->status)->toBeNull();
});
