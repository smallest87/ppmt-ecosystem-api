<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetReferencePosition extends Model
{
    protected $fillable = [
        'code',
        'type',
        'name',
        'purpose',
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

    public function items(): HasMany
    {
        return $this->hasMany(BudgetReferenceItem::class)->orderBy('sort_order');
    }
}