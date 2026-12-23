<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetPosition extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'budget_plan_id',
        'reference_code',
        'type',
        'name',
        'purpose',
        'origin',
        'initial_source',
        'pagu_amount',
        'suggested_amount',
        'is_agreed',
        'is_locked',
        'is_non_target',
        'budget_user_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pagu_amount' => 'integer',
            'suggested_amount' => 'integer',
            'is_agreed' => 'boolean',
            'is_locked' => 'boolean',
            'is_non_target' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BudgetPlan::class, 'budget_plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetPositionItem::class)->orderBy('sort_order');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * Jika pos memiliki rincian sub-item, pagu efektif mengikuti jumlah sub-item;
     * jika tidak punya sub-item, mengikuti pagu_amount pos langsung.
     */
    public function getEffectivePaguAttribute(): int
    {
        if ($this->relationLoaded('items') ? $this->items->isNotEmpty() : $this->items()->exists()) {
            return (int) $this->items->sum(fn (BudgetPositionItem $item) => (int) ($item->amount ?? 0));
        }

        return (int) ($this->pagu_amount ?? 0);
    }

    public function getTotalRealizedAttribute(): int
    {
        $directExpense = $this->ledgerEntries
            ->where('type', 'expense')
            ->sum('amount');

        $itemsExpense = $this->items->sum(fn (BudgetPositionItem $item) => $item->total_realized);

        return (int) ($directExpense + $itemsExpense);
    }

    public function getTotalIncomeRealizedAttribute(): int
    {
        if ($this->relationLoaded('items') ? $this->items->isNotEmpty() : $this->items()->exists()) {
            return (int) $this->items->sum(fn (BudgetPositionItem $item) => $item->total_income_realized);
        }

        return (int) $this->ledgerEntries
            ->where('type', 'income')
            ->sum('amount');
    }

    public function getRemainingPaguAttribute(): int
    {
        return $this->effective_pagu - $this->total_realized;
    }
}