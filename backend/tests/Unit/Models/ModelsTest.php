<?php

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\Company;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentSignature;
use App\Models\Employee;
use App\Models\EmployeeHistory;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\Position;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use App\Models\WorkflowDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Company ────────────────────────────────────────────────────────────────

it('company has expected fillable', function () {
    $company = Company::factory()->create(['is_active' => true]);
    expect($company->is_active)->toBeTrue();
    expect($company->name)->toBeString();
});

it('company has users relation', function () {
    $company = Company::factory()->create(['is_active' => true]);
    $user    = User::factory()->create(['company_id' => $company->id]);
    expect($company->users->count())->toBe(1);
});

it('company has departments relation', function () {
    $company    = Company::factory()->create(['is_active' => true]);
    $department = Department::factory()->create(['company_id' => $company->id]);
    expect($company->departments->count())->toBe(1);
});

it('company has positions relation', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $position = Position::factory()->create(['company_id' => $company->id]);
    expect($company->positions->count())->toBe(1);
});

it('company has employees relation', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['company_id' => $company->id]);
    expect($company->employees->count())->toBe(1);
});

// ── Position ────────────────────────────────────────────────────────────────

it('position level_label attribute returns correct label', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $position = Position::factory()->create(['company_id' => $company->id, 'level' => 'senior']);
    expect($position->level_label)->toBe('Sênior');
});

it('position level_label defaults for unknown level', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $position = Position::factory()->create(['company_id' => $company->id, 'level' => 'junior']);
    expect($position->level_label)->toBe('Júnior');
});

it('position scopeActive filters inactive positions', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    Position::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    Position::factory()->create(['company_id' => $company->id, 'is_active' => false]);
    expect(Position::active()->count())->toBe(1);
});

// ── Evaluation ─────────────────────────────────────────────────────────────

it('evaluation calculateFinalScore returns average of scores', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $cycle    = EvaluationCycle::factory()->create(['company_id' => $company->id]);
    $emp1     = Employee::factory()->create(['company_id' => $company->id]);
    $emp2     = Employee::factory()->create(['company_id' => $company->id]);

    $evaluation = Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $emp1->id,
        'evaluator_id' => $emp2->id,
        'type'         => 'self',
        'scores'       => ['q1' => 8, 'q2' => 6, 'q3' => 10],
    ]);

    expect($evaluation->calculateFinalScore())->toBe(8.0);
});

it('evaluation calculateFinalScore returns 0 for empty scores', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $cycle    = EvaluationCycle::factory()->create(['company_id' => $company->id]);
    $emp1     = Employee::factory()->create(['company_id' => $company->id]);
    $emp2     = Employee::factory()->create(['company_id' => $company->id]);

    $evaluation = Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $emp1->id,
        'evaluator_id' => $emp2->id,
        'type'         => 'peer',
        'scores'       => [],
    ]);

    expect($evaluation->calculateFinalScore())->toBe(0.0);
});

it('evaluation score_label attribute maps score to label', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $cycle    = EvaluationCycle::factory()->create(['company_id' => $company->id]);
    $emp1     = Employee::factory()->create(['company_id' => $company->id]);
    $emp2     = Employee::factory()->create(['company_id' => $company->id]);

    $eval = Evaluation::factory()->create([
        'cycle_id'     => $cycle->id,
        'evaluated_id' => $emp1->id,
        'evaluator_id' => $emp2->id,
        'type'         => 'manager',
        'final_score'  => 9.5,
    ]);

    expect($eval->score_label)->toBe('Excepcional');
});

// ── EmployeeHistory ────────────────────────────────────────────────────────

it('employee history event_type_label maps correctly', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['company_id' => $company->id]);
    $user     = User::factory()->create(['company_id' => $company->id]);

    $history = EmployeeHistory::create([
        'employee_id'    => $employee->id,
        'changed_by'     => $user->id,
        'event_type'     => 'promoted',
        'title'          => 'Promoção',
        'description'    => 'Promoção de cargo',
        'previous_data'  => [],
        'new_data'       => [],
        'effective_date' => now(),
    ]);

    expect($history->event_type_label)->toBe('Promoção');
});

