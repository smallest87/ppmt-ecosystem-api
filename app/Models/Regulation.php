<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Regulation extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_PUBLIC_CONSULTATION = 'public_consultation';
    public const STATUS_DELIBERATION = 'deliberation';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'slug',
        'code',
        'title',
        'category',
        'scope',
        'summary',
        'status',
        'current_version_id',
        'parent_regulation_id',
        'consultation_opens_at',
        'consultation_closes_at',
        'is_locked_for_discussion',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'consultation_opens_at' => 'datetime',
            'consultation_closes_at' => 'datetime',
            'is_locked_for_discussion' => 'boolean',
        ];
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(RegulationVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RegulationVersion::class)->orderByDesc('version_number');
    }

    public function parentRegulation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_regulation_id');
    }

    public function childRegulations(): HasMany
    {
        return $this->hasMany(self::class, 'parent_regulation_id');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(RegulationDiscussion::class);
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(RegulationAmendment::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(RegulationAuditLog::class)->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isConsultationOpen(): bool
    {
        if ($this->is_locked_for_discussion || $this->status !== self::STATUS_PUBLIC_CONSULTATION) {
            return false;
        }

        $now = now();
        if ($this->consultation_opens_at && $now->lt($this->consultation_opens_at)) {
            return false;
        }
        if ($this->consultation_closes_at && $now->gt($this->consultation_closes_at)) {
            return false;
        }

        return true;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}