<?php

use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Employee;
use App\Models\EvaluationCycle;
use App\Models\Evaluation;
use App\Models\User;
use App\Models\Vacation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->company = Company::factory()->create(['is_active' => true]);
    $this->admin   = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
});

// ── Executive Dashboard ────────────────────────────────────────────────────

it('returns executive dashboard for admin', function () {
    $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonStructure([
            'kpis'              => ['total_employees', 'hired_this_month', 'terminated_this_month', 'turnover_rate', 'pending_vacations', 'pending_evaluations', 'expiring_documents'],
            'pending_actions'   => ['vacations_to_approve', 'evaluations_pending', 'documents_to_sign'],
            'vacation_calendar',
            'headcount_by_dept',
            'growth_chart',
            'alerts',
        ]);
});

it('returns executive dashboard for hr', function () {
    $this->actingAs($this->hr)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonStructure(['kpis', 'pending_actions']);
});

it('kpi total_employees reflects active employees', function () {
    Employee::factory(5)->create(['company_id' => $this->company->id, 'status' => 'active']);
    Employee::factory(2)->terminated()->create(['company_id' => $this->company->id]);

    $kpis = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('kpis');

    expect($kpis['total_employees'])->toBe(5);
});

it('kpi pending_vacations counts vacations awaiting approval', function () {
    $emp = Employee::factory()->create(['company_id' => $this->company->id]);

    Vacation::factory()->create(['employee_id' => $emp->id, 'status' => 'pending']);
    Vacation::factory()->create(['employee_id' => $emp->id, 'status' => 'approved_manager']);
    Vacation::factory()->create(['employee_id' => $emp->id, 'status' => 'approved_hr']);

    $kpis = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('kpis');

    expect($kpis['pending_vacations'])->toBe(2);
});

it('kpi expiring_documents counts documents expiring within 30 days', function () {
    $category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    Document::factory()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
        'expiry_date' => now()->addDays(10),
    ]);
    Document::factory()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
        'expiry_date' => now()->addDays(60),
    ]);

    $kpis = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('kpis');

    expect($kpis['expiring_documents'])->toBe(1);
});

it('dashboard is cached and served from cache on repeated calls', function () {
    $response1 = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('kpis.total_employees');

    Employee::factory(3)->create(['company_id' => $this->company->id]);

    $response2 = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('kpis.total_employees');

    // Cached — should return same value
    expect($response2)->toBe($response1);
});

it('pending_actions documents_to_sign counts pending signature documents', function () {
    $category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    Document::factory()->pendingSignature()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
    ]);

    $pending = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('pending_actions');

    expect($pending['documents_to_sign'])->toBe(1);
});

it('vacation_calendar includes approved vacations starting within 30 days', function () {
    $emp = Employee::factory()->create(['company_id' => $this->company->id]);
    Vacation::factory()->create([
        'employee_id' => $emp->id,
        'status'      => 'approved_hr',
        'start_date'  => now()->addDays(5)->format('Y-m-d'),
        'end_date'    => now()->addDays(15)->format('Y-m-d'),
    ]);

    $calendar = $this->actingAs($this->admin)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->json('vacation_calendar');

    expect(count($calendar))->toBe(1);
    expect($calendar[0])->toHaveKeys(['employee', 'start_date', 'end_date', 'days']);
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/dashboard')->assertUnauthorized();
});
