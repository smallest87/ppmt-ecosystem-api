<?php

// app/Models/RegulationAmendment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulationAmendment extends Model
{
    use HasFactory;

    protected $fillable = [
        'regulation_id',
        'regulation_version_id',
        'target_path',
        'proposed_by',
        'unit_id',
        'change_type',
        'original_text',
        'proposed_text',
        'rationale',
        'status',
        'reviewer_note',
        'reviewed_by',
        'reviewed_at',
        'merged_version_id',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function regulation(): BelongsTo
    {
        return $this->belongsTo(Regulation::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RegulationVersion::class, 'regulation_version_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(RegulationAmendmentVote::class, 'amendment_id');
    }

    public function mergedVersion(): BelongsTo
    {
        return $this->belongsTo(RegulationVersion::class, 'merged_version_id');
    }
}