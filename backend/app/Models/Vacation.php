<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vacation extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'employee_id', 'entitlement_id', 'requested_by',
        'start_date', 'end_date', 'working_days', 'days_sold',
        'is_split', 'split_part', 'notes', 'status',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'working_days' => 'integer',
        'days_sold'    => 'integer',
        'is_split'     => 'boolean',
        'split_part'   => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(VacationEntitlement::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'approved_manager']);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved_hr';
    }

    public function getTotalDaysAttribute(): int
    {
        return $this->working_days + $this->days_sold;
    }
}
