<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetReferenceItem extends Model
{
    protected $fillable = [
        'budget_reference_position_id',
        'item_code',
        'name',
        'note',
        'suggested_amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'suggested_amount' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(BudgetReferencePosition::class, 'budget_reference_position_id');
    }
}