<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company    = Company::factory()->create(['is_active' => true]);
    $this->user       = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->employee   = Employee::factory()->create(['company_id' => $this->company->id]);
    $this->entitlement = VacationEntitlement::factory()->create([
        'employee_id' => $this->employee->id,
    ]);
});

$makeVacation = function (array $overrides = []) {
    return array_merge([
        'employee_id'    => null,
        'entitlement_id' => null,
        'requested_by'   => null,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
        'days_sold'      => 0,
        'status'         => 'pending',
    ], $overrides);
};

// ── isPending() ────────────────────────────────────────────────────────────

it('isPending returns true for status pending', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isPending())->toBeTrue();
});

it('isPending returns true for status approved_manager', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'approved_manager',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isPending())->toBeTrue();
});

it('isPending returns false for status approved_hr', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'approved_hr',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isPending())->toBeFalse();
});

it('isPending returns false for rejected status', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'rejected',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isPending())->toBeFalse();
});

// ── isApproved() ───────────────────────────────────────────────────────────

it('isApproved returns true only for approved_hr status', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'approved_hr',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isApproved())->toBeTrue();
});

it('isApproved returns false for pending status', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->isApproved())->toBeFalse();
});

// ── total_days accessor ────────────────────────────────────────────────────

it('total_days returns sum of working_days and days_sold', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 20,
        'days_sold'      => 5,
    ]);

    expect($vacation->total_days)->toBe(25);
});

it('total_days equals working_days when days_sold is zero', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
        'days_sold'      => 0,
    ]);

    expect($vacation->total_days)->toBe(15);
});

// ── Relationships ──────────────────────────────────────────────────────────

it('vacation belongs to an employee', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->employee)->toBeInstanceOf(Employee::class);
    expect($vacation->employee->id)->toBe($this->employee->id);
});

it('vacation belongs to an entitlement', function () {
    $vacation = Vacation::factory()->create([
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->user->id,
        'status'         => 'pending',
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 15,
    ]);

    expect($vacation->entitlement)->toBeInstanceOf(VacationEntitlement::class);
    expect($vacation->entitlement->id)->toBe($this->entitlement->id);
});
