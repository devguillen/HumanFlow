<?php

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::factory()->create(['is_active' => true]);
    $this->admin   = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
});

// ── Listing ────────────────────────────────────────────────────────────────

it('lists departments for authenticated user', function () {
    Department::factory(3)->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/departments')
        ->assertOk()
        ->assertJsonStructure(['data']);
});

it('returns departments only for user company', function () {
    $other = Company::factory()->create();
    Department::factory(2)->create(['company_id' => $other->id]);
    Department::factory(2)->create(['company_id' => $this->company->id]);

    $response = $this->actingAs($this->admin)
        ->getJson('/api/v1/departments')
        ->assertOk();

    $data = $response->json('data');
    expect(count($data))->toBe(2);
});

it('returns tree structure with parent-child hierarchy', function () {
    $parent = Department::factory()->create(['company_id' => $this->company->id]);
    Department::factory(2)->create(['company_id' => $this->company->id, 'parent_id' => $parent->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/departments/tree')
        ->assertOk()
        ->assertJsonStructure(['tree']);
});

// ── Creation ───────────────────────────────────────────────────────────────

it('creates a department with valid data', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/departments', [
            'name'        => 'Engenharia',
            'code'        => 'ENG',
            'cost_center' => 'CC010',
        ])
        ->assertStatus(201)
        ->assertJsonPath('department.name', 'Engenharia');

    $this->assertDatabaseHas('departments', [
        'name'       => 'Engenharia',
        'company_id' => $this->company->id,
    ]);
});

it('creates a sub-department linked to parent', function () {
    $parent = Department::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->postJson('/api/v1/departments', [
            'name'      => 'Backend',
            'parent_id' => $parent->id,
        ])
        ->assertStatus(201)
        ->assertJsonPath('department.parent_id', $parent->id);
});

it('requires name to create department', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/v1/departments', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('rejects duplicate code within same company', function () {
    Department::factory()->create(['company_id' => $this->company->id, 'code' => 'ENG']);

    $this->actingAs($this->admin)
        ->postJson('/api/v1/departments', ['name' => 'Outro', 'code' => 'ENG'])
        ->assertStatus(422);
});

it('prevents employee role from creating departments', function () {
    $employee = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $employee->assignRole('employee');

    $this->actingAs($employee)
        ->postJson('/api/v1/departments', ['name' => 'Test'])
        ->assertStatus(403);
});

// ── Update ─────────────────────────────────────────────────────────────────

it('updates a department name and cost center', function () {
    $dept = Department::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->putJson("/api/v1/departments/{$dept->id}", [
            'name'        => 'Novo Nome',
            'cost_center' => 'CC999',
        ])
        ->assertOk()
        ->assertJsonPath('department.name', 'Novo Nome');

    $this->assertDatabaseHas('departments', ['id' => $dept->id, 'cost_center' => 'CC999']);
});

it('returns 404 when updating nonexistent department', function () {
    $this->actingAs($this->admin)
        ->putJson('/api/v1/departments/999999', ['name' => 'X'])
        ->assertNotFound();
});

// ── Delete ─────────────────────────────────────────────────────────────────

it('deletes a department with no employees', function () {
    $dept = Department::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/departments/{$dept->id}")
        ->assertOk();

    $this->assertSoftDeleted('departments', ['id' => $dept->id]);
});

it('rejects deletion of department with active employees', function () {
    $dept = Department::factory()->create(['company_id' => $this->company->id]);
    Employee::factory()->create(['company_id' => $this->company->id, 'department_id' => $dept->id, 'status' => 'active']);

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/departments/{$dept->id}")
        ->assertStatus(422);
});

it('shows a department by id', function () {
    $dept = Department::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/departments/{$dept->id}")
        ->assertOk()
        ->assertJsonStructure(['department']);
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/departments')->assertUnauthorized();
});
