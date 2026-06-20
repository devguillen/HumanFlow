<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EvaluationCycle extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'company_id', 'name', 'description', 'type',
        'start_date', 'end_date', 'deadline', 'status', 'competencies',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'deadline'     => 'date',
        'competencies' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'cycle_id');
    }

    public function getCompletionRateAttribute(): float
    {
        $total = $this->evaluations()->count();
        if ($total === 0) return 0;
        $submitted = $this->evaluations()->where('status', 'submitted')->count();
        return round(($submitted / $total) * 100, 1);
    }
}
