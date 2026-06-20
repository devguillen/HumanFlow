<?php

use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->company  = Company::factory()->create(['is_active' => true]);
    $this->admin    = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->admin->assignRole('admin');
    $this->hr = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->hr->assignRole('hr');
    $this->employee_user = User::factory()->create(['company_id' => $this->company->id, 'status' => 'active']);
    $this->employee_user->assignRole('employee');

    $this->category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
});

// ── Listing ────────────────────────────────────────────────────────────────

it('lists documents for authenticated HR', function () {
    Document::factory(3)->create([
        'company_id'  => $this->company->id,
        'uploaded_by' => $this->hr->id,
        'category_id' => $this->category->id,
    ]);

    $this->actingAs($this->hr)
        ->getJson('/api/v1/documents')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

it('returns documents only for user company', function () {
    $other = Company::factory()->create();
    $otherCat = DocumentCategory::factory()->create(['company_id' => $other->id]);
    Document::factory()->create(['company_id' => $other->id, 'uploaded_by' => $this->hr->id, 'category_id' => $otherCat->id]);
    Document::factory(2)->create(['company_id' => $this->company->id, 'uploaded_by' => $this->hr->id, 'category_id' => $this->category->id]);

    $data = $this->actingAs($this->admin)
        ->getJson('/api/v1/documents')
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(2);
});

it('filters documents by employee', function () {
    $other_emp = Employee::factory()->create(['company_id' => $this->company->id]);
    Document::factory()->create(['company_id' => $this->company->id, 'uploaded_by' => $this->admin->id, 'category_id' => $this->category->id, 'employee_id' => $this->employee->id]);
    Document::factory()->create(['company_id' => $this->company->id, 'uploaded_by' => $this->admin->id, 'category_id' => $this->category->id, 'employee_id' => $other_emp->id]);

    $data = $this->actingAs($this->admin)
        ->getJson("/api/v1/documents?employee_id={$this->employee->id}")
        ->assertOk()
        ->json('data');

    expect(count($data))->toBe(1);
});

// ── Upload ─────────────────────────────────────────────────────────────────

it('uploads a document successfully', function () {
    $file = UploadedFile::fake()->create('contract.pdf', 512, 'application/pdf');

    $this->actingAs($this->hr)
        ->postJson('/api/v1/documents', [
            'title'       => 'Contrato de Trabalho',
            'category_id' => $this->category->id,
            'employee_id' => $this->employee->id,
            'file'        => $file,
        ])
        ->assertStatus(201)
        ->assertJsonPath('document.title', 'Contrato de Trabalho');

    $this->assertDatabaseHas('documents', [
        'title'      => 'Contrato de Trabalho',
        'company_id' => $this->company->id,
    ]);
});

it('requires title, category and file to upload', function () {
    $this->actingAs($this->hr)
        ->postJson('/api/v1/documents', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'category_id', 'file']);
});

it('rejects files over 20MB', function () {
    $file = UploadedFile::fake()->create('huge.pdf', 21000, 'application/pdf');

    $this->actingAs($this->hr)
        ->postJson('/api/v1/documents', [
            'title'       => 'Huge File',
            'category_id' => $this->category->id,
            'file'        => $file,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['file']);
});

it('rejects invalid mime types', function () {
    $file = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

    $this->actingAs($this->hr)
        ->postJson('/api/v1/documents', [
            'title'       => 'Bad File',
            'category_id' => $this->category->id,
            'file'        => $file,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['file']);
});

it('sets status to pending_signature when requires_signature is true', function () {
    $file = UploadedFile::fake()->create('contract.pdf', 100, 'application/pdf');

    $this->actingAs($this->hr)
        ->postJson('/api/v1/documents', [
            'title'              => 'Requires Signature',
            'category_id'        => $this->category->id,
            'file'               => $file,
            'requires_signature' => true,
        ])
        ->assertStatus(201);

    $this->assertDatabaseHas('documents', [
        'title'  => 'Requires Signature',
        'status' => 'pending_signature',
    ]);
});

it('prevents employee role from uploading documents', function () {
    $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

    $this->actingAs($this->employee_user)
        ->postJson('/api/v1/documents', [
            'title'       => 'Doc',
            'category_id' => $this->category->id,
            'file'        => $file,
        ])
        ->assertStatus(403);
});

// ── Delete ─────────────────────────────────────────────────────────────────

it('deletes a document', function () {
    $doc = Document::factory()->create([
        'company_id'  => $this->company->id,
        'uploaded_by' => $this->admin->id,
        'category_id' => $this->category->id,
        'file_path'   => 'documents/test/file.pdf',
        'disk'        => 'local',
    ]);

    Storage::fake()->put('documents/test/file.pdf', 'content');

    $this->actingAs($this->admin)
        ->deleteJson("/api/v1/documents/{$doc->uuid}")
        ->assertOk();

    $this->assertSoftDeleted('documents', ['id' => $doc->id]);
});

it('prevents employee from deleting documents', function () {
    $doc = Document::factory()->create([
        'company_id'  => $this->company->id,
        'uploaded_by' => $this->admin->id,
        'category_id' => $this->category->id,
    ]);

    $this->actingAs($this->employee_user)
        ->deleteJson("/api/v1/documents/{$doc->uuid}")
        ->assertStatus(403);
});

// ── Categories ─────────────────────────────────────────────────────────────

it('lists document categories', function () {
    DocumentCategory::factory(3)->create(['company_id' => $this->company->id]);

    $this->actingAs($this->admin)
        ->getJson('/api/v1/documents/categories')
        ->assertOk()
        ->assertJsonStructure(['categories']);
});

// ── Show & Download ────────────────────────────────────────────────────────

it('shows document details by uuid', function () {
    $category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    $document = Document::factory()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson("/api/v1/documents/{$document->uuid}")
        ->assertOk()
        ->assertJsonStructure(['document']);
});

it('downloads a document', function () {
    Storage::fake('local');

    $category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    $document = Document::factory()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
        'file_path'   => 'documents/test.pdf',
        'disk'        => 'local',
    ]);
    Storage::disk('local')->put('documents/test.pdf', 'fake content');

    $this->actingAs($this->admin)
        ->get("/api/v1/documents/{$document->uuid}/download")
        ->assertOk();
});

it('allows signing a pending document signature', function () {
    $category = DocumentCategory::factory()->create(['company_id' => $this->company->id]);
    $document = Document::factory()->create([
        'company_id'  => $this->company->id,
        'category_id' => $category->id,
        'uploaded_by' => $this->admin->id,
        'status'      => 'pending_signature',
    ]);

    \App\Models\DocumentSignature::create([
        'document_id' => $document->id,
        'user_id'     => $this->admin->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->postJson("/api/v1/documents/{$document->uuid}/sign")
        ->assertOk()
        ->assertJsonPath('message', 'Documento assinado com sucesso.');
});

// ── Auth ───────────────────────────────────────────────────────────────────

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/documents')->assertUnauthorized();
});
