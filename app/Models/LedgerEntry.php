<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LedgerEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'budget_plan_id',
        'budget_position_id',
        'budget_position_item_id',
        'type',
        'amount',
        'reference_code',
        'cash_category',
        'mandate_holder',
        'proof_status',
        'payment_method',
        'description',
        'realized_at',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'realized_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BudgetPlan::class, 'budget_plan_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(BudgetPosition::class, 'budget_position_id');
    }

    public function positionItem(): BelongsTo
    {
        return $this->belongsTo(BudgetPositionItem::class, 'budget_position_item_id');
    }
}