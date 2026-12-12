<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = [
        'title',
        'activity_type',
        'description',
        'location',
        'starts_at',
        'ends_at',
        'status',
        'meeting_minute_id',
        'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function resources(): HasMany
    {
        return $this->hasMany(ActivityResource::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(ActivityTeam::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ActivityTask::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ActivityAttendance::class);
    }
}