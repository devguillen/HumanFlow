<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalRequest extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'workflow_definition_id', 'requested_by',
        'approvable_type', 'approvable_id',
        'type', 'title', 'description', 'current_step', 'steps_data',
        'status', 'rejection_reason', 'completed_at',
    ];

    protected $casts = [
        'steps_data'   => 'array',
        'current_step' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function workflowDefinition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class, 'request_id')->orderBy('step');
    }

    public function currentAction(): HasMany
    {
        return $this->hasMany(ApprovalAction::class, 'request_id')
                    ->where('step', $this->current_step)
                    ->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'in_review']);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'cancelled']);
    }
}