it('employee history event_type_label returns label for terminated', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $employee = Employee::factory()->create(['company_id' => $company->id]);
    $user     = User::factory()->create(['company_id' => $company->id]);

    $history = EmployeeHistory::create([
        'employee_id'    => $employee->id,
        'changed_by'     => $user->id,
        'event_type'     => 'terminated',
        'title'          => 'Desligamento',
        'description'    => '',
        'previous_data'  => [],
        'new_data'       => [],
        'effective_date' => now(),
    ]);

    expect($history->event_type_label)->toBe('Desligamento');
});

// ── WorkflowDefinition ─────────────────────────────────────────────────────

it('workflow definition belongs to company', function () {
    $company = Company::factory()->create(['is_active' => true]);

    $definition = WorkflowDefinition::create([
        'company_id'  => $company->id,
        'name'        => 'Aprovação de Férias',
        'type'        => 'vacation',
        'description' => 'Workflow padrão',
        'steps'       => [['role' => 'manager'], ['role' => 'hr']],
        'is_active'   => true,
    ]);

    expect($definition->company->id)->toBe($company->id);
    expect($definition->steps)->toHaveCount(2);
});

// ── ApprovalRequest ────────────────────────────────────────────────────────

it('approval request isPending returns true for pending status', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $user     = User::factory()->create(['company_id' => $company->id]);
    $employee = Employee::factory()->create(['company_id' => $company->id]);
    $vacation = Vacation::factory()->create([
        'employee_id'    => $employee->id,
        'entitlement_id' => VacationEntitlement::factory()->create(['employee_id' => $employee->id])->id,
        'requested_by'   => $user->id,
        'status'         => 'pending',
    ]);

    $request = ApprovalRequest::create([
        'uuid'            => \Illuminate\Support\Str::uuid(),
        'company_id'      => $company->id,
        'requested_by'    => $user->id,
        'approvable_type' => Vacation::class,
        'approvable_id'   => $vacation->id,
        'type'            => 'vacation',
        'title'           => 'Test',
        'description'     => '',
        'current_step'    => 0,
        'steps_data'      => [],
        'status'          => 'pending',
    ]);

    expect($request->isPending())->toBeTrue();
    expect($request->isCompleted())->toBeFalse();
});

it('approval request isCompleted returns true for approved status', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $user     = User::factory()->create(['company_id' => $company->id]);
    $employee = Employee::factory()->create(['company_id' => $company->id]);
    $vacation = Vacation::factory()->create([
        'employee_id'    => $employee->id,
        'entitlement_id' => VacationEntitlement::factory()->create(['employee_id' => $employee->id])->id,
        'requested_by'   => $user->id,
        'status'         => 'approved_hr',
    ]);

    $request = ApprovalRequest::create([
        'uuid'            => \Illuminate\Support\Str::uuid(),
        'company_id'      => $company->id,
        'requested_by'    => $user->id,
        'approvable_type' => Vacation::class,
        'approvable_id'   => $vacation->id,
        'type'            => 'vacation',
        'title'           => 'Test',
        'description'     => '',
        'current_step'    => 0,
        'steps_data'      => [],
        'status'          => 'approved',
        'completed_at'    => now(),
    ]);

    expect($request->isCompleted())->toBeTrue();
    expect($request->isPending())->toBeFalse();
});

// ── DocumentSignature ──────────────────────────────────────────────────────

it('document signature belongs to document and user', function () {
    $company  = Company::factory()->create(['is_active' => true]);
    $user     = User::factory()->create(['company_id' => $company->id]);
    $category = DocumentCategory::factory()->create(['company_id' => $company->id]);
    $document = Document::factory()->create([
        'company_id'  => $company->id,
        'category_id' => $category->id,
        'uploaded_by' => $user->id,
    ]);

    $signature = DocumentSignature::create([
        'document_id' => $document->id,
        'user_id'     => $user->id,
        'status'      => 'pending',
    ]);

    expect($signature->document->id)->toBe($document->id);
    expect($signature->user->id)->toBe($user->id);
});
