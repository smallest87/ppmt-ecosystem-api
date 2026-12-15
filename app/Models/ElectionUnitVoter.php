<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionUnitVoter extends Model
{
    protected $fillable = [
        'election_id',
        'unit_id',
        'voter_user_id',
        'voting_mode',
        'is_present',
        'attended_at',
        'attended_by_user_id',
        'access_token_hash',
        'token_expires_at',
        'magic_token_hash',
        'magic_token_expires_at',
        'has_voted',
        'voted_at',
        'voted_by_user_id',
    ];

    protected $hidden = [
        'access_token_hash',
        'magic_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_present' => 'boolean',
            'attended_at' => 'datetime',
            'token_expires_at' => 'datetime',
            'magic_token_expires_at' => 'datetime',
            'has_voted' => 'boolean',
            'voted_at' => 'datetime',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function voterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voter_user_id');
    }

    public function votedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voted_by_user_id');
    }

    public function attendedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attended_by_user_id');
    }
}