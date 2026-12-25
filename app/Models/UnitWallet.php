<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitWallet extends Model
{
    protected $fillable = [
        'unit_code',
        'block_code',
        'available_balance',
        'pending_balance',
        'locked_balance',
    ];

    protected function casts(): array
    {
        return [
            'available_balance' => 'integer',
            'pending_balance' => 'integer',
            'locked_balance' => 'integer',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(UnitWalletTransaction::class, 'unit_wallet_id');
    }
}