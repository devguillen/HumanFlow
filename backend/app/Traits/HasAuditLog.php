<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

trait HasAuditLog
{
    protected static function bootHasAuditLog(): void
    {
        if (!config('humanflow.audit.enabled', true)) return;

        static::created(function ($model) {
            static::writeAuditLog('created', $model, [], $model->toArray());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            if ($dirty) {
                $old = array_intersect_key($model->getOriginal(), $dirty);
                static::writeAuditLog('updated', $model, $old, $dirty);
            }
        });

        static::deleted(function ($model) {
            static::writeAuditLog('deleted', $model, $model->toArray(), []);
        });
    }

    private static function writeAuditLog(string $action, $model, array $old, array $new): void
    {
        $user = Auth::user();
        try {
            AuditLog::create([
                'uuid'         => Str::uuid(),
                'company_id'   => $user?->company_id ?? $model->company_id ?? null,
                'user_id'      => $user?->id,
                'user_name'    => $user?->name,
                'user_email'   => $user?->email,
                'action'       => class_basename($model) . '.' . $action,
                'entity_type'  => class_basename($model),
                'entity_id'    => (string) $model->getKey(),
                'entity_label' => $model->full_name ?? $model->name ?? $model->title ?? null,
                'old_values'   => $old ?: null,
                'new_values'   => $new ?: null,
                'ip_address'   => Request::ip(),
                'url'          => Request::fullUrl(),
                'method'       => Request::method(),
                'occurred_at'  => now(),
            ]);
        } catch (\Throwable) {
            // Never let audit logging break the main flow
        }
    }
}
