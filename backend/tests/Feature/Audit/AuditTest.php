<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create(['is_active' => true]);
    $this->admin   = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    // Clear auto-generated audit logs from model creation above
    AuditLog::truncate();
});

// ── Listing ────────────────────────────────────────────────────────────────

it('admin can list audit logs', function () {
    AuditLog::factory(5)->create([
        'company_id' => $this->company->id,
        'user_id'    => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/audit')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('returns only logs for user company', function () {
    $other = Company::factory()->create();
    AuditLog::factory(3)->create(['company_id' => $other->id]);
    AuditLog::factory(2)->create(['company_id' => $this->company->id, 'user_id' => $this->admin->id]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/audit')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(2);
});

it('filters audit logs by action', function () {
    AuditLog::factory()->create([
        'company_id' => $this->company->id,
        'user_id'    => $this->admin->id,
        'action'     => 'employee.created',
    ]);
    AuditLog::factory()->create([
        'company_id' => $this->company->id,
        'user_id'    => $this->admin->id,
        'action'     => 'vacation.approved',
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/audit?action=employee')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
    expect($data[0]['action'])->toBe('employee.created');
});

it('filters audit logs by entity type', function () {
    AuditLog::factory()->create([
        'company_id'  => $this->company->id,
        'user_id'     => $this->admin->id,
        'entity_type' => 'Employee',
    ]);
    AuditLog::factory()->create([
        'company_id'  => $this->company->id,
        'user_id'     => $this->admin->id,
        'entity_type' => 'Vacation',
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/audit?entity_type=Employee')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
    expect($data[0]['entity_type'])->toBe('Employee');
});

it('filters audit logs by user', function () {
    $other_user = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $other_user->assignRole('hr');

    AuditLog::factory()->create([
        'company_id' => $this->company->id,
        'user_id'    => $this->admin->id,
    ]);
    AuditLog::factory()->create([
        'company_id' => $this->company->id,
        'user_id'    => $other_user->id,
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson("/api/v1/audit?user_id={$this->admin->id}")
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
});

it('filters audit logs by date range', function () {
    AuditLog::factory()->create([
        'company_id'  => $this->company->id,
        'user_id'     => $this->admin->id,
        'occurred_at' => now()->subDays(10),
    ]);
    AuditLog::factory()->create([
        'company_id'  => $this->company->id,
        'user_id'     => $this->admin->id,
        'occurred_at' => now()->subDay(),
    ]);

    $from = now()->subDays(3)->format('Y-m-d H:i:s');
    $to   = now()->format('Y-m-d H:i:s');

    $data = $this->actingAs($this->admin)
        ->getJson("/api/v1/audit?from={$from}&to={$to}")
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
});

it('returns audit log with correct structure', function () {
    AuditLog::factory()->create([
        'company_id'   => $this->company->id,
        'user_id'      => $this->admin->id,
        'action'       => 'employee.created',
        'entity_type'  => 'Employee',
        'entity_id'    => '42',
        'entity_label' => 'João Silva',
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/audit')
        ->assertOk()
        ->json('data');

    expect($data[0])->toHaveKeys(['id', 'user', 'email', 'action', 'entity_type', 'entity_id', 'occurred_at']);
    expect($data[0]['action'])->toBe('employee.created');
    expect($data[0]['entity_label'])->toBe('João Silva');
});

it('paginates audit logs', function () {
    AuditLog::factory(30)->create(['company_id' => $this->company->id, 'user_id' => $this->admin->id]);

    $response = $this->actingAs($this->admin)
        ->getJson('/api/v1/audit?per_page=10')
        ->assertOk();

    expect($response->json('meta.total'))->toBe(30);
    expect(count($response->json('data')))->toBe(10);
});

// ── Authorization ──────────────────────────────────────────────────────────

it('prevents employee role from viewing audit logs', function () {
    $emp = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $emp->assignRole('employee');

    $this->actingAs($emp)
        ->getJson('/api/v1/audit')
        ->assertStatus(403);
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/audit')->assertUnauthorized();
});
