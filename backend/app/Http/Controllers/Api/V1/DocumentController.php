<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Document::class);

        $documents = Document::with(['employee:id,full_name', 'category:id,name', 'uploadedBy:id,name'])
            ->where('company_id', auth()->user()->company_id)
            ->when($request->employee_id, fn($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('title', 'ilike', "%{$request->search}%"))
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 15));

        return response()->json([
            'data' => $documents->map(fn($d) => [
                'id'            => $d->id,
                'uuid'          => $d->uuid,
                'title'         => $d->title,
                'category'      => $d->category?->name,
                'employee'      => $d->employee?->full_name,
                'uploaded_by'   => $d->uploadedBy?->name,
                'mime_type'     => $d->mime_type,
                'file_size'     => $d->file_size_human,
                'version'       => $d->version,
                'expiry_date'   => $d->expiry_date?->format('d/m/Y'),
                'is_expired'    => $d->isExpired(),
                'status'        => $d->status,
                'is_confidential' => $d->is_confidential,
                'created_at'    => $d->created_at->format('d/m/Y H:i'),
            ]),
            'meta' => ['total' => $documents->total()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('upload', Document::class);

        $request->validate([
            'title'           => 'required|string|max:200',
            'category_id'     => 'required|integer|exists:document_categories,id',
            'employee_id'     => 'nullable|integer|exists:employees,id',
            'file'            => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
            'description'     => 'nullable|string|max:500',
            'expiry_date'     => 'nullable|date|after:today',
            'is_confidential' => 'boolean',
            'requires_signature' => 'boolean',
        ]);

        $file        = $request->file('file');
        $fileName    = $file->getClientOriginalName();
        $storagePath = "documents/" . auth()->user()->company_id . "/" . Str::uuid();
        $disk        = config('filesystems.default', 'local');

        $filePath = $file->storeAs($storagePath, $fileName, $disk);

        $document = Document::create([
            'uuid'               => Str::uuid(),
            'company_id'         => auth()->user()->company_id,
            'employee_id'        => $request->employee_id,
            'category_id'        => $request->category_id,
            'uploaded_by'        => auth()->id(),
            'title'              => $request->title,
            'description'        => $request->description,
            'file_name'          => $fileName,
            'file_path'          => $filePath,
            'disk'               => $disk,
            'mime_type'          => $file->getMimeType(),
            'file_size'          => $file->getSize(),
            'hash'               => hash_file('sha256', $file->getRealPath()),
            'version'            => 1,
            'expiry_date'        => $request->expiry_date,
            'requires_signature' => $request->boolean('requires_signature'),
            'is_confidential'    => $request->boolean('is_confidential'),
            'status'             => $request->boolean('requires_signature') ? 'pending_signature' : 'active',
        ]);

        $this->auditService->log('document.uploaded', 'Document', (string) $document->id, $document->title);

        return response()->json([
            'message'  => 'Documento enviado com sucesso.',
            'document' => ['id' => $document->id, 'uuid' => $document->uuid, 'title' => $document->title],
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $document = Document::with(['employee', 'category', 'uploadedBy', 'signatures.user'])
            ->where('uuid', $uuid)
            ->where('company_id', auth()->user()->company_id)
            ->firstOrFail();

        $this->authorize('view', $document);

        return response()->json([
            'document' => array_merge($document->toArray(), [
                'download_url' => $document->download_url,
            ]),
        ]);
    }

    public function download(string $uuid): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $document = Document::where('uuid', $uuid)
            ->where('company_id', auth()->user()->company_id)
            ->firstOrFail();

        $this->authorize('view', $document);

        $this->auditService->log('document.downloaded', 'Document', (string) $document->id, $document->title);

        return Storage::disk($document->disk)->download($document->file_path, $document->file_name);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $document = Document::where('uuid', $uuid)
            ->where('company_id', auth()->user()->company_id)
            ->firstOrFail();

        $this->authorize('delete', $document);

        Storage::disk($document->disk)->delete($document->file_path);
        $document->delete();

        $this->auditService->log('document.deleted', 'Document', (string) $document->id, $document->title);

        return response()->json(['message' => 'Documento excluído com sucesso.']);
    }

    public function sign(Request $request, string $uuid): JsonResponse
    {
        $document = Document::where('uuid', $uuid)->where('company_id', auth()->user()->company_id)->firstOrFail();

        \App\Models\DocumentSignature::where('document_id', $document->id)
            ->where('user_id', auth()->id())
            ->firstOrFail()
            ->update([
                'status'         => 'signed',
                'signed_at'      => now(),
                'ip_address'     => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'signature_hash' => hash('sha256', auth()->id() . $document->uuid . now()->timestamp),
            ]);

        $allSigned = $document->signatures()->where('status', '!=', 'signed')->doesntExist();
        if ($allSigned) {
            $document->update(['status' => 'active']);
        }

        $this->auditService->log('document.signed', 'Document', (string) $document->id, $document->title);

        return response()->json(['message' => 'Documento assinado com sucesso.']);
    }

    public function categories(): JsonResponse
    {
        $categories = DocumentCategory::where('company_id', auth()->user()->company_id)
            ->active()
            ->orderBy('name')
            ->get();

        return response()->json(['categories' => $categories]);
    }
}
