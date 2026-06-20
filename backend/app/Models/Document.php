<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'employee_id', 'category_id', 'uploaded_by',
        'title', 'description', 'file_name', 'file_path', 'disk', 'mime_type',
        'file_size', 'hash', 'version', 'previous_version_id',
        'expiry_date', 'requires_signature', 'is_confidential', 'status', 'metadata',
    ];

    protected $casts = [
        'expiry_date'         => 'date',
        'requires_signature'  => 'boolean',
        'is_confidential'     => 'boolean',
        'file_size'           => 'integer',
        'version'             => 'integer',
        'metadata'            => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'previous_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Document::class, 'previous_version_id')->orderByDesc('version');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(DocumentSignature::class);
    }

    public function getDownloadUrlAttribute(): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->file_path, now()->addMinutes(30));
    }

    public function getFileSizeHumanAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes < 1024) return "{$bytes} B";
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }

    public function scopeExpiring($query, int $daysAhead = 30)
    {
        return $query->whereNotNull('expiry_date')
                     ->where('expiry_date', '<=', now()->addDays($daysAhead))
                     ->where('expiry_date', '>=', now());
    }
}
