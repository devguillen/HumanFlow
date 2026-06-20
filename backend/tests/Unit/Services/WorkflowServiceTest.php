<?php

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company  = Company::factory()->create(['is_active' => true]);
    $this->hr       = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    $this->manager  = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->manager->assignRole('manager');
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
    $this->service  = app(WorkflowService::class);
});

it('starts workflow and creates approval request', function () {
    $vacation = Vacation::create([
        'uuid'           => Str::uuid(),
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'days_sold'      => 0,
        'status'         => 'pending',
        'is_split'       => false,
        'split_part'     => 1,
    ]);

    $request = $this->service->startWorkflow($vacation, 'vacation', $this->hr);

    expect($request)->toBeInstanceOf(ApprovalRequest::class);
    expect($request->type)->toBe('vacation');
    expect($request->status)->toBe('pending');
    expect($request->company_id)->toBe($this->company->id);
});

it('advances workflow on approval', function () {
    $vacation = Vacation::create([
        'uuid'           => Str::uuid(),
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'days_sold'      => 0,
        'status'         => 'pending',
        'is_split'       => false,
        'split_part'     => 1,
    ]);

    $request = $this->service->startWorkflow($vacation, 'vacation', $this->hr);
    $updated = $this->service->advanceWorkflow($request, $this->manager, 'approved', 'Aprovado pelo gestor');

    expect($updated)->not->toBeNull();
    expect(ApprovalAction::where('request_id', $request->id)->where('action', 'approved')->exists())->toBeTrue();
});

it('advanceWorkflow returns null when request is null', function () {
    $result = $this->service->advanceWorkflow(null, $this->hr, 'approved');
    expect($result)->toBeNull();
});

it('completeWorkflow finalizes with approved status', function () {
    $vacation = Vacation::create([
        'uuid'           => Str::uuid(),
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'days_sold'      => 0,
        'status'         => 'pending',
        'is_split'       => false,
        'split_part'     => 1,
    ]);

    $request = $this->service->startWorkflow($vacation, 'vacation', $this->hr);
    $this->service->completeWorkflow($request, $this->hr, 'approved', 'Aprovação final');

    $request->refresh();
    expect($request->status)->toBe('approved');
    expect($request->completed_at)->not->toBeNull();
});

it('completeWorkflow finalizes with rejected status and stores reason', function () {
    $vacation = Vacation::create([
        'uuid'           => Str::uuid(),
        'employee_id'    => $this->employee->id,
        'entitlement_id' => $this->entitlement->id,
        'requested_by'   => $this->hr->id,
        'start_date'     => now()->addDays(35),
        'end_date'       => now()->addDays(49),
        'working_days'   => 14,
        'days_sold'      => 0,
        'status'         => 'pending',
        'is_split'       => false,
        'split_part'     => 1,
    ]);

    $request = $this->service->startWorkflow($vacation, 'vacation', $this->hr);
    $this->service->completeWorkflow($request, $this->hr, 'rejected', 'Período bloqueado');

    $request->refresh();
    expect($request->status)->toBe('rejected');
    expect($request->rejection_reason)->toBe('Período bloqueado');
});

it('completeWorkflow is a no-op when request is null', function () {
    $this->service->completeWorkflow(null, $this->hr, 'approved');
    expect(ApprovalRequest::count())->toBe(0);
});
