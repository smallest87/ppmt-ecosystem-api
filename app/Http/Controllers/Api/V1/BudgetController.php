<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use App\Models\BudgetReferencePosition;
use App\Models\LedgerEntry;
use App\Services\BudgetPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetPlanService $budgetPlanService
    ) {}

    private function referencePool(): array
    {
        return BudgetReferencePosition::with('items')
            ->orderBy('sort_order')
            ->get()
            ->map(function (BudgetReferencePosition $ref) {
                return [
                    'code' => $ref->code,
                    'name' => $ref->name,
                    'purpose' => $ref->purpose,
                    'suggested_amount' => (int) ($ref->suggested_amount ?? 0),
                    'sub_items' => $ref->items->map(function ($sub) {
                        return [
                            'id' => $sub->item_code ?? (string) $sub->id,
                            'name' => $sub->name,
                            'note' => $sub->note,
                            'suggested_amount' => (int) ($sub->suggested_amount ?? 0),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function canManage(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isBendaharaPaguyuban') && $user->isBendaharaPaguyuban()) {
            return true;
        }

        if ((bool) ($user->can_manage_treasury ?? false)) {
            return true;
        }

        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(['bendahara']);
        }

        return false;
    }

    private function canEstablish(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isBendaharaPaguyuban') && $user->isBendaharaPaguyuban()) {
            return true;
        }

        if (method_exists($user, 'isKetuaPaguyuban') && $user->isKetuaPaguyuban()) {
            return true;
        }

        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(['bendahara', 'ketua_paguyuban'])
                || (bool) ($user->can_manage_treasury ?? false);
        }

        return (bool) ($user->can_manage_treasury ?? false);
    }

    private function calculateSystemOpeningBalance(string $month): int
    {
        try {
            $periodStart = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            $periodStart = CarbonImmutable::now()->startOfMonth();
        }

        $priorEntries = LedgerEntry::query()
            ->where('realized_at', '<', $periodStart)
            ->get(['type', 'amount']);

        $income = (int) $priorEntries->where('type', 'income')->sum('amount');
        $expense = (int) $priorEntries->where('type', 'expense')->sum('amount');

        return $income - $expense;
    }

    public function overview(Request $request): JsonResponse
    {
        $month = $request->query('month') ?: now()->format('Y-m');

        $plan = BudgetPlan::with(['positions.items', 'ledgerEntries'])
            ->where('period_month', $month)
            ->first();

        if (! $plan) {
            $plan = BudgetPlan::create([
                'period_month' => $month,
                'title' => 'Rancangan Pagu Anggaran Periode ' . $month,
                'status' => 'draft',
            ]);
            $plan->load(['positions.items', 'ledgerEntries']);
        }

        $budgetItemsFlat = [];
        foreach ($plan->positions as $pos) {
            if ($pos->items->isNotEmpty()) {
                foreach ($pos->items as $sub) {
                    $key = 'sub_' . $pos->id . '_' . $sub->id;
                    $budgetItemsFlat[] = [
                        'key' => $key,
                        'budget_position_id' => $pos->id,
                        'budget_position_item_id' => $sub->id,
                        'label' => $sub->name,
                        'parent_name' => $pos->name,
                        'pagu_amount' => (int) ($sub->amount ?? 0),
                        'realized_amount' => $sub->total_realized,
                        'remaining_pagu' => $sub->remaining_pagu,
                        'last_realized_at' => $sub->last_realized_at,
                    ];
                }
            } else {
                $key = 'pos_' . $pos->id;
                $budgetItemsFlat[] = [
                    'key' => $key,
                    'budget_position_id' => $pos->id,
                    'budget_position_item_id' => null,
                    'label' => $pos->name,
                    'parent_name' => null,
                    'pagu_amount' => (int) ($pos->pagu_amount ?? 0),
                    'realized_amount' => $pos->total_realized,
                    'remaining_pagu' => $pos->remaining_pagu,
                    'last_realized_at' => null,
                ];
            }
        }

        $positionsData = $plan->positions->map(function (BudgetPosition $pos) {
            $itemsData = $pos->items->map(function (BudgetPositionItem $sub) {
                return [
                    'id' => $sub->id,
                    'budget_position_id' => $sub->budget_position_id,
                    'item_code' => $sub->item_code,
                    'name' => $sub->name,
                    'note' => $sub->note,
                    'amount' => $sub->amount,
                    'suggested_amount' => $sub->suggested_amount,
                    'is_agreed' => (bool) $sub->is_agreed,
                    'realized_amount' => $sub->total_realized,
                    'remaining_pagu' => $sub->remaining_pagu,
                    'last_realized_at' => $sub->last_realized_at,
                    'ledger_entries_count' => $sub->ledgerEntries()->count(),
                ];
            });

            return [
                'id' => $pos->id,
                'budget_plan_id' => $pos->budget_plan_id,
                'reference_code' => $pos->reference_code,
                'name' => $pos->name,
                'purpose' => $pos->purpose,
                'origin' => $pos->origin,
                'initial_source' => $pos->initial_source,
                'pagu_amount' => $pos->pagu_amount,
                'suggested_amount' => $pos->suggested_amount,
                'is_agreed' => (bool) $pos->is_agreed,
                'effective_pagu' => $pos->effective_pagu,
                'realized_amount' => $pos->total_realized,
                'remaining_pagu' => $pos->remaining_pagu,
                'items' => $itemsData,
            ];
        });

        $systemOpening = $this->calculateSystemOpeningBalance($month);
        $openingMode = (string) ($plan->opening_balance_mode ?? 'auto');
        $manualOpening = $plan->opening_balance_manual !== null ? (int) $plan->opening_balance_manual : null;
        $effectiveOpening = ($openingMode === 'manual' && $manualOpening !== null)
            ? $manualOpening
            : $systemOpening;

        return response()->json([
            'data' => [
                'plan' => $plan,
                'reference_pool' => $this->referencePool(),
                'positions' => $positionsData,
                'budget_items_flat' => $budgetItemsFlat,
                'ledger_entries' => $plan->ledgerEntries,
                'opening_balance' => $effectiveOpening,
                'opening_balance_meta' => [
                    'mode' => $openingMode,
                    'system_calculated' => $systemOpening,
                    'manual_amount' => $manualOpening,
                    'note' => $plan->opening_balance_note,
                    'updated_at' => $plan->opening_balance_updated_at?->toIso8601String(),
                ],
                'summary' => [
                    'total_pagu' => $plan->total_pagu,
                    'total_realized' => $plan->total_realized,
                    'remaining_pagu' => $plan->remaining_pagu,
                ],
                'permissions' => [
                    'can_manage_budget' => $this->canManage($request),
                    'can_establish_budget' => $this->canEstablish($request),
                ],
            ],
        ]);
    }

    public function updateOpeningBalance(Request $request, BudgetPlan $plan): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mengubah saldo awal periode.'], 403);
        }

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:auto,manual'],
            'manual_amount' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['mode'] === 'manual') {
            if ($validated['manual_amount'] === null) {
                return response()->json(['message' => 'Nominal saldo awal manual wajib diisi.'], 422);
            }
            if (blank($validated['note'] ?? null)) {
                return response()->json(['message' => 'Alasan / dasar rujukan wajib diisi untuk saldo awal manual.'], 422);
            }
        }

        $plan->update([
            'opening_balance_mode' => $validated['mode'],
            'opening_balance_manual' => $validated['mode'] === 'manual' ? (int) $validated['manual_amount'] : null,
            'opening_balance_note' => $validated['mode'] === 'manual' ? trim((string) $validated['note']) : null,
            'opening_balance_updated_by' => $request->user()?->id,
            'opening_balance_updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Saldo awal periode berhasil diperbarui.',
            'data' => $plan->fresh(),
        ]);
    }

    public function storePosition(Request $request): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        $validated = $request->validate([
            'budget_plan_id' => ['required', 'integer', 'exists:budget_plans,id'],
            'reference_code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'origin' => ['nullable', 'string', 'in:reference_previous,resident_input,board_proposal,manual'],
            'initial_source' => ['nullable', 'string', 'max:150'],
            'pagu_amount' => ['nullable', 'integer', 'min:0'],
            'suggested_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
            'sub_items' => ['nullable', 'array'],
            'sub_items.*.item_code' => ['nullable', 'string', 'max:60'],
            'sub_items.*.name' => ['required_with:sub_items', 'string', 'max:150'],
            'sub_items.*.note' => ['nullable', 'string', 'max:255'],
            'sub_items.*.amount' => ['nullable', 'integer', 'min:0'],
            'sub_items.*.suggested_amount' => ['nullable', 'integer', 'min:0'],
            'sub_items.*.is_agreed' => ['nullable', 'boolean'],
        ]);

        $position = DB::transaction(function () use ($validated) {
            $pos = BudgetPosition::create([
                'budget_plan_id' => $validated['budget_plan_id'],
                'reference_code' => $validated['reference_code'] ?? null,
                'name' => $validated['name'],
                'purpose' => $validated['purpose'] ?? null,
                'origin' => $validated['origin'] ?? 'manual',
                'initial_source' => $validated['initial_source'] ?? null,
                'pagu_amount' => $validated['pagu_amount'] ?? null,
                'suggested_amount' => $validated['suggested_amount'] ?? null,
                'is_agreed' => (bool) ($validated['is_agreed'] ?? false),
            ]);

            foreach (($validated['sub_items'] ?? []) as $index => $sub) {
                $pos->items()->create([
                    'item_code' => $sub['item_code'] ?? null,
                    'name' => $sub['name'],
                    'note' => $sub['note'] ?? null,
                    'amount' => $sub['amount'] ?? null,
                    'suggested_amount' => $sub['suggested_amount'] ?? null,
                    'is_agreed' => (bool) ($sub['is_agreed'] ?? false),
                    'sort_order' => $index,
                ]);
            }

            return $pos->load('items');
        });

        return response()->json([
            'message' => 'Kategori anggaran berhasil ditambahkan.',
            'data' => $position,
        ], 201);
    }

    public function updatePosition(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        $position->loadMissing('plan');
        try {
            $this->budgetPlanService->ensureDraftEditable($position->plan);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Rencana sudah ditetapkan.',
                'errors' => $e->errors(),
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'pagu_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required_with:items', 'integer', 'exists:budget_position_items,id'],
            'items.*.amount' => ['nullable', 'integer', 'min:0'],
            'items.*.is_agreed' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $position) {
            $updateData = [];
            if (array_key_exists('name', $validated)) {
                $updateData['name'] = $validated['name'];
            }
            if (array_key_exists('purpose', $validated)) {
                $updateData['purpose'] = $validated['purpose'];
            }
            if (array_key_exists('pagu_amount', $validated)) {
                $updateData['pagu_amount'] = $validated['pagu_amount'];
            }
            if (array_key_exists('is_agreed', $validated)) {
                $updateData['is_agreed'] = (bool) $validated['is_agreed'];
            }

            if (! empty($updateData)) {
                $position->update($updateData);
            }

            foreach (($validated['items'] ?? []) as $itemData) {
                $itemUpdate = ['amount' => $itemData['amount'] ?? null];
                if (array_key_exists('is_agreed', $itemData)) {
                    $itemUpdate['is_agreed'] = (bool) $itemData['is_agreed'];
                }
                $position->items()
                    ->where('id', $itemData['id'])
                    ->update($itemUpdate);
            }
        });

        return response()->json([
            'message' => 'Nominal kategori anggaran diperbarui.',
            'data' => $position->fresh('items'),
        ]);
    }

    public function destroyPosition(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        try {
            $this->budgetPlanService->deletePositionSafely($position);

            return response()->json(['message' => 'Kategori anggaran dihapus.']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Kategori tidak dapat dihapus.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function storePositionItem(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        $validated = $request->validate([
            'item_code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'suggested_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
        ]);

        $nextOrder = ((int) $position->items()->max('sort_order')) + 1;

        $item = $position->items()->create([
            'item_code' => $validated['item_code'] ?? null,
            'name' => $validated['name'],
            'note' => $validated['note'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'suggested_amount' => $validated['suggested_amount'] ?? null,
            'is_agreed' => (bool) ($validated['is_agreed'] ?? false),
            'sort_order' => $nextOrder,
        ]);

        return response()->json([
            'message' => 'Rincian pos item berhasil ditambahkan.',
            'data' => $item->fresh(),
        ], 201);
    }

    public function updatePositionItem(Request $request, BudgetPositionItem $item): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        $item->loadMissing('position.plan');
        try {
            $this->budgetPlanService->ensureDraftEditable($item->position->plan);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Rencana sudah ditetapkan.',
                'errors' => $e->errors(),
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'suggested_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
        ]);

        $updateData = [];
        foreach (['name', 'note', 'amount', 'suggested_amount'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }
        if (array_key_exists('is_agreed', $validated)) {
            $updateData['is_agreed'] = (bool) $validated['is_agreed'];
        }

        $item->update($updateData);

        return response()->json([
            'message' => 'Rincian pos item diperbarui.',
            'data' => $item->fresh(),
        ]);
    }

    public function destroyPositionItem(Request $request, BudgetPositionItem $item): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        try {
            $this->budgetPlanService->deletePositionItemSafely($item);

            return response()->json(['message' => 'Rincian pos dihapus.']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Rincian tidak dapat dihapus.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function establish(Request $request, BudgetPlan $plan): JsonResponse
    {
        if (! $this->canEstablish($request)) {
            return response()->json(['message' => 'Hanya jabatan berwenang yang dapat menetapkan pagu.'], 403);
        }

        $refs = $request->validate([
            'agenda_id' => ['nullable', 'integer'],
            'meeting_minute_id' => ['nullable', 'integer'],
            'tatib_id' => ['nullable', 'integer'],
            'announcement_id' => ['nullable', 'integer'],
        ]);

        try {
            $updated = $this->budgetPlanService->establishFromMeeting($plan, [
                ...$refs,
                'established_by' => $request->user()?->id,
            ]);

            return response()->json([
                'message' => 'Pagu anggaran ditetapkan via musyawarah.',
                'data' => $updated,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Penetapan gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function reopen(Request $request, BudgetPlan $plan): JsonResponse
    {
        if (! $this->canEstablish($request)) {
            return response()->json(['message' => 'Hanya jabatan berwenang yang dapat membuka revisi.'], 403);
        }

        $updated = $this->budgetPlanService->reopenDraft($plan);

        return response()->json([
            'message' => 'Rencana anggaran dikembalikan ke status draf.',
            'data' => $updated,
        ]);
    }

    public function storeLedgerEntry(Request $request): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mencatat ke Buku Besar.'], 403);
        }

        $validated = $request->validate([
            'budget_plan_id' => ['nullable', 'integer', 'exists:budget_plans,id'],
            'budget_position_id' => ['nullable', 'integer', 'exists:budget_positions,id'],
            'budget_position_item_id' => ['nullable', 'integer', 'exists:budget_position_items,id'],
            'type' => ['required', 'string', 'in:expense,income'],
            'amount' => ['required', 'integer', 'min:100'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_code' => ['nullable', 'string', 'max:80'],
            'cash_category' => ['nullable', 'string', 'max:150'],
            'mandate_holder' => ['nullable', 'string', 'max:150'],
            'proof_status' => ['nullable', 'string', 'in:verified,pending_proof'],
            'description' => ['required', 'string', 'max:255'],
            'realized_at' => ['required', 'date'],
        ]);

        $positionId = $validated['budget_position_id'] ?? null;
        $planId = $validated['budget_plan_id'] ?? null;

        if (! empty($validated['budget_position_item_id'])) {
            $item = BudgetPositionItem::with('position')->find($validated['budget_position_item_id']);
            if ($item) {
                $positionId = $positionId ?: $item->budget_position_id;
                $planId = $planId ?: $item->position?->budget_plan_id;
            }
        } elseif (! empty($positionId) && ! $planId) {
            $pos = BudgetPosition::find($positionId);
            $planId = $pos?->budget_plan_id;
        }

        $payload = [
            'budget_plan_id' => $planId,
            'budget_position_id' => $positionId,
            'budget_position_item_id' => $validated['budget_position_item_id'] ?? null,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'] ?? 'Transfer / QRIS',
            'description' => $validated['description'],
            'realized_at' => $validated['realized_at'],
            'recorded_by' => $request->user()?->id,
        ];

        $entryModel = new LedgerEntry();
        foreach (['reference_code', 'cash_category', 'mandate_holder', 'proof_status'] as $col) {
            if (array_key_exists($col, $validated) && Schema::hasColumn($entryModel->getTable(), $col)) {
                $payload[$col] = $validated[$col];
            }
        }

        $entry = LedgerEntry::create($payload);

        return response()->json([
            'message' => 'Catatan realisasi/mutasi disimpan ke Buku Besar.',
            'data' => $entry,
        ], 201);
    }

    public function updateLedgerEntry(Request $request, LedgerEntry $entry): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mengubah Buku Besar.'], 403);
        }

        $validated = $request->validate([
            'budget_plan_id' => ['nullable', 'integer', 'exists:budget_plans,id'],
            'budget_position_id' => ['nullable', 'integer', 'exists:budget_positions,id'],
            'budget_position_item_id' => ['nullable', 'integer', 'exists:budget_position_items,id'],
            'type' => ['required', 'string', 'in:expense,income'],
            'amount' => ['required', 'integer', 'min:100'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_code' => ['nullable', 'string', 'max:80'],
            'cash_category' => ['nullable', 'string', 'max:150'],
            'mandate_holder' => ['nullable', 'string', 'max:150'],
            'proof_status' => ['nullable', 'string', 'in:verified,pending_proof'],
            'description' => ['required', 'string', 'max:255'],
            'realized_at' => ['required', 'date'],
        ]);

        $positionId = $validated['budget_position_id'] ?? null;
        $planId = $validated['budget_plan_id'] ?? $entry->budget_plan_id;

        if (! empty($validated['budget_position_item_id'])) {
            $item = BudgetPositionItem::with('position')->find($validated['budget_position_item_id']);
            if ($item) {
                $positionId = $positionId ?: $item->budget_position_id;
                $planId = $planId ?: $item->position?->budget_plan_id;
            }
        } elseif (! empty($positionId) && ! $planId) {
            $pos = BudgetPosition::find($positionId);
            $planId = $pos?->budget_plan_id;
        }

        $updatePayload = [
            'budget_plan_id' => $planId,
            'budget_position_id' => $positionId,
            'budget_position_item_id' => $validated['budget_position_item_id'] ?? null,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'realized_at' => $validated['realized_at'],
        ];

        foreach (['payment_method', 'reference_code', 'cash_category', 'mandate_holder', 'proof_status'] as $col) {
            if (array_key_exists($col, $validated) && Schema::hasColumn($entry->getTable(), $col)) {
                $updatePayload[$col] = $validated[$col];
            }
        }

        $entry->update($updatePayload);

        return response()->json([
            'message' => 'Perubahan transaksi Buku Besar berhasil disimpan.',
            'data' => $entry->fresh(),
        ]);
    }

    public function destroyLedgerEntry(Request $request, LedgerEntry $entry): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk menghapus mutasi Buku Besar.'], 403);
        }

        $entry->delete();

        return response()->json([
            'message' => 'Transaksi Buku Besar dihapus (soft-delete).',
        ]);
    }
}