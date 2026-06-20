<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evaluation extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'cycle_id', 'evaluated_id', 'evaluator_id', 'type',
        'scores', 'final_score', 'strengths', 'improvements',
        'goals', 'comments', 'status', 'submitted_at', 'acknowledged_at',
    ];

    protected $casts = [
        'scores'          => 'array',
        'final_score'     => 'decimal:2',
        'submitted_at'    => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(EvaluationCycle::class);
    }

    public function evaluated(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'evaluated_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'evaluator_id');
    }

    public function calculateFinalScore(): float
    {
        if (empty($this->scores)) return 0;
        $values = array_values($this->scores);
        return round(array_sum($values) / count($values), 2);
    }

    public function getScoreLabelAttribute(): string
    {
        $score = $this->final_score ?? 0;
        return match(true) {
            $score >= 9   => 'Excepcional',
            $score >= 7   => 'Acima do Esperado',
            $score >= 5   => 'Dentro do Esperado',
            $score >= 3   => 'Abaixo do Esperado',
            default       => 'Insatisfatório',
        };
    }
}
