<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'ends_at',
        'status',
        'allow_online',
        'invalid_votes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'allow_online' => 'boolean',
            'invalid_votes' => 'integer',
        ];
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ElectionCandidate::class)->orderBy('sort_order')->orderBy('number');
    }

    public function unitVoters(): HasMany
    {
        return $this->hasMany(ElectionUnitVoter::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class);
    }

    public function isCurrentlyOpen(): bool
    {
        if ($this->status !== 'open' || ! $this->allow_online) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }
}