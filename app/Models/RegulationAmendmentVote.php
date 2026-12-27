<?php

// app/Models/RegulationAmendmentVote.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulationAmendmentVote extends Model
{
    use HasFactory;

    protected $fillable = [
        'amendment_id',
        'user_id',
        'unit_id',
        'vote',
    ];

    public function amendment(): BelongsTo
    {
        return $this->belongsTo(RegulationAmendment::class, 'amendment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}