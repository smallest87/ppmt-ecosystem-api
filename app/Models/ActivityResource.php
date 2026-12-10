<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityResource extends Model
{
    protected $fillable = [
        'activity_id',
        'team_id',
        'task_id',
        'name',
        'resource_category',
        'acquisition_type',
        'quantity',
        'unit',
        'status',
        'source_user_id',
        'source_name',
        'source_contact',
        'due_return_at',
        'returned_at',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'due_return_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Helper nama penyedia (otomatis ambil nama user jika terhubung, atau fallback ke source_name)
    public function getResolvedSourceNameAttribute(): string
    {
        return $this->sourceUser?->name ?? $this->source_name ?? '-';
    }

    // Helper cek apakah barang ini wajib dikembalikan dan belum kembali
    public function getNeedsReturnAttribute(): bool
    {
        return in_array($this->acquisition_type, ['loan', 'rental'], true)
            && $this->status !== 'returned'
            && $this->status !== 'cancelled';
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(ActivityTeam::class, 'team_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ActivityTask::class, 'task_id');
    }
}