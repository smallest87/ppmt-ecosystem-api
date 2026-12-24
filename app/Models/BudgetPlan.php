<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetPlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'period_month',
        'title',
        'status',
        'opening_balance_mode',
        'opening_balance_manual',
        'opening_balance_note',
        'opening_balance_updated_by',
        'opening_balance_updated_at',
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
            'opening_balance_manual' => 'integer',
            'opening_balance_updated_at' => 'datetime',
            'established_at' => 'datetime',
        ];
    }

    public function openingBalanceUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opening_balance_updated_by');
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

    public function hasManualOpeningBalance(): bool
    {
        return ($this->opening_balance_mode ?? 'auto') === 'manual'
            && $this->opening_balance_manual !== null;
    }

    public function resolveOpeningBalance(int $systemCalculated): int
    {
        return $this->hasManualOpeningBalance()
            ? (int) $this->opening_balance_manual
            : $systemCalculated;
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
        return $this->total_pagu - $this->total_realized;
    }

    public function inKindContributions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InKindContribution::class, 'budget_plan_id');
    }
}