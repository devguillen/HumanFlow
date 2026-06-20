<?php

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create(['is_active' => true]);
});

// ── Accessors ─────────────────────────────────────────────────────────────

it('returns social_name as display_name when set', function () {
    $employee = Employee::factory()->create([
        'company_id'  => $this->company->id,
        'full_name'   => 'Roberto Carlos Santos',
        'social_name' => 'Roberto',
    ]);

    expect($employee->display_name)->toBe('Roberto');
});

it('returns full_name as display_name when social_name is null', function () {
    $employee = Employee::factory()->create([
        'company_id'  => $this->company->id,
        'full_name'   => 'Maria Aparecida Silva',
        'social_name' => null,
    ]);

    expect($employee->display_name)->toBe('Maria Aparecida Silva');
});

it('calculates years_of_service from hire_date to now for active employee', function () {
    $employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'hire_date'  => now()->subYears(3)->format('Y-m-d'),
        'status'     => 'active',
    ]);

    expect($employee->years_of_service)->toBeFloat()->toBeGreaterThanOrEqual(2.9);
});

it('calculates years_of_service up to termination_date for terminated employee', function () {
    $employee = Employee::factory()->terminated()->create([
        'company_id'       => $this->company->id,
        'hire_date'        => now()->subYears(2)->format('Y-m-d'),
        'termination_date' => now()->subMonth()->format('Y-m-d'),
    ]);

    expect($employee->years_of_service)->toBeBetween(1.8, 2.1);
});

it('returns age from birth_date', function () {
    $employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'birth_date' => now()->subYears(30)->format('Y-m-d'),
    ]);

    expect($employee->age)->toBe(30);
});

it('returns null age when birth_date is not set', function () {
    $employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'birth_date' => null,
    ]);

    expect($employee->age)->toBeNull();
});

// ── Scopes ─────────────────────────────────────────────────────────────────

it('active scope returns only active employees', function () {
    Employee::factory(3)->create(['company_id' => $this->company->id, 'status' => 'active']);
    Employee::factory(2)->terminated()->create(['company_id' => $this->company->id]);

    $active = Employee::active()->forCompany($this->company->id)->count();

    expect($active)->toBe(3);
});

it('forCompany scope returns only employees for given company', function () {
    $other = Company::factory()->create();
    Employee::factory(2)->create(['company_id' => $this->company->id]);
    Employee::factory(3)->create(['company_id' => $other->id]);

    $count = Employee::forCompany($this->company->id)->count();

    expect($count)->toBe(2);
});

it('search scope filters by full_name', function () {
    Employee::factory()->create(['company_id' => $this->company->id, 'full_name' => 'João Pereira']);
    Employee::factory()->create(['company_id' => $this->company->id, 'full_name' => 'Maria Souza']);

    $results = Employee::forCompany($this->company->id)
        ->search('João')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->full_name)->toBe('João Pereira');
});

it('search scope filters by corporate email', function () {
    Employee::factory()->create([
        'company_id'      => $this->company->id,
        'full_name'       => 'Pedro',
        'corporate_email' => 'pedro@company.com',
    ]);
    Employee::factory()->create([
        'company_id'      => $this->company->id,
        'full_name'       => 'Ana',
        'corporate_email' => 'ana@company.com',
    ]);

    $results = Employee::forCompany($this->company->id)
        ->search('pedro@company')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->full_name)->toBe('Pedro');
});

// ── Methods ────────────────────────────────────────────────────────────────

it('isActive returns true for active employee', function () {
    $employee = Employee::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);

    expect($employee->isActive())->toBeTrue();
});

it('isActive returns false for terminated employee', function () {
    $employee = Employee::factory()->terminated()->create(['company_id' => $this->company->id]);

    expect($employee->isActive())->toBeFalse();
});

// ── Relationships ──────────────────────────────────────────────────────────

it('employee belongs to a department', function () {
    $dept     = Department::factory()->create(['company_id' => $this->company->id]);
    $employee = Employee::factory()->create([
        'company_id'    => $this->company->id,
        'department_id' => $dept->id,
    ]);

    expect($employee->department)->toBeInstanceOf(Department::class);
    expect($employee->department->id)->toBe($dept->id);
});

it('employee has subordinates', function () {
    $manager = Employee::factory()->create(['company_id' => $this->company->id]);
    Employee::factory(2)->create(['company_id' => $this->company->id, 'manager_id' => $manager->id]);

    expect($manager->subordinates)->toHaveCount(2);
});

it('employee belongs to company', function () {
    $employee = Employee::factory()->create(['company_id' => $this->company->id]);

    expect($employee->company)->toBeInstanceOf(Company::class);
    expect($employee->company->id)->toBe($this->company->id);
});

// ── Hidden Fields ──────────────────────────────────────────────────────────

it('cpf and rg are hidden from serialization', function () {
    $employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'cpf'        => '12345678901',
        'rg'         => '1234567',
    ]);

    $array = $employee->toArray();

    expect($array)->not->toHaveKey('cpf');
    expect($array)->not->toHaveKey('rg');
});
