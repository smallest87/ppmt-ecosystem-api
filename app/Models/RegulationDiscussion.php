<?php

// app/Models/RegulationDiscussion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulationDiscussion extends Model
{
    use HasFactory;

    public const VISIBILITY_PENGURUS_ONLY = 'pengurus_only';
    public const VISIBILITY_RESIDENTS = 'residents';

    protected $fillable = [
        'regulation_id',
        'regulation_version_id',
        'target_path',
        'visibility',
        'title',
        'status',
        'created_by',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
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

    public function comments(): HasMany
    {
        return $this->hasMany(RegulationComment::class, 'discussion_id')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}