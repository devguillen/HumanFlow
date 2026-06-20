<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAction extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id', 'actor_id', 'step', 'role_required',
        'action', 'comments', 'acted_at', 'status',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
        'step'     => 'integer',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
