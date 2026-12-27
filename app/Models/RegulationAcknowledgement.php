<?php

// app/Models/RegulationAcknowledgement.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulationAcknowledgement extends Model
{
    use HasFactory;

    protected $fillable = [
        'regulation_version_id',
        'user_id',
        'unit_id',
        'ack_type',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RegulationVersion::class, 'regulation_version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}