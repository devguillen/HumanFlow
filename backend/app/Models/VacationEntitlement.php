<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VacationEntitlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'acquisition_start', 'acquisition_end',
        'concession_deadline', 'days_entitled', 'days_taken', 'days_sold', 'status',
    ];

    protected $casts = [
        'acquisition_start'   => 'date',
        'acquisition_end'     => 'date',
        'concession_deadline' => 'date',
        'days_entitled'       => 'integer',
        'days_taken'          => 'integer',
        'days_sold'           => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class, 'entitlement_id');
    }

    public function getDaysBalanceAttribute(): int
    {
        return $this->days_entitled - $this->days_taken - $this->days_sold;
    }

    public function isExpired(): bool
    {
        return $this->concession_deadline->isPast() && $this->days_balance > 0;
    }
}
