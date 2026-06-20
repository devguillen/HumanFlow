<?php

use App\DTOs\Employee\CreateEmployeeDTO;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('generates registration number if not provided', function () {
    $company = Company::factory()->create();
    $admin   = User::factory()->create(['company_id' => $company->id, 'status' => 'active']);
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $service = app(EmployeeService::class);
    $dto     = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Test Employee',
        'hire_date' => '2024-01-01',
    ], $company->id);

    $employee = $service->create($dto);

    expect($employee->registration)->not->toBeNull();
    expect($employee->registration)->toBe('000001');
});

it('increments registration numbers sequentially', function () {
    $company = Company::factory()->create();
    $admin   = User::factory()->create(['company_id' => $company->id, 'status' => 'active']);
    $admin->assignRole('admin');
    $this->actingAs($admin);

    Employee::factory()->create(['company_id' => $company->id, 'registration' => '000001']);

    $service = app(EmployeeService::class);
    $dto     = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Second Employee',
        'hire_date' => '2024-01-01',
    ], $company->id);

    $employee = $service->create($dto);
    expect($employee->registration)->toBe('000002');
});

it('throws BusinessException for duplicate CPF', function () {
    $company = Company::factory()->create();
    $admin   = User::factory()->create(['company_id' => $company->id, 'status' => 'active']);
    $admin->assignRole('admin');
    $this->actingAs($admin);

    Employee::factory()->create(['company_id' => $company->id, 'cpf' => '529.982.247-25']);

    $service = app(EmployeeService::class);
    $dto     = CreateEmployeeDTO::fromRequest([
        'full_name' => 'Duplicate CPF',
        'hire_date' => '2024-01-01',
        'cpf'       => '529.982.247-25',
    ], $company->id);

    expect(fn() => $service->create($dto))
        ->toThrow(\App\Exceptions\BusinessException::class);
});
