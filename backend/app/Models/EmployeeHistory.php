<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeHistory extends Model
{
    use HasFactory;

    protected $table = 'employee_history';

    protected $fillable = [
        'employee_id', 'changed_by', 'event_type', 'title',
        'description', 'previous_data', 'new_data', 'effective_date',
    ];

    protected $casts = [
        'previous_data'  => 'array',
        'new_data'       => 'array',
        'effective_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getEventTypeLabelAttribute(): string
    {
        return match($this->event_type) {
            'hired'             => 'Admissão',
            'promoted'          => 'Promoção',
            'transferred'       => 'Transferência',
            'salary_change'     => 'Alteração Salarial',
            'position_change'   => 'Mudança de Cargo',
            'department_change' => 'Mudança de Departamento',
            'status_change'     => 'Mudança de Status',
            'terminated'        => 'Desligamento',
            'rehired'           => 'Recontratação',
            'manager_change'    => 'Mudança de Gestor',
            default             => $this->event_type,
        };
    }
}
