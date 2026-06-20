<?php

use App\Exceptions\BusinessException;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use App\Services\VacationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company  = Company::factory()->create(['is_active' => true]);
    $this->admin    = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->manager  = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->manager->assignRole('manager');
    $this->hr_user  = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr_user->assignRole('hr');
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
    $this->service  = app(VacationService::class);
});

// ── request() ─────────────────────────────────────────────────────────────

it('creates a vacation request when all conditions are met', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $start = now()->addDays(35)->startOfDay();
    $end   = $start->copy()->addDays(21);

    $vacation = $this->service->request($this->employee, [
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $end->format('Y-m-d'),
        'days_sold'  => 0,
    ]);

    expect($vacation)->toBeInstanceOf(Vacation::class);
    expect($vacation->status)->toBe('pending');
    expect($vacation->employee_id)->toBe($this->employee->id);
});

it('throws BusinessException when start date is not in the future', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    expect(fn() => $this->service->request($this->employee, [
        'start_date' => now()->subDay()->format('Y-m-d'),
        'end_date'   => now()->addDays(14)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class, 'A data de início deve ser futura.');
});

it('throws BusinessException when requesting less than minimum notice days', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    expect(fn() => $this->service->request($this->employee, [
        'start_date' => now()->addDays(5)->format('Y-m-d'),
        'end_date'   => now()->addDays(19)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class);
});

it('throws BusinessException when vacation period is less than minimum days', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    expect(fn() => $this->service->request($this->employee, [
        'start_date' => now()->addDays(35)->format('Y-m-d'),
        'end_date'   => now()->addDays(40)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class);
});

it('throws BusinessException when days_sold exceeds maximum of 10', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $start = now()->addDays(35);
    expect(fn() => $this->service->request($this->employee, [
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $start->copy()->addDays(21)->format('Y-m-d'),
        'days_sold'  => 11,
    ]))->toThrow(BusinessException::class, 'Máximo de 10 dias');
});

it('throws BusinessException when employee has no entitlement balance', function () {
    $this->actingAs($this->admin);

    $start = now()->addDays(35);
    expect(fn() => $this->service->request($this->employee, [
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $start->copy()->addDays(21)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class, 'não possui saldo de férias');
});

it('throws BusinessException when entitlement has insufficient balance', function () {
    $this->actingAs($this->admin);

    VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 10,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $start = now()->addDays(35);
    expect(fn() => $this->service->request($this->employee, [
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $start->copy()->addDays(19)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class, 'Saldo insuficiente');
});

it('throws BusinessException when vacation period conflicts with existing request', function () {
    $this->actingAs($this->admin);

    $entitlement = VacationEntitlement::factory()->create([
        'employee_id'         => $this->employee->id,
        'days_entitled'       => 30,
        'days_taken'          => 0,
        'days_sold'           => 0,
        'status'              => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $start = now()->addDays(35);
    Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $entitlement->id,
        'requested_by'   => $this->admin->id,
        'start_date'     => $start->format('Y-m-d'),
        'end_date'       => $start->copy()->addDays(21)->format('Y-m-d'),
        'status'         => 'pending',
    ]);

    expect(fn() => $this->service->request($this->employee, [
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $start->copy()->addDays(21)->format('Y-m-d'),
    ]))->toThrow(BusinessException::class, 'Já existe uma solicitação');
});

// ── approveByManager() ─────────────────────────────────────────────────────

it('throws BusinessException when approving a non-pending vacation by manager', function () {
    $this->actingAs($this->admin);

    $entitlement = VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $entitlement->id,
        'requested_by'   => $this->admin->id,
        'status'         => 'approved_hr',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
        'days_sold'      => 0,
    ]);

    expect(fn() => $this->service->approveByManager($vacation))
        ->toThrow(BusinessException::class, 'não está pendente');
});

// ── reject() ──────────────────────────────────────────────────────────────

it('throws BusinessException when rejecting an already approved vacation', function () {
    $this->actingAs($this->admin);

    $entitlement = VacationEntitlement::factory()->create([
        'employee_id'       => $this->employee->id,
        'days_entitled'     => 30,
        'days_taken'        => 0,
        'days_sold'         => 0,
        'status'            => 'available',
        'acquisition_start'   => now()->subYear()->format('Y-m-d'),
        'acquisition_end'     => now()->subDay()->format('Y-m-d'),
        'concession_deadline' => now()->addYear()->format('Y-m-d'),
    ]);

    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $entitlement->id,
        'requested_by'   => $this->admin->id,
        'status'         => 'approved_hr',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
        'days_sold'      => 0,
    ]);

    expect(fn() => $this->service->reject($vacation, 'Motivo qualquer'))
        ->toThrow(BusinessException::class, 'Não é possível rejeitar');
});
