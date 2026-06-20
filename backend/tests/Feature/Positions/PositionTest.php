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
});

// ── Listing ────────────────────────────────────────────────────────────────

it('lists positions for authenticated user', function () {
    Position::factory(5)->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/positions')
        ->assertOk()
        ->assertJsonStructure(['data']);
});

it('returns positions only for the user company', function () {
    $other = Company::factory()->create();
    Position::factory(3)->create(['company_id' => $other->id]);
    Position::factory(2)->create(['company_id' => $this->company->id]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/positions')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(2);
});

it('filters positions by level', function () {
    Position::factory()->create(['company_id' => $this->company->id, 'level' => 'senior']);
    Position::factory()->create(['company_id' => $this->company->id, 'level' => 'junior']);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/positions?level=senior')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
    expect($data[0]['level'])->toBe('senior');
});

it('filters positions by active status', function () {
    Position::factory()->create(['company_id' => $this->company->id, 'is_active' => true]);
    Position::factory()->create(['company_id' => $this->company->id, 'is_active' => false]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/positions?active=1')
        ->assertOk()
        ->json('data');

    foreach ($data as $pos) {
        expect($pos['is_active'])->toBeTrue();
    }
});

// ── Creation ───────────────────────────────────────────────────────────────

it('creates a position with valid data', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/positions', [
            'title'         => 'Desenvolvedor Sênior',
            'level'         => 'senior',
            'base_salary'   => 12000,
            'salary_min'    => 10000,
            'salary_max'    => 15000,
            'department_id' => $this->department->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('position.title', 'Desenvolvedor Sênior')
        ->assertJsonPath('position.level', 'senior');

    $this->assertDatabaseHas('positions', [
        'title'      => 'Desenvolvedor Sênior',
        'company_id' => $this->company->id,
    ]);
});

it('requires title and level to create a position', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/positions', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'level']);
});

it('rejects invalid level value', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/positions', [
            'title' => 'Teste',
            'level' => 'godlike',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['level']);
});

it('rejects salary_min greater than salary_max', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/positions', [
            'title'       => 'Teste',
            'level'       => 'pleno',
            'salary_min'  => 15000,
            'salary_max'  => 5000,
        ])
        ->assertStatus(422);
});

it('prevents employee role from creating positions', function () {
    $emp = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $emp->assignRole('employee');

    $this->actingAs($emp)
        ->postJson('/api/v1/positions', ['title' => 'Test', 'level' => 'junior'])
        ->assertStatus(403);
});

// ── Update ─────────────────────────────────────────────────────────────────

it('updates a position successfully', function () {
    $position = Position::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->putJson("/api/v1/positions/{$position->id}", [
            'title'       => 'Updated Title',
            'base_salary' => 9999,
        ])
        ->assertOk()
        ->assertJsonPath('position.title', 'Updated Title');
});

it('deactivates a position', function () {
    $position = Position::factory()->create(['company_id' => $this->company->id, 'is_active' => true]);

    $this->actingAs($this->admin)
        ->putJson("/api/v1/positions/{$position->id}", ['is_active' => false])
        ->assertOk();

    $this->assertDatabaseHas('positions', ['id' => $position->id, 'is_active' => false]);
});

// ── Show & Delete ──────────────────────────────────────────────────────────

it('shows a position by id', function () {
    $position = Position::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/positions/{$position->id}")
        ->assertOk()
        ->assertJsonStructure(['position']);
});

it('deletes a position without employees', function () {
    $position = Position::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/positions/{$position->id}")
        ->assertOk();

    $this->assertSoftDeleted('positions', ['id' => $position->id]);
});

it('rejects deletion of position with linked employees', function () {
    $position = Position::factory()->create(['company_id' => $this->company->id]);
    Employee::factory()->create(['company_id' => $this->company->id, 'position_id' => $position->id]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/positions/{$position->id}")
        ->assertStatus(422);
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/positions')->assertUnauthorized();
});
