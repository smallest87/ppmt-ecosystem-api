<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UnitWallet;
use App\Models\UnitWalletSettlementBatch;
use App\Models\UnitWalletTransaction;
use App\Services\UnitWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UnitWalletController extends Controller
{
    public function __construct(private readonly UnitWalletService $walletService)
    {
    }

    /**
     * Warga / Pengurus: lihat ringkasan wallet & riwayat mutasi 1 kavling.
     */
    public function showWallet(Request $request, string $unitCode): JsonResponse
    {
        $code = strtoupper(trim($unitCode));
        $wallet = UnitWallet::where('unit_code', $code)->first();

        $transactions = UnitWalletTransaction::query()
            ->where('unit_code', $code)
            ->when($request->filled('period_month'), fn ($q) => $q->where('period_month', $request->string('period_month')))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => [
                'wallet' => $wallet ?? [
                    'unit_code' => $code,
                    'block_code' => strtoupper(substr($code, 0, 1)),
                    'available_balance' => 0,
                    'pending_balance' => 0,
                    'locked_balance' => 0,
                ],
                'transactions' => $transactions,
            ],
        ]);
    }

    /**
     * Pemungut (Korblok / Bendahara): catat setoran / top-up kavling.
     */
    public function storeTopup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unit_code' => ['required', 'string', 'max:24'],
            'block_code' => ['required', 'string', Rule::in(['A', 'B', 'C', 'D'])],
            'period_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => ['required', 'integer', 'min:1'],
            'payer_name' => ['required', 'string', 'max:150'],
            'payer_role' => ['nullable', 'string', Rule::in(['penghuni', 'keluarga', 'penyewa', 'titipan', 'pengurus'])],
            'collection_channel' => ['required', 'string', Rule::in(['door_to_door', 'block_coordinator', 'treasurer_direct', 'transfer'])],
            'collected_at' => ['nullable', 'date'],
            'budget_position_id' => ['nullable', 'integer', 'exists:budget_positions,id'],
            'budget_position_item_id' => ['nullable', 'integer', 'exists:budget_position_items,id'],
            'reference_code' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tx = $this->walletService->recordTopup($validated, (int) $request->user()->id);

        return response()->json([
            'message' => 'Setoran kavling berhasil dicatat dan menunggu konfirmasi warga.',
            'data' => $tx->load('wallet'),
        ], 201);
    }

    /**
     * Warga: konfirmasi setoran (pending_balance -> available_balance).
     */
    public function confirmTransaction(Request $request, int $transactionId): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $tx = $this->walletService->confirmTransaction(
            $transactionId,
            (int) $request->user()->id,
            false,
            $validated['notes'] ?? null
        );

        return response()->json([
            'message' => 'Setoran telah dikonfirmasi dan masuk ke saldo tersedia.',
            'data' => $tx->load('wallet'),
        ]);
    }

    /**
     * Pengurus: konfirmasi bantuan (assisted) untuk warga yang tidak aktif di web.
     */
    public function assistedConfirm(Request $request, int $transactionId): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:300'],
        ]);

        $tx = $this->walletService->confirmTransaction(
            $transactionId,
            (int) $request->user()->id,
            true,
            'Bantuan pengurus: ' . $validated['notes']
        );

        return response()->json([
            'message' => 'Konfirmasi bantuan pengurus tercatat.',
            'data' => $tx->load('wallet'),
        ]);
    }

    /**
     * Warga / Pengurus: tandai sengketa / ketidaksesuaian.
     */
    public function disputeTransaction(Request $request, int $transactionId): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $tx = $this->walletService->disputeTransaction(
            $transactionId,
            (int) $request->user()->id,
            $validated['reason']
        );

        return response()->json([
            'message' => 'Transaksi ditandai sengketa untuk ditinjau Bendahara.',
            'data' => $tx->load('wallet'),
        ]);
    }

    /**
     * Warga: alokasikan saldo wallet ke iuran periode tertentu.
     */
    public function allocateDues(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unit_code' => ['required', 'string', 'max:24'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => ['required', 'integer', 'min:1'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'payer_role' => ['nullable', 'string', Rule::in(['penghuni', 'keluarga', 'penyewa', 'titipan', 'pengurus'])],
            'budget_position_id' => ['nullable', 'integer', 'exists:budget_positions,id'],
            'budget_position_item_id' => ['nullable', 'integer', 'exists:budget_position_items,id'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $tx = $this->walletService->allocateDuesFromWallet($validated, (int) $request->user()->id);

        return response()->json([
            'message' => 'Saldo wallet berhasil dialokasikan untuk iuran periode ' . $validated['period_month'] . '.',
            'data' => $tx->load('wallet'),
        ], 201);
    }

    /**
     * Warga: ajukan penarikan kelebihan saldo (available_balance -> locked_balance).
     */
    public function requestWithdrawal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unit_code' => ['required', 'string', 'max:24'],
            'period_month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => ['required', 'integer', 'min:1'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'payer_role' => ['nullable', 'string', Rule::in(['penghuni', 'keluarga', 'penyewa', 'titipan', 'pengurus'])],
            'collection_channel' => ['nullable', 'string', Rule::in(['treasurer_direct', 'transfer'])],
            'reference_code' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $tx = $this->walletService->requestWithdrawal($validated, (int) $request->user()->id);

        return response()->json([
            'message' => 'Pengajuan penarikan kelebihan saldo tercatat dan menunggu pencairan Bendahara.',
            'data' => $tx->load('wallet'),
        ], 201);
    }

    /**
     * Korblok / Bendahara: daftar transaksi yang siap disetor per blok.
     */
    public function pendingCollections(Request $request): JsonResponse
    {
        $query = UnitWalletTransaction::query()
            ->where('entry_type', 'topup_collection')
            ->where('settlement_status', 'held_by_block')
            ->whereNull('settlement_batch_id')
            ->when($request->filled('block_code'), fn ($q) => $q->where('block_code', strtoupper($request->string('block_code'))))
            ->when($request->filled('period_month'), fn ($q) => $q->where('period_month', $request->string('period_month')))
            ->orderBy('unit_code')
            ->orderBy('id');

        $items = $query->get();

        return response()->json([
            'data' => [
                'count' => $items->count(),
                'total_amount' => (int) $items->sum('amount'),
                'items' => $items,
            ],
        ]);
    }

    /**
     * Korblok: buat & ajukan batch setoran blok ke Bendahara.
     */
    public function submitSettlementBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'block_code' => ['required', 'string', Rule::in(['A', 'B', 'C', 'D'])],
            'transaction_ids' => ['required', 'array', 'min:1'],
            'transaction_ids.*' => ['integer', 'exists:unit_wallet_transactions,id'],
            'submitted_amount' => ['required', 'integer', 'min:0'],
            'proof_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = DB::transaction(function () use ($validated, $request) {
            $txs = UnitWalletTransaction::whereIn('id', $validated['transaction_ids'])
                ->where('block_code', $validated['block_code'])
                ->where('entry_type', 'topup_collection')
                ->whereNull('settlement_batch_id')
                ->lockForUpdate()
                ->get();

            $expected = (int) $txs->sum('amount');

            $batch = UnitWalletSettlementBatch::create([
                'period_month' => $validated['period_month'],
                'block_code' => $validated['block_code'],
                'submitted_by_user_id' => (int) $request->user()->id,
                'submitted_at' => now(),
                'expected_amount' => $expected,
                'submitted_amount' => (int) $validated['submitted_amount'],
                'proof_reference' => $validated['proof_reference'] ?? null,
                'status' => 'submitted',
                'notes' => $validated['notes'] ?? null,
            ]);

            UnitWalletTransaction::whereIn('id', $txs->pluck('id'))->update([
                'settlement_batch_id' => $batch->id,
                'settlement_status' => 'submitted',
            ]);

            return $batch->fresh(['transactions']);
        });

        return response()->json([
            'message' => 'Batch setoran Blok ' . $validated['block_code'] . ' berhasil diajukan.',
            'data' => $batch,
        ], 201);
    }

    /**
     * Bendahara: daftar batch setoran blok.
     */
    public function settlementBatches(Request $request): JsonResponse
    {
        $batches = UnitWalletSettlementBatch::query()
            ->withCount('transactions')
            ->when($request->filled('block_code'), fn ($q) => $q->where('block_code', strtoupper($request->string('block_code'))))
            ->when($request->filled('period_month'), fn ($q) => $q->where('period_month', $request->string('period_month')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $batches]);
    }

    /**
     * Bendahara: verifikasi batch setoran -> posting idempoten per kavling ke ledger_entries.
     */
    public function verifySettlementBatch(Request $request, int $batchId): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = $this->walletService->verifySettlementBatch(
            $batchId,
            (int) $request->user()->id,
            $validated['notes'] ?? null
        );

        return response()->json([
            'message' => 'Batch setoran terverifikasi dan telah diposting per kavling ke Buku Besar.',
            'data' => $batch,
        ]);
    }

    /**
     * Bendahara: cairkan pengajuan penarikan kelebihan saldo.
     */
    public function settleWithdrawal(Request $request, int $transactionId): JsonResponse
    {
        $validated = $request->validate([
            'reference_code' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tx = $this->walletService->settleWithdrawal(
            $transactionId,
            (int) $request->user()->id,
            $validated['reference_code'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json([
            'message' => 'Penarikan kelebihan saldo telah dicairkan dan dicatat di Buku Besar.',
            'data' => $tx->load('wallet'),
        ]);
    }
}