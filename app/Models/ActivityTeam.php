<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityTeam extends Model
{
    protected $fillable = [
        'activity_id',
        'name',
        'scope_notes',
        'lead_user_id',
        'lead_name',
        'created_by',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function leadUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_user_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ActivityTask::class, 'team_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(ActivityResource::class, 'team_id');
    }

    public function getResolvedLeadNameAttribute(): string
    {
        return $this->leadUser?->name ?? $this->lead_name ?? '-';
    }
}