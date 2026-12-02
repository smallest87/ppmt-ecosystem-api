<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use App\Models\LedgerEntry;
use App\Services\BudgetPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetPlanService $budgetPlanService
    ) {}

    private function referencePool(): array
    {
        return [
            [
                'code' => 'ref_operasional',
                'name' => 'Operasional Lingkungan',
                'purpose' => 'Rincian tagihan rutin fasilitas & penerangan bersama lingkungan.',
                'suggested_amount' => 1650000,
                'sub_items' => [
                    [
                        'id' => 'listrik_masjid',
                        'name' => 'Tagihan Listrik Masjid',
                        'note' => 'Beban listrik bulanan masjid/mushola lingkungan',
                        'suggested_amount' => 650000,
                    ],
                    [
                        'id' => 'pdam_masjid',
                        'name' => 'Tagihan PDAM Masjid',
                        'note' => 'Tagihan air bersih rutin untuk wudu & kebersihan masjid',
                        'suggested_amount' => 350000,
                    ],
                    [
                        'id' => 'listrik_pju',
                        'name' => 'Tagihan Listrik PJU',
                        'note' => 'Tagihan listrik penerangan jalan umum / lampu lingkungan',
                        'suggested_amount' => 650000,
                    ],
                ],
            ],
            [
                'code' => 'ref_pemeliharaan',
                'name' => 'Pemeliharaan Fasilitas, Keamanan & Kebersihan',
                'purpose' => 'Perawatan fasos, dukungan keamanan lingkungan, dan kebersihan bersama.',
                'suggested_amount' => 13500000,
                'sub_items' => [],
            ],
            [
                'code' => 'ref_cadangan',
                'name' => 'Cadangan Tak Terduga',
                'purpose' => 'Dana penyangga kebutuhan mendesak lingkungan sesuai ketentuan TATIB.',
                'suggested_amount' => 4500000,
                'sub_items' => [],
            ],
        ];
    }

    private function canManage(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(['bendahara', 'admin']) || (bool) ($user->can_manage_treasury ?? false);
        }

        return (bool) ($user->can_manage_treasury ?? true);
    }

    private function canEstablish(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(['bendahara', 'ketua_paguyuban', 'admin'])
                || (bool) ($user->can_manage_treasury ?? false);
        }

        return true;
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

        return response()->json([
            'data' => [
                'plan' => $plan,
                'reference_pool' => $this->referencePool(),
                'positions' => $plan->positions,
                'budget_items_flat' => $budgetItemsFlat,
                'ledger_entries' => $plan->ledgerEntries,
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
            'sub_items' => ['nullable', 'array'],
            'sub_items.*.item_code' => ['nullable', 'string', 'max:60'],
            'sub_items.*.name' => ['required_with:sub_items', 'string', 'max:150'],
            'sub_items.*.note' => ['nullable', 'string', 'max:255'],
            'sub_items.*.amount' => ['nullable', 'integer', 'min:0'],
            'sub_items.*.suggested_amount' => ['nullable', 'integer', 'min:0'],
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
            ]);

            foreach (($validated['sub_items'] ?? []) as $index => $sub) {
                $pos->items()->create([
                    'item_code' => $sub['item_code'] ?? null,
                    'name' => $sub['name'],
                    'note' => $sub['note'] ?? null,
                    'amount' => $sub['amount'] ?? null,
                    'suggested_amount' => $sub['suggested_amount'] ?? null,
                    'sort_order' => $index,
                ]);
            }

            return $pos->load('items');
        });

        return response()->json([
            'message' => 'Pos anggaran berhasil ditambahkan.',
            'data' => $position,
        ], 201);
    }

    public function updatePosition(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'pagu_amount' => ['nullable', 'integer', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required_with:items', 'integer', 'exists:budget_position_items,id'],
            'items.*.amount' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $position) {
            $position->update(array_filter([
                'name' => $validated['name'] ?? null,
                'purpose' => array_key_exists('purpose', $validated) ? $validated['purpose'] : null,
                'pagu_amount' => array_key_exists('pagu_amount', $validated) ? $validated['pagu_amount'] : null,
            ], fn ($v) => $v !== null));

            foreach (($validated['items'] ?? []) as $itemData) {
                $position->items()
                    ->where('id', $itemData['id'])
                    ->update(['amount' => $itemData['amount'] ?? null]);
            }
        });

        return response()->json([
            'message' => 'Nominal pos anggaran diperbarui.',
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

            return response()->json(['message' => 'Pos anggaran dihapus.']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Pos tidak dapat dihapus.',
                'errors' => $e->errors(),
            ], 422);
        }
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
            'description' => ['required', 'string', 'max:255'],
            'realized_at' => ['required', 'date'],
        ]);

        if ($validated['type'] === 'expense' && empty($validated['budget_position_id']) && empty($validated['budget_position_item_id'])) {
            return response()->json([
                'message' => 'Pengeluaran harus dikaitkan ke pos atau sub-pos anggaran.',
            ], 422);
        }

        $positionId = $validated['budget_position_id'] ?? null;
        if (! empty($validated['budget_position_item_id']) && ! $positionId) {
            $item = BudgetPositionItem::find($validated['budget_position_item_id']);
            $positionId = $item?->budget_position_id;
        }

        $entry = LedgerEntry::create([
            'budget_plan_id' => $validated['budget_plan_id'] ?? null,
            'budget_position_id' => $positionId,
            'budget_position_item_id' => $validated['budget_position_item_id'] ?? null,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'] ?? 'Transfer / QRIS',
            'description' => $validated['description'],
            'realized_at' => $validated['realized_at'],
            'recorded_by' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Catatan realisasi/mutasi disimpan ke Buku Besar.',
            'data' => $entry,
        ], 201);
    }
}