<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Policies\EmployeePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company  = Company::factory()->create(['is_active' => true]);
    $this->policy   = new EmployeePolicy();
    $this->admin    = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr       = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    $this->manager  = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->manager->assignRole('manager');
    $this->emp_user = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->emp_user->assignRole('employee');
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
});

it('viewAny allows admin', function () {
    expect($this->policy->viewAny($this->admin))->toBeTrue();
});

it('viewAny allows hr', function () {
    expect($this->policy->viewAny($this->hr))->toBeTrue();
});

it('viewAny allows manager', function () {
    expect($this->policy->viewAny($this->manager))->toBeTrue();
});

it('viewAny allows employee with view_own', function () {
    expect($this->policy->viewAny($this->emp_user))->toBeTrue();
});

it('view allows admin to view any employee', function () {
    expect($this->policy->view($this->admin, $this->employee))->toBeTrue();
});

it('view allows hr to view any employee', function () {
    expect($this->policy->view($this->hr, $this->employee))->toBeTrue();
});

it('create allows hr', function () {
    expect($this->policy->create($this->hr))->toBeTrue();
});

it('create denies employee role', function () {
    expect($this->policy->create($this->emp_user))->toBeFalse();
});

it('update allows admin', function () {
    expect($this->policy->update($this->admin, $this->employee))->toBeTrue();
});

it('update allows hr', function () {
    expect($this->policy->update($this->hr, $this->employee))->toBeTrue();
});

it('update denies employee role', function () {
    expect($this->policy->update($this->emp_user, $this->employee))->toBeFalse();
});

it('delete allows admin only', function () {
    expect($this->policy->delete($this->admin, $this->employee))->toBeTrue();
    expect($this->policy->delete($this->hr, $this->employee))->toBeFalse();
});

it('terminate allows admin and hr', function () {
    expect($this->policy->terminate($this->admin, $this->employee))->toBeTrue();
    expect($this->policy->terminate($this->hr, $this->employee))->toBeTrue();
    expect($this->policy->terminate($this->emp_user, $this->employee))->toBeFalse();
});
