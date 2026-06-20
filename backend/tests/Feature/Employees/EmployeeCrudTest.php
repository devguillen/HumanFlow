<?php

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company    = Company::factory()->create(['is_active' => true]);
    $this->admin      = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->department = Department::factory()->create(['company_id' => $this->company->id]);
    $this->position   = Position::factory()->create(['company_id' => $this->company->id]);
});

it('lists employees for authenticated admin', function () {
    Employee::factory(5)->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/employees')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta' => ['total', 'per_page', 'current_page']]);
});

it('creates an employee with valid data', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/employees', [
            'full_name'     => 'João da Silva',
            'hire_date'     => '2024-01-15',
            'department_id' => $this->department->id,
            'position_id'   => $this->position->id,
            'contract_type' => 'clt',
            'work_regime'   => 'on_site',
            'salary'        => 5000,
        ])
        ->assertStatus(201)
        ->assertJsonStructure(['message', 'employee' => ['id', 'uuid', 'full_name', 'hire_date']]);

    $this->assertDatabaseHas('employees', [
        'full_name'  => 'João da Silva',
        'company_id' => $this->company->id,
    ]);
});

it('rejects duplicate CPF on same company', function () {
    Employee::factory()->create([
        'company_id' => $this->company->id,
        'cpf'        => '123.456.789-09',
    ]);

    $this->actingAs($this->admin)
        ->postJson('/api/v1/employees', [
            'full_name' => 'Outro Funcionário',
            'hire_date' => '2024-01-15',
            'cpf'       => '123.456.789-09',
        ])
        ->assertStatus(422);
});

it('shows employee details by UUID', function () {
    $employee = Employee::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/employees/{$employee->uuid}")
        ->assertOk()
        ->assertJsonPath('employee.uuid', (string) $employee->uuid);
});

it('returns 404 for nonexistent employee UUID', function () {
    $this->actingAs($this->admin)
        ->getJson('/api/v1/employees/' . \Illuminate\Support\Str::uuid())
        ->assertNotFound();
});

it('updates an employee successfully', function () {
    $employee = Employee::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->putJson("/api/v1/employees/{$employee->uuid}", [
            'work_regime' => 'remote',
            'salary'      => 7500,
        ])
        ->assertOk()
        ->assertJsonPath('employee.work_regime', 'remote');
});

it('terminates an employee', function () {
    $employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'status'     => 'active',
    ]);

    $this->actingAs($this->admin)
        ->postJson("/api/v1/employees/{$employee->uuid}/terminate", [
            'termination_date' => '2024-06-30',
            'reason'           => 'Desligamento a pedido do funcionário por motivos pessoais.',
        ])
        ->assertOk()
        ->assertJsonPath('employee.status', 'terminated');
});

it('prevents non-HR from creating employees', function () {
    $employee_user = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $employee_user->assignRole('employee');

    $this->actingAs($employee_user)
        ->postJson('/api/v1/employees', [
            'full_name' => 'Teste',
            'hire_date' => '2024-01-01',
        ])
        ->assertStatus(403);
});

it('generates employee history on creation', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/employees', [
            'full_name' => 'Novo Funcionário',
            'hire_date' => '2024-01-15',
            'salary'    => 4000,
        ]);

    $employee = Employee::where('full_name', 'Novo Funcionário')->firstOrFail();

    $this->assertDatabaseHas('employee_history', [
        'employee_id' => $employee->id,
        'event_type'  => 'hired',
    ]);
});

it('returns employee history endpoint', function () {
    $employee = Employee::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/employees/{$employee->uuid}/history")
        ->assertOk()
        ->assertJsonStructure(['history']);
});

it('returns org chart', function () {
    $this->actingAs($this->admin)
        ->getJson('/api/v1/employees/org-chart')
        ->assertOk();
});

it('returns employee dashboard metrics', function () {
    $this->actingAs($this->admin)
        ->getJson('/api/v1/employees/dashboard')
        ->assertOk();
});
