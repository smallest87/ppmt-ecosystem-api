<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetPlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'period_month',
        'title',
        'status',
        'agenda_id',
        'meeting_minute_id',
        'tatib_id',
        'announcement_id',
        'established_at',
        'established_by',
    ];

    protected function casts(): array
    {
        return [
            'established_at' => 'datetime',
        ];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(BudgetPosition::class)->orderBy('sort_order');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class)->orderByDesc('realized_at');
    }

    public function isEstablished(): bool
    {
        return $this->status === 'established';
    }

    public function getTotalPaguAttribute(): int
    {
        return (int) $this->positions->sum(fn (BudgetPosition $pos) => $pos->effective_pagu);
    }

    public function getTotalRealizedAttribute(): int
    {
        return (int) $this->ledgerEntries
            ->where('type', 'expense')
            ->sum('amount');
    }

    public function getRemainingPaguAttribute(): int
    {
        return max(0, $this->total_pagu - $this->total_realized);
    }
}