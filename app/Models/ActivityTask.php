<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityTask extends Model
{
    protected $fillable = [
        'activity_id',
        'team_id',
        'title',
        'description',
        'priority',
        'status',
        'due_at',
        'completed_at',
        'assigned_user_id',
        'assigned_name',
        'created_by',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(ActivityTeam::class, 'team_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(ActivityResource::class, 'task_id');
    }

    public function getResolvedAssignedNameAttribute(): string
    {
        return $this->assignedUser?->name ?? $this->assigned_name ?? '-';
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && ! in_array($this->status, ['done', 'cancelled'], true);
    }
}