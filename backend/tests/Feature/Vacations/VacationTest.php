<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company  = Company::factory()->create(['is_active' => true]);
    $this->hr       = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    $manager = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $manager->assignRole('manager');
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
    $this->entitlement = VacationEntitlement::create([
        'employee_id'         => $this->employee->id,
        'acquisition_start'   => now()->subYear(),
        'acquisition_end'     => now()->subDay(),
        'concession_deadline' => now()->addYear(),
        'days_entitled'       => 30,
        'days_taken'          => 0,
        'days_sold'           => 0,
        'status'              => 'available',
    ]);
});

it('allows HR to request vacation for an employee', function () {
    $start = Carbon::now()->addDays(35)->format('Y-m-d');
    $end   = Carbon::now()->addDays(55)->format('Y-m-d');

    $this->actingAs($this->hr)
        ->postJson('/api/v1/vacations', [
            'employee_id' => $this->employee->id,
            'start_date'  => $start,
            'end_date'    => $end,
        ])
        ->assertStatus(201)
        ->assertJsonPath('vacation.status', 'pending');
});

it('returns 422 when vacation dates are in the past', function () {
    $this->actingAs($this->hr)
        ->postJson('/api/v1/vacations', [
            'employee_id' => $this->employee->id,
            'start_date'  => now()->subDays(5)->format('Y-m-d'),
            'end_date'    => now()->addDays(10)->format('Y-m-d'),
        ])
        ->assertStatus(422);
});

it('returns 422 when vacation period is too short', function () {
    $this->actingAs($this->hr)
        ->postJson('/api/v1/vacations', [
            'employee_id' => $this->employee->id,
            'start_date'  => now()->addDays(35)->format('Y-m-d'),
            'end_date'    => now()->addDays(40)->format('Y-m-d'),
        ])
        ->assertStatus(422);
});

it('allows manager to approve vacation', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'   => $this->employee->id,
        'entitlement_id'=> $this->entitlement->id,
        'requested_by'  => $this->hr->id,
        'start_date'    => now()->addDays(35),
        'end_date'      => now()->addDays(49),
        'working_days'  => 14,
        'status'        => 'pending',
    ]);

    $manager = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $manager->assignRole('manager');

    $this->actingAs($manager)
        ->postJson("/api/v1/vacations/{$vacation->uuid}/approve/manager")
        ->assertOk()
        ->assertJsonPath('vacation.status', 'approved_manager');
});

it('returns vacation calendar', function () {
    $this->actingAs($this->hr)
        ->getJson('/api/v1/vacations/calendar?year=2025&month=6')
        ->assertOk()
        ->assertJsonStructure(['calendar']);
});

it('returns vacation entitlements', function () {
    $this->actingAs($this->hr)
        ->getJson("/api/v1/vacations/entitlements?employee_id={$this->employee->id}")
        ->assertOk()
        ->assertJsonStructure(['entitlements']);
});

it('lists vacations for hr', function () {
    Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 10,
    ]);

    $this->actingAs($this->hr)
        ->getJson('/api/v1/vacations')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('shows a single vacation by uuid', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 10,
    ]);

    $this->actingAs($this->hr)
        ->getJson("/api/v1/vacations/{$vacation->uuid}")
        ->assertOk()
        ->assertJsonStructure(['vacation']);
});

it('allows hr to approve vacation after manager', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'status'         => 'approved_manager',
    ]);

    $this->actingAs($this->hr)
        ->postJson("/api/v1/vacations/{$vacation->uuid}/approve/hr")
        ->assertOk()
        ->assertJsonPath('vacation.status', 'approved_hr');
});

it('allows hr to reject a vacation', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'status'         => 'pending',
    ]);

    $this->actingAs($this->hr)
        ->postJson("/api/v1/vacations/{$vacation->uuid}/reject", [
            'reason' => 'Período de alta demanda na empresa.',
        ])
        ->assertOk()
        ->assertJsonPath('vacation.status', 'rejected');
});

it('returns 401 for unauthenticated vacation requests', function () {
    $this->getJson('/api/v1/vacations')->assertUnauthorized();
});
