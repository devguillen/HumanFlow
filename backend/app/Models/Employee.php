<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'user_id', 'department_id', 'position_id', 'manager_id',
        'registration', 'full_name', 'social_name', 'cpf', 'rg', 'rg_issuer', 'rg_state',
        'birth_date', 'gender', 'marital_status', 'nationality', 'pis_pasep',
        'ctps_number', 'ctps_series', 'ctps_state',
        'personal_email', 'corporate_email', 'phone', 'mobile',
        'address_street', 'address_number', 'address_complement', 'address_neighborhood',
        'address_city', 'address_state', 'address_zip',
        'hire_date', 'termination_date', 'contract_type', 'work_regime', 'work_schedule',
        'salary', 'salary_type', 'bank_name', 'bank_agency', 'bank_account', 'bank_account_type',
        'status', 'photo_url', 'notes',
    ];

    protected $casts = [
        'birth_date'       => 'date',
        'hire_date'        => 'date',
        'termination_date' => 'date',
        'salary'           => 'decimal:2',
    ];

    protected $hidden = [
        'cpf', 'rg', 'pis_pasep', 'bank_account', 'bank_agency',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(EmployeeHistory::class)->orderByDesc('effective_date');
    }

    public function vacationEntitlements(): HasMany
    {
        return $this->hasMany(VacationEntitlement::class);
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function evaluationsReceived(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluated_id');
    }

    public function evaluationsGiven(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluator_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('full_name', 'ilike', "%{$term}%")
              ->orWhere('registration', 'ilike', "%{$term}%")
              ->orWhere('corporate_email', 'ilike', "%{$term}%")
              ->orWhere('cpf', 'ilike', "%{$term}%");
        });
    }

    // ─── Accessors ───────────────────────────────────────────────────────────

    public function getDisplayNameAttribute(): string
    {
        return $this->social_name ?? $this->full_name;
    }

    public function getYearsOfServiceAttribute(): float
    {
        $end = $this->termination_date ?? now();
        return round($this->hire_date->diffInDays($end) / 365.25, 1);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
