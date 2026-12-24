<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetPositionItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'budget_position_id',
        'item_code',
        'name',
        'note',
        'amount',
        'suggested_amount',
        'is_agreed',
        'is_locked',
        'is_non_target',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'suggested_amount' => 'integer',
            'is_agreed' => 'boolean',
            'is_locked' => 'boolean',
            'is_non_target' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(BudgetPosition::class, 'budget_position_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function getTotalRealizedAttribute(): int
    {
        return (int) $this->ledgerEntries
            ->where('type', 'expense')
            ->sum('amount');
    }

    public function getTotalIncomeRealizedAttribute(): int
    {
        return (int) $this->ledgerEntries
            ->where('type', 'income')
            ->sum('amount');
    }

    public function getRemainingPaguAttribute(): int
    {
        return (int) ($this->amount ?? 0) - $this->total_realized;
    }

    public function getLastRealizedAtAttribute(): ?string
    {
        $latest = $this->ledgerEntries
            ->where('type', 'expense')
            ->sortByDesc('realized_at')
            ->first();

        return $latest?->realized_at?->format('Y-m-d H:i');
    }

    public function inKindContributions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InKindContribution::class, 'budget_position_item_id');
    }
}