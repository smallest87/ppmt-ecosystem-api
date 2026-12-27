<?php

// app/Models/RegulationAuditLog.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulationAuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'regulation_id',
        'regulation_version_id',
        'actor_id',
        'action',
        'meta_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'created_at' => 'datetime',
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

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}