<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InKindContribution extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'in_kind_contributions';

    protected $fillable = [
        'budget_plan_id',
        'budget_position_id',
        'budget_position_item_id',
        'donor_name',
        'donor_unit_code',
        'contribution_type',
        'reference_code',
        'estimated_amount',
        'paid_at',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_amount' => 'integer',
            'paid_at' => 'date:Y-m-d',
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

    public function item(): BelongsTo
    {
        return $this->belongsTo(BudgetPositionItem::class, 'budget_position_item_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}