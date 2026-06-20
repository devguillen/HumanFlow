<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Position extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'department_id', 'title', 'code', 'description',
        'requirements', 'level', 'base_salary', 'salary_min', 'salary_max',
        'cbo_code', 'is_active',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'salary_min'  => 'decimal:2',
        'salary_max'  => 'decimal:2',
        'is_active'   => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getLevelLabelAttribute(): string
    {
        return match($this->level) {
            'junior'      => 'Júnior',
            'pleno'       => 'Pleno',
            'senior'      => 'Sênior',
            'lead'        => 'Tech Lead',
            'coordinator' => 'Coordenador',
            'manager'     => 'Gerente',
            'director'    => 'Diretor',
            'c_level'     => 'C-Level',
            default       => $this->level,
        };
    }
}
