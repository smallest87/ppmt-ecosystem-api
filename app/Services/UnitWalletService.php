<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\UnitWallet;
use App\Models\UnitWalletSettlementBatch;
use App\Models\UnitWalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitWalletService
{
    /**
     * Ambil atau buat wallet untuk 1 kavling.
     */
    public function getOrCreateWallet(string $unitCode, string $blockCode): UnitWallet
    {
        return UnitWallet::firstOrCreate(
            ['unit_code' => strtoupper(trim($unitCode))],
            [
                'block_code' => strtoupper(trim($blockCode)),
                'available_balance' => 0,
                'pending_balance' => 0,
                'locked_balance' => 0,
            ]
        );
    }

    /**
     * 1. Catat setoran / top-up dari Korblok, door-to-door, transfer, atau langsung ke Bendahara.
     * - Jika langsung ke Bendahara (treasurer_direct), settlement_status langsung 'settled' & bisa langsung masuk Buku Besar.
     * - Jika lewat Korblok, settlement_status = 'held_by_block' dan belum menyentuh Buku Besar sampai batch diverifikasi.
     */
    public function recordTopup(array $payload, int $collectorUserId): UnitWalletTransaction
    {
        return DB::transaction(function () use ($payload, $collectorUserId) {
            $unitCode = strtoupper(trim($payload['unit_code']));
            $blockCode = strtoupper(trim($payload['block_code']));
            $amount = (int) $payload['amount'];

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal setoran harus lebih dari Rp 0.']);
            }

            $wallet = $this->getOrCreateWallet($unitCode, $blockCode);
            $wallet = UnitWallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $channel = $payload['collection_channel'] ?? 'block_coordinator';
            $isDirectTreasurer = $channel === 'treasurer_direct';

            $tx = UnitWalletTransaction::create([
                'unit_wallet_id' => $wallet->id,
                'unit_code' => $unitCode,
                'block_code' => $blockCode,
                'period_month' => $payload['period_month'] ?? now()->format('Y-m'),
                'entry_type' => 'topup_collection',
                'amount' => $amount,
                'payer_name' => trim($payload['payer_name']),
                'payer_role' => $payload['payer_role'] ?? 'penghuni',
                'collection_channel' => $channel,
                'collected_by_user_id' => $collectorUserId,
                'collected_at' => $payload['collected_at'] ?? now(),
                'confirmation_status' => 'pending_resident',
                'settlement_status' => $isDirectTreasurer ? 'settled' : 'held_by_block',
                'budget_position_id' => $payload['budget_position_id'] ?? null,
                'budget_position_item_id' => $payload['budget_position_item_id'] ?? null,
                'reference_code' => $payload['reference_code'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            // Masuk pending_balance sampai dikonfirmasi warga
            $wallet->increment('pending_balance', $amount);

            return $tx->fresh();
        });
    }

    /**
     * 2. Warga mengonfirmasi setoran -> dana pindah dari pending_balance ke available_balance.
     */
    public function confirmTransaction(
        int $transactionId,
        int $actorUserId,
        bool $isAssisted = false,
        ?string $notes = null
    ): UnitWalletTransaction {
        return DB::transaction(function () use ($transactionId, $actorUserId, $isAssisted, $notes) {
            $tx = UnitWalletTransaction::whereKey($transactionId)->lockForUpdate()->firstOrFail();

            if ($tx->confirmation_status !== 'pending_resident') {
                throw ValidationException::withMessages([
                    'confirmation_status' => 'Transaksi ini tidak dalam status menunggu konfirmasi warga.',
                ]);
            }

            $wallet = UnitWallet::whereKey($tx->unit_wallet_id)->lockForUpdate()->firstOrFail();

            if ($tx->entry_type === 'topup_collection') {
                if ($wallet->pending_balance < $tx->amount) {
                    throw ValidationException::withMessages([
                        'balance' => 'Saldo pending kavling tidak mencukupi untuk konfirmasi ini.',
                    ]);
                }
                $wallet->decrement('pending_balance', $tx->amount);
                $wallet->increment('available_balance', $tx->amount);
            }

            $tx->update([
                'confirmation_status' => $isAssisted ? 'assisted_confirmed' : 'confirmed',
                'confirmed_by_user_id' => $actorUserId,
                'confirmed_at' => now(),
                'notes' => $notes ? trim(($tx->notes ? $tx->notes . ' | ' : '') . $notes) : $tx->notes,
            ]);

            return $tx->fresh();
        });
    }

    /**
     * 3. Warga menolak / melaporkan ketidaksesuaian -> status 'disputed', saldo tetap terkunci sampai dikoreksi.
     */
    public function disputeTransaction(int $transactionId, int $actorUserId, string $reason): UnitWalletTransaction
    {
        return DB::transaction(function () use ($transactionId, $actorUserId, $reason) {
            $tx = UnitWalletTransaction::whereKey($transactionId)->lockForUpdate()->firstOrFail();

            if ($tx->confirmation_status === 'disputed') {
                return $tx;
            }

            $tx->update([
                'confirmation_status' => 'disputed',
                'confirmed_by_user_id' => $actorUserId,
                'confirmed_at' => now(),
                'notes' => trim(($tx->notes ? $tx->notes . ' | ' : '') . 'SENGKETA: ' . $reason),
            ]);

            return $tx->fresh();
        });
    }

    /**
     * 4. Warga mengalokasikan saldo available_balance untuk membayar iuran bulan tertentu.
     */
    public function allocateDuesFromWallet(array $payload, int $actorUserId): UnitWalletTransaction
    {
        return DB::transaction(function () use ($payload, $actorUserId) {
            $unitCode = strtoupper(trim($payload['unit_code']));
            $amount = (int) $payload['amount'];

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal alokasi iuran harus lebih dari Rp 0.']);
            }

            $wallet = UnitWallet::where('unit_code', $unitCode)->lockForUpdate()->firstOrFail();

            if ($wallet->available_balance < $amount) {
                throw ValidationException::withMessages([
                    'available_balance' => 'Saldo dompet kavling tidak mencukupi untuk alokasi ini.',
                ]);
            }

            $wallet->decrement('available_balance', $amount);

            return UnitWalletTransaction::create([
                'unit_wallet_id' => $wallet->id,
                'unit_code' => $wallet->unit_code,
                'block_code' => $wallet->block_code,
                'period_month' => $payload['period_month'],
                'entry_type' => 'dues_allocation',
                'amount' => $amount,
                'payer_name' => $payload['payer_name'] ?? 'Alokasi Dompet Kavling',
                'payer_role' => $payload['payer_role'] ?? 'penghuni',
                'collection_channel' => 'wallet_internal',
                'collected_by_user_id' => $actorUserId,
                'collected_at' => now(),
                'confirmation_status' => 'confirmed',
                'confirmed_by_user_id' => $actorUserId,
                'confirmed_at' => now(),
                'settlement_status' => 'settled',
                'budget_position_id' => $payload['budget_position_id'] ?? null,
                'budget_position_item_id' => $payload['budget_position_item_id'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);
        });
    }

    /**
     * 5. Warga mengajukan penarikan kelebihan saldo -> pindah dari available_balance ke locked_balance.
     */
    public function requestWithdrawal(array $payload, int $actorUserId): UnitWalletTransaction
    {
        return DB::transaction(function () use ($payload, $actorUserId) {
            $unitCode = strtoupper(trim($payload['unit_code']));
            $amount = (int) $payload['amount'];

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal penarikan harus lebih dari Rp 0.']);
            }

            $wallet = UnitWallet::where('unit_code', $unitCode)->lockForUpdate()->firstOrFail();

            if ($wallet->available_balance < $amount) {
                throw ValidationException::withMessages([
                    'available_balance' => 'Saldo tersedia tidak mencukupi untuk penarikan ini.',
                ]);
            }

            $wallet->decrement('available_balance', $amount);
            $wallet->increment('locked_balance', $amount);

            return UnitWalletTransaction::create([
                'unit_wallet_id' => $wallet->id,
                'unit_code' => $wallet->unit_code,
                'block_code' => $wallet->block_code,
                'period_month' => $payload['period_month'] ?? now()->format('Y-m'),
                'entry_type' => 'withdrawal_request',
                'amount' => $amount,
                'payer_name' => $payload['payer_name'] ?? null,
                'payer_role' => $payload['payer_role'] ?? 'penghuni',
                'collection_channel' => $payload['collection_channel'] ?? 'treasurer_direct',
                'collected_by_user_id' => $actorUserId,
                'collected_at' => now(),
                'confirmation_status' => 'confirmed',
                'confirmed_by_user_id' => $actorUserId,
                'confirmed_at' => now(),
                'settlement_status' => 'submitted',
                'reference_code' => $payload['reference_code'] ?? null,
                'notes' => $payload['notes'] ?? 'Pengajuan penarikan kelebihan saldo kavling',
            ]);
        });
    }

    /**
     * 6. Bendahara mencairkan penarikan kelebihan saldo -> kurangi locked_balance & catat keluar di Buku Besar.
     */
    public function settleWithdrawal(
        int $requestTransactionId,
        int $treasurerUserId,
        ?string $referenceCode = null,
        ?string $notes = null
    ): UnitWalletTransaction {
        return DB::transaction(function () use ($requestTransactionId, $treasurerUserId, $referenceCode, $notes) {
            $reqTx = UnitWalletTransaction::whereKey($requestTransactionId)->lockForUpdate()->firstOrFail();

            if ($reqTx->entry_type !== 'withdrawal_request' || $reqTx->settlement_status === 'settled') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan penarikan tidak valid atau sudah dicairkan.',
                ]);
            }

            $wallet = UnitWallet::whereKey($reqTx->unit_wallet_id)->lockForUpdate()->firstOrFail();
            if ($wallet->locked_balance < $reqTx->amount) {
                throw ValidationException::withMessages([
                    'locked_balance' => 'Saldo terkunci tidak mencukupi untuk pencairan ini.',
                ]);
            }

            $wallet->decrement('locked_balance', $reqTx->amount);

            $ledgerEntry = LedgerEntry::create([
                'budget_plan_id' => null,
                'budget_position_id' => null,
                'budget_position_item_id' => null,
                'type' => 'expense',
                'amount' => $reqTx->amount,
                'reference_code' => $referenceCode,
                'cash_category' => 'wallet_refund',
                'mandate_holder' => 'Bendahara',
                'proof_status' => 'verified',
                'payment_method' => $reqTx->collection_channel === 'transfer' ? 'transfer' : 'cash',
                'description' => "Retur Kelebihan Iuran Kavling {$reqTx->unit_code}" . ($reqTx->payer_name ? " ({$reqTx->payer_name})" : ''),
                'realized_at' => now(),
                'recorded_by' => $treasurerUserId,
            ]);

            $reqTx->update([
                'settlement_status' => 'settled',
                'ledger_entry_id' => $ledgerEntry->id,
                'reference_code' => $referenceCode ?? $reqTx->reference_code,
                'notes' => $notes ? trim(($reqTx->notes ? $reqTx->notes . ' | ' : '') . $notes) : $reqTx->notes,
            ]);

            return UnitWalletTransaction::create([
                'unit_wallet_id' => $wallet->id,
                'unit_code' => $wallet->unit_code,
                'block_code' => $wallet->block_code,
                'period_month' => $reqTx->period_month,
                'entry_type' => 'withdrawal_settled',
                'amount' => $reqTx->amount,
                'payer_name' => $reqTx->payer_name,
                'payer_role' => $reqTx->payer_role,
                'collection_channel' => $reqTx->collection_channel,
                'collected_by_user_id' => $treasurerUserId,
                'collected_at' => now(),
                'confirmation_status' => 'confirmed',
                'confirmed_by_user_id' => $treasurerUserId,
                'confirmed_at' => now(),
                'settlement_status' => 'settled',
                'ledger_entry_id' => $ledgerEntry->id,
                'parent_transaction_id' => $reqTx->id,
                'reference_code' => $referenceCode,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * 7. Bendahara memverifikasi batch setoran Blok (A/B/C/D) -> posting idempoten PER KAVLING ke ledger_entries.
     */
    public function verifySettlementBatch(int $batchId, int $treasurerUserId, ?string $notes = null): UnitWalletSettlementBatch
    {
        return DB::transaction(function () use ($batchId, $treasurerUserId, $notes) {
            $batch = UnitWalletSettlementBatch::whereKey($batchId)->lockForUpdate()->firstOrFail();

            if ($batch->status === 'verified') {
                return $batch;
            }

            $transactions = UnitWalletTransaction::where('settlement_batch_id', $batch->id)
                ->whereNull('ledger_entry_id')
                ->where('entry_type', 'topup_collection')
                ->lockForUpdate()
                ->get();

            foreach ($transactions as $tx) {
                $ledgerEntry = LedgerEntry::create([
                    'budget_plan_id' => null,
                    'budget_position_id' => $tx->budget_position_id,
                    'budget_position_item_id' => $tx->budget_position_item_id,
                    'type' => 'income',
                    'amount' => $tx->amount,
                    'reference_code' => $batch->proof_reference ?? $tx->reference_code,
                    'cash_category' => 'dues_wallet',
                    'mandate_holder' => 'Bendahara',
                    'proof_status' => 'verified',
                    'payment_method' => $tx->collection_channel === 'transfer' ? 'transfer' : 'cash',
                    'description' => "Iuran/Top-up Kavling {$tx->unit_code} — {$tx->payer_name} ({$tx->payer_role})",
                    'realized_at' => $tx->collected_at ?? now(),
                    'recorded_by' => $treasurerUserId,
                ]);

                $tx->update([
                    'settlement_status' => 'settled',
                    'ledger_entry_id' => $ledgerEntry->id,
                ]);
            }

            $batch->update([
                'status' => 'verified',
                'verified_by_user_id' => $treasurerUserId,
                'verified_at' => now(),
                'notes' => $notes ? trim(($batch->notes ? $batch->notes . ' | ' : '') . $notes) : $batch->notes,
            ]);

            return $batch->fresh(['transactions']);
        });
    }
}