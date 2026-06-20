<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditService
{
    public function __construct(private readonly Request $request) {}

    public function log(
        string  $action,
        string  $entityType,
        string  $entityId   = '',
        string  $entityLabel = '',
        array   $oldValues  = [],
        array   $newValues  = [],
        array   $metadata   = []
    ): void {
        if (!config('humanflow.audit.enabled', true)) return;

        $user = Auth::user();

        AuditLog::create([
            'uuid'         => Str::uuid(),
            'company_id'   => $user?->company_id,
            'user_id'      => $user?->id,
            'user_name'    => $user?->name,
            'user_email'   => $user?->email,
            'action'       => $action,
            'entity_type'  => $entityType,
            'entity_id'    => $entityId,
            'entity_label' => $entityLabel,
            'old_values'   => $oldValues ?: null,
            'new_values'   => $newValues ?: null,
            'metadata'     => $metadata ?: null,
            'ip_address'   => $this->request->ip(),
            'user_agent'   => $this->request->userAgent(),
            'url'          => $this->request->fullUrl(),
            'method'       => $this->request->method(),
            'occurred_at'  => now(),
        ]);
    }
}
