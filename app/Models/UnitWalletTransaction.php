<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitWalletTransaction extends Model
{
    protected $fillable = [
        'unit_wallet_id',
        'unit_code',
        'block_code',
        'period_month',
        'entry_type',
        'amount',
        'payer_name',
        'payer_role',
        'collection_channel',
        'collected_by_user_id',
        'collected_at',
        'confirmation_status',
        'confirmed_by_user_id',
        'confirmed_at',
        'settlement_status',
        'settlement_batch_id',
        'budget_position_id',
        'budget_position_item_id',
        'ledger_entry_id',
        'parent_transaction_id',
        'reference_code',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'collected_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(UnitWallet::class, 'unit_wallet_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(UnitWalletSettlementBatch::class, 'settlement_batch_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by_user_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LedgerEntry::class, 'ledger_entry_id');
    }
}