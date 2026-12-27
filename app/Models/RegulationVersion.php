<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulationVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'regulation_id',
        'version_number',
        'version_label',
        'status',
        'source_type',
        'parent_version_id',
        'content_json',
        'content_hash',
        'approval_quorum_meta',
        'meeting_minute_id',
        'effective_at',
        'approved_by',
        'approved_at',
        'changelog_note',
        'pdf_disk',
        'pdf_path',
        'pdf_original_name',
        'pdf_size_bytes',
        'pdf_sha256',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'content_json' => 'array',
            'approval_quorum_meta' => 'array',
            'effective_at' => 'datetime',
            'approved_at' => 'datetime',
            'pdf_size_bytes' => 'integer',
        ];
    }

    public function regulation(): BelongsTo
    {
        return $this->belongsTo(Regulation::class);
    }

    public function parentVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_version_id');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(RegulationDiscussion::class);
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(RegulationAmendment::class);
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(RegulationAcknowledgement::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasPdfAttachment(): bool
    {
        return filled($this->pdf_path);
    }
}