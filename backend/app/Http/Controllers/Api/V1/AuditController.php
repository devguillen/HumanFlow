<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('view', AuditLog::class);

        $logs = AuditLog::with('user:id,name,email')
            ->forCompany(auth()->user()->company_id)
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->action, fn($q) => $q->where('action', 'like', "%{$request->action}%"))
            ->when($request->entity_type, fn($q) => $q->where('entity_type', $request->entity_type))
            ->when($request->from, fn($q) => $q->where('occurred_at', '>=', $request->from))
            ->when($request->to, fn($q) => $q->where('occurred_at', '<=', $request->to))
            ->orderByDesc('occurred_at')
            ->paginate((int) $request->get('per_page', 25));

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id'           => $log->id,
                'user'         => $log->user_name ?? $log->user?->name,
                'email'        => $log->user_email ?? $log->user?->email,
                'action'       => $log->action,
                'entity_type'  => $log->entity_type,
                'entity_id'    => $log->entity_id,
                'entity_label' => $log->entity_label,
                'ip_address'   => $log->ip_address,
                'occurred_at'  => $log->occurred_at->format('d/m/Y H:i:s'),
                'old_values'   => $log->old_values,
                'new_values'   => $log->new_values,
            ]),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page'    => $logs->lastPage(),
                'total'        => $logs->total(),
            ],
        ]);
    }
}
