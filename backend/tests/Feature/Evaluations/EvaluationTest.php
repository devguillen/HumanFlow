<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create(['is_active' => true]);
    $this->admin   = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    $this->employee_a = Employee::factory()->create(['company_id' => $this->company->id]);
    $this->employee_b = Employee::factory()->create(['company_id' => $this->company->id]);
});

// ── Cycles — Listing ────────────────────────────────────────────────────────

it('lists evaluation cycles', function () {
    EvaluationCycle::factory(3)->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/evaluations/cycles')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('returns cycles only for user company', function () {
    $other = Company::factory()->create();
    EvaluationCycle::factory(3)->create(['company_id' => $other->id]);
    EvaluationCycle::factory(2)->create(['company_id' => $this->company->id]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/evaluations/cycles')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(2);
});

// ── Cycles — Creation ──────────────────────────────────────────────────────

it('creates an evaluation cycle with valid data', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/evaluations/cycles', [
            'name'       => 'Avaliação Q1 2025',
            'type'       => '360',
            'start_date' => now()->format('Y-m-d'),
            'end_date'   => now()->addMonth()->format('Y-m-d'),
            'deadline'   => now()->addMonths(2)->format('Y-m-d'),
        ])
        ->assertStatus(201)
        ->assertJsonPath('cycle.name', 'Avaliação Q1 2025');

    $this->assertDatabaseHas('evaluation_cycles', [
        'name'       => 'Avaliação Q1 2025',
        'company_id' => $this->company->id,
    ]);
});

it('requires name, type, start_date, end_date and deadline', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/evaluations/cycles', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'type', 'start_date', 'end_date', 'deadline']);
});

it('rejects invalid cycle type', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/evaluations/cycles', [
            'name'       => 'Test',
            'type'       => 'invalid_type',
            'start_date' => now()->format('Y-m-d'),
            'end_date'   => now()->addMonth()->format('Y-m-d'),
            'deadline'   => now()->addMonths(2)->format('Y-m-d'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['type']);
});

it('rejects end_date before start_date', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/evaluations/cycles', [
            'name'       => 'Test',
            'type'       => 'manager',
            'start_date' => now()->format('Y-m-d'),
            'end_date'   => now()->subDay()->format('Y-m-d'),
            'deadline'   => now()->addMonth()->format('Y-m-d'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['end_date']);
});

it('creates cycle with competencies', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/evaluations/cycles', [
            'name'         => 'Ciclo com Competências',
            'type'         => 'manager',
            'start_date'   => now()->format('Y-m-d'),
            'end_date'     => now()->addMonth()->format('Y-m-d'),
            'deadline'     => now()->addMonths(2)->format('Y-m-d'),
            'competencies' => [
                ['name' => 'Comunicação', 'weight' => 50],
                ['name' => 'Técnico',     'weight' => 50],
            ],
        ])
        ->assertStatus(201);

    $cycle = EvaluationCycle::where('name', 'Ciclo com Competências')->first();
    expect($cycle->competencies)->toHaveCount(2);
});

// ── Cycles — Activation ────────────────────────────────────────────────────

it('activates a draft cycle', function () {
    $cycle = EvaluationCycle::factory()->create(['company_id' => $this->company->id, 'status' => 'draft']);

    $this->actingAs($this->admin)
        ->postJson("/api/v1/evaluations/cycles/{$cycle->id}/activate")
        ->assertOk();

    $this->assertDatabaseHas('evaluation_cycles', ['id' => $cycle->id, 'status' => 'active']);
});

// ── Evaluations — Listing ──────────────────────────────────────────────────

it('lists evaluations for authenticated admin', function () {
    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    foreach (['self', 'manager', 'peer'] as $type) {
        Evaluation::factory()->create([
            'cycle_id'     => $cycle->id,
            'evaluated_id' => $this->employee_a->id,
            'evaluator_id' => $this->employee_b->id,
            'type'         => $type,
        ]);
    }

    $this->actingAs($this->admin)
        ->getJson('/api/v1/evaluations')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('filters evaluations by cycle', function () {
    $cycle1 = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    $cycle2 = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    Evaluation::factory()->create(['cycle_id' => $cycle1->id, 'evaluated_id' => $this->employee_a->id, 'evaluator_id' => $this->employee_b->id, 'type' => 'self']);
    Evaluation::factory()->create(['cycle_id' => $cycle1->id, 'evaluated_id' => $this->employee_a->id, 'evaluator_id' => $this->employee_b->id, 'type' => 'manager']);
    Evaluation::factory()->create(['cycle_id' => $cycle2->id, 'evaluated_id' => $this->employee_a->id, 'evaluator_id' => $this->employee_b->id, 'type' => 'self']);

    $data = $this->actingAs($this->admin)
        ->getJson("/api/v1/evaluations?cycle_id={$cycle1->id}")
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(2);
});

it('filters evaluations by status', function () {
    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    Evaluation::factory()->submitted()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_a->id,
        'evaluator_id' => $this->employee_b->id,
    ]);
    Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_b->id,
        'evaluator_id' => $this->employee_a->id,
        'status'       => 'pending',
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/evaluations?status=submitted')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
    expect($data[0]['status'])->toBe('submitted');
});

// ── Evaluations — Submit ───────────────────────────────────────────────────

it('employee can submit their evaluation', function () {
    $empUser = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $empUser->assignRole('employee');
    $this->employee_b->update(['user_id' => $empUser->id]);

    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    $evaluation = Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_a->id,
        'evaluator_id' => $this->employee_b->id,
        'status'       => 'pending',
    ]);

    $this->actingAs($empUser)
        ->postJson("/api/v1/evaluations/{$evaluation->uuid}/submit", [
            'scores'       => ['comunicacao' => 8, 'tecnico' => 9, 'lideranca' => 7],
            'strengths'    => 'Excelente comunicação',
            'improvements' => 'Precisa melhorar apresentação',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Avaliação submetida com sucesso.');

    $this->assertDatabaseHas('evaluations', [
        'id'     => $evaluation->id,
        'status' => 'submitted',
    ]);
});

it('rejects already submitted evaluation', function () {
    $empUser = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $empUser->assignRole('employee');
    $this->employee_b->update(['user_id' => $empUser->id]);

    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    $evaluation = Evaluation::factory()->submitted()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_a->id,
        'evaluator_id' => $this->employee_b->id,
    ]);

    $this->actingAs($empUser)
        ->postJson("/api/v1/evaluations/{$evaluation->uuid}/submit", [
            'scores' => ['tecnico' => 8],
        ])
        ->assertStatus(422);
});

it('requires scores to submit evaluation', function () {
    $empUser = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $empUser->assignRole('employee');
    $this->employee_b->update(['user_id' => $empUser->id]);

    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    $evaluation = Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_a->id,
        'evaluator_id' => $this->employee_b->id,
    ]);

    $this->actingAs($empUser)
        ->postJson("/api/v1/evaluations/{$evaluation->uuid}/submit", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['scores']);
});

// ── Summary ────────────────────────────────────────────────────────────────

it('returns cycle summary with results', function () {
    $cycle = EvaluationCycle::factory()->active()->create(['company_id' => $this->company->id]);
    Evaluation::factory()->submitted()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $this->employee_a->id,
        'evaluator_id' => $this->employee_b->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/evaluations/cycles/{$cycle->id}/summary")
        ->assertOk()
        ->assertJsonStructure(['cycle', 'completion_rate', 'results']);
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/evaluations')->assertUnauthorized();
    $this->getJson('/api/v1/evaluations/cycles')->assertUnauthorized();
});
