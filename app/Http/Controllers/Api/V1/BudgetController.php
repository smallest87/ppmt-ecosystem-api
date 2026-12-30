<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use App\Models\BudgetReferencePosition;
use App\Models\InKindContribution;
use App\Models\LedgerEntry;
use App\Services\ActivityLogger;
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

    private function roleSnapshot(Request $request): ?string
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        if (method_exists($user, 'governanceRoles')) {
            $codes = $user->governanceRoles()
                ->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', true);
                })
                ->pluck('role_code')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($codes)) {
                $labels = array_map(function (string $code): string {
                    if (class_exists(\App\Models\UserGovernanceRole::class) && method_exists(\App\Models\UserGovernanceRole::class, 'labelFor')) {
                        return (string) (\App\Models\UserGovernanceRole::labelFor($code) ?: $code);
                    }

                    return $code;
                }, $codes);

                return mb_substr(implode(', ', array_unique($labels)), 0, 100);
            }
        }

        if (method_exists($user, 'isBendaharaPaguyuban') && $user->isBendaharaPaguyuban()) {
            return 'Bendahara';
        }

        if (method_exists($user, 'isKetuaPaguyuban') && $user->isKetuaPaguyuban()) {
            return 'Ketua RT';
        }

        foreach (['role_label', 'jabatan', 'role'] as $attr) {
            $value = $user->{$attr} ?? null;
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 100);
            }
        }

        return 'Warga';
    }

    private function hasPositionColumn(string $column): bool
    {
        return Schema::hasColumn('budget_positions', $column);
    }

    private function hasItemColumn(string $column): bool
    {
        return Schema::hasColumn('budget_position_items', $column);
    }

    private function hasReferencePositionColumn(string $column): bool
    {
        return Schema::hasColumn('budget_reference_positions', $column);
    }

    private function referencePool(): array
    {
        $hasRefType = $this->hasReferencePositionColumn('type');

        return BudgetReferencePosition::with('items')
            ->orderBy('sort_order')
            ->get()
            ->map(function (BudgetReferencePosition $ref) use ($hasRefType) {
                return [
                    'code' => $ref->code,
                    'type' => $hasRefType ? ($ref->type ?: 'expense') : 'expense',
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

        if (method_exists($user, 'canManageTreasury')) {
            return $user->canManageTreasury();
        }

        if (method_exists($user, 'isBendaharaPaguyuban')) {
            return $user->isBendaharaPaguyuban();
        }

        return (bool) ($user->can_manage_treasury ?? false);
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

        if (method_exists($user, 'canViewTreasury')) {
            return $user->canViewTreasury();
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

        $loadRelations = [
            'positions' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'positions.items' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')->withCount('ledgerEntries'),
            'ledgerEntries' => fn ($q) => $q->orderByDesc('realized_at')->orderByDesc('id'),
        ];

        $plan = BudgetPlan::with($loadRelations)
            ->where('period_month', $month)
            ->first();

        if (! $plan) {
            $plan = BudgetPlan::create([
                'period_month' => $month,
                'title' => 'Rancangan Pagu Anggaran Periode ' . $month,
                'status' => 'draft',
            ]);
            $plan->load($loadRelations);
        }

        $hasPosType = $this->hasPositionColumn('type');
        $hasPosLocked = $this->hasPositionColumn('is_locked');
        $hasPosNonTarget = $this->hasPositionColumn('is_non_target');
        $hasItemLocked = $this->hasItemColumn('is_locked');
        $hasItemNonTarget = $this->hasItemColumn('is_non_target');

        $budgetItemsFlat = [];
        foreach ($plan->positions as $pos) {
            $posType = $hasPosType ? ($pos->type ?: 'expense') : 'expense';
            $posLocked = $hasPosLocked ? (bool) $pos->is_locked : false;
            $posNonTarget = $hasPosNonTarget ? (bool) $pos->is_non_target : false;

            if ($pos->items->isNotEmpty()) {
                foreach ($pos->items as $sub) {
                    $key = 'sub_' . $pos->id . '_' . $sub->id;
                    $budgetItemsFlat[] = [
                        'key' => $key,
                        'budget_position_id' => $pos->id,
                        'budget_position_item_id' => $sub->id,
                        'type' => $posType,
                        'is_locked' => $posLocked || ($hasItemLocked ? (bool) $sub->is_locked : false),
                        'is_non_target' => $posNonTarget || ($hasItemNonTarget ? (bool) $sub->is_non_target : false),
                        'label' => $sub->name,
                        'parent_name' => $pos->name,
                        'pagu_amount' => (int) ($sub->amount ?? 0),
                        'realized_amount' => (int) ($sub->total_realized ?? 0),
                        'income_realized_amount' => (int) ($sub->total_income_realized ?? 0),
                        'remaining_pagu' => (int) ($sub->remaining_pagu ?? 0),
                        'last_realized_at' => $sub->last_realized_at,
                    ];
                }
            } else {
                $key = 'pos_' . $pos->id;
                $budgetItemsFlat[] = [
                    'key' => $key,
                    'budget_position_id' => $pos->id,
                    'budget_position_item_id' => null,
                    'type' => $posType,
                    'is_locked' => $posLocked,
                    'is_non_target' => $posNonTarget,
                    'label' => $pos->name,
                    'parent_name' => null,
                    'pagu_amount' => (int) ($pos->pagu_amount ?? 0),
                    'realized_amount' => (int) ($pos->total_realized ?? 0),
                    'income_realized_amount' => (int) ($pos->total_income_realized ?? 0),
                    'remaining_pagu' => (int) ($pos->remaining_pagu ?? 0),
                    'last_realized_at' => null,
                ];
            }
        }

        $positionsData = $plan->positions->map(function (BudgetPosition $pos) use (
            $hasPosType,
            $hasPosLocked,
            $hasPosNonTarget,
            $hasItemLocked,
            $hasItemNonTarget
        ) {
            $itemsData = $pos->items->map(function (BudgetPositionItem $sub) use ($hasItemLocked, $hasItemNonTarget) {
                return [
                    'id' => $sub->id,
                    'budget_position_id' => $sub->budget_position_id,
                    'item_code' => $sub->item_code,
                    'name' => $sub->name,
                    'note' => $sub->note,
                    'amount' => (int) ($sub->amount ?? 0),
                    'suggested_amount' => (int) ($sub->suggested_amount ?? 0),
                    'is_agreed' => (bool) $sub->is_agreed,
                    'is_locked' => $hasItemLocked ? (bool) $sub->is_locked : false,
                    'is_non_target' => $hasItemNonTarget ? (bool) $sub->is_non_target : false,
                    'realized_amount' => (int) ($sub->total_realized ?? 0),
                    'income_realized_amount' => (int) ($sub->total_income_realized ?? 0),
                    'remaining_pagu' => (int) ($sub->remaining_pagu ?? 0),
                    'last_realized_at' => $sub->last_realized_at,
                    'ledger_entries_count' => (int) ($sub->ledger_entries_count ?? 0),
                ];
            });

            return [
                'id' => $pos->id,
                'budget_plan_id' => $pos->budget_plan_id,
                'reference_code' => $pos->reference_code,
                'type' => $hasPosType ? ($pos->type ?: 'expense') : 'expense',
                'name' => $pos->name,
                'purpose' => $pos->purpose,
                'origin' => $pos->origin,
                'initial_source' => $pos->initial_source,
                'pagu_amount' => (int) ($pos->pagu_amount ?? 0),
                'suggested_amount' => (int) ($pos->suggested_amount ?? 0),
                'is_agreed' => (bool) $pos->is_agreed,
                'is_locked' => $hasPosLocked ? (bool) $pos->is_locked : false,
                'is_non_target' => $hasPosNonTarget ? (bool) $pos->is_non_target : false,
                'effective_pagu' => (int) ($pos->effective_pagu ?? 0),
                'realized_amount' => (int) ($pos->total_realized ?? 0),
                'income_realized_amount' => (int) ($pos->total_income_realized ?? 0),
                'remaining_pagu' => (int) ($pos->remaining_pagu ?? 0),
                'items' => $itemsData,
            ];
        });

        $systemOpening = $this->calculateSystemOpeningBalance($month);
        $openingMode = (string) ($plan->opening_balance_mode ?? 'auto');
        $manualOpening = $plan->opening_balance_manual !== null ? (int) $plan->opening_balance_manual : null;
        $effectiveOpening = ($openingMode === 'manual' && $manualOpening !== null)
            ? $manualOpening
            : $systemOpening;

        $incomePositions = $positionsData->where('type', 'income')->values();
        $expensePositions = $positionsData->where('type', '!=', 'income')->values();

        $incomePagu = (int) $incomePositions
            ->filter(fn ($p) => ! ($p['is_non_target'] ?? false))
            ->sum('effective_pagu');
        $incomeRealized = (int) $incomePositions->sum('income_realized_amount');

        $inKindEntries = InKindContribution::query()
            ->with(['position:id,name,type', 'item:id,name'])
            ->where('budget_plan_id', $plan->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $inKindByItem = $inKindEntries
            ->groupBy('budget_position_item_id')
            ->map(fn ($rows) => (int) $rows->sum('estimated_amount'));

        $inKindByPosition = $inKindEntries
            ->groupBy('budget_position_id')
            ->map(fn ($rows) => (int) $rows->sum('estimated_amount'));

        return response()->json([
            'data' => [
                'plan' => $plan,
                'reference_pool' => $this->referencePool(),
                'positions' => $positionsData,
                'grouped_positions' => [
                    'income' => $incomePositions,
                    'expense' => $expensePositions,
                ],
                'budget_items_flat' => $budgetItemsFlat,
                'ledger_entries' => $plan->ledgerEntries,
                'in_kind_entries' => $inKindEntries,
                'in_kind_summary' => [
                    'total_estimated' => (int) $inKindEntries->sum('estimated_amount'),
                    'count' => $inKindEntries->count(),
                    'by_item' => $inKindByItem,
                    'by_position' => $inKindByPosition,
                ],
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
                    'income_target_pagu' => $incomePagu,
                    'income_realized' => $incomeRealized,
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

        $openingFields = ['opening_balance_mode', 'opening_balance_manual', 'opening_balance_note'];
        $before = $plan->only($openingFields);

        $plan->update([
            'opening_balance_mode' => $validated['mode'],
            'opening_balance_manual' => $validated['mode'] === 'manual' ? (int) $validated['manual_amount'] : null,
            'opening_balance_note' => $validated['mode'] === 'manual' ? trim((string) $validated['note']) : null,
            'opening_balance_updated_by' => $request->user()?->id,
            'opening_balance_updated_at' => now(),
        ]);

        $freshPlan = $plan->fresh();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'opening_balance.update',
            summary: "Mengubah saldo awal periode {$plan->period_month} ke mode {$validated['mode']}",
            subject: $freshPlan,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: $before,
            after: $freshPlan->only($openingFields),
        );

        return response()->json([
            'message' => 'Saldo awal periode berhasil diperbarui.',
            'data' => $freshPlan,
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
            'type' => ['nullable', 'string', 'in:income,expense'],
            'name' => ['required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'origin' => ['nullable', 'string', 'in:reference_previous,resident_input,board_proposal,manual'],
            'initial_source' => ['nullable', 'string', 'max:150'],
            'pagu_amount' => ['nullable', 'integer', 'min:0'],
            'suggested_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
            'is_locked' => ['nullable', 'boolean'],
            'is_non_target' => ['nullable', 'boolean'],
            'sub_items' => ['nullable', 'array'],
            'sub_items.*.item_code' => ['nullable', 'string', 'max:60'],
            'sub_items.*.name' => ['required_with:sub_items', 'string', 'max:150'],
            'sub_items.*.note' => ['nullable', 'string', 'max:255'],
            'sub_items.*.amount' => ['nullable', 'integer', 'min:0'],
            'sub_items.*.suggested_amount' => ['nullable', 'integer', 'min:0'],
            'sub_items.*.is_agreed' => ['nullable', 'boolean'],
            'sub_items.*.is_locked' => ['nullable', 'boolean'],
            'sub_items.*.is_non_target' => ['nullable', 'boolean'],
        ]);

        $hasPosType = $this->hasPositionColumn('type');
        $hasPosLocked = $this->hasPositionColumn('is_locked');
        $hasPosNonTarget = $this->hasPositionColumn('is_non_target');
        $hasItemLocked = $this->hasItemColumn('is_locked');
        $hasItemNonTarget = $this->hasItemColumn('is_non_target');

        $position = DB::transaction(function () use (
            $validated,
            $hasPosType,
            $hasPosLocked,
            $hasPosNonTarget,
            $hasItemLocked,
            $hasItemNonTarget
        ) {
            $posPayload = [
                'budget_plan_id' => $validated['budget_plan_id'],
                'reference_code' => $validated['reference_code'] ?? null,
                'name' => $validated['name'],
                'purpose' => $validated['purpose'] ?? null,
                'origin' => $validated['origin'] ?? 'manual',
                'initial_source' => $validated['initial_source'] ?? null,
                'pagu_amount' => $validated['pagu_amount'] ?? null,
                'suggested_amount' => $validated['suggested_amount'] ?? null,
                'is_agreed' => (bool) ($validated['is_agreed'] ?? false),
            ];

            if ($hasPosType) {
                $posPayload['type'] = $validated['type'] ?? 'expense';
            }
            if ($hasPosLocked) {
                $posPayload['is_locked'] = (bool) ($validated['is_locked'] ?? false);
            }
            if ($hasPosNonTarget) {
                $posPayload['is_non_target'] = (bool) ($validated['is_non_target'] ?? false);
            }

            $pos = BudgetPosition::create($posPayload);

            foreach (($validated['sub_items'] ?? []) as $index => $sub) {
                $subPayload = [
                    'item_code' => $sub['item_code'] ?? null,
                    'name' => $sub['name'],
                    'note' => $sub['note'] ?? null,
                    'amount' => $sub['amount'] ?? null,
                    'suggested_amount' => $sub['suggested_amount'] ?? null,
                    'is_agreed' => (bool) ($sub['is_agreed'] ?? false),
                    'sort_order' => $index,
                ];

                if ($hasItemLocked) {
                    $subPayload['is_locked'] = (bool) ($sub['is_locked'] ?? false);
                }
                if ($hasItemNonTarget) {
                    $subPayload['is_non_target'] = (bool) ($sub['is_non_target'] ?? false);
                }

                $pos->items()->create($subPayload);
            }

            return $pos->load('items');
        });

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_position.create',
            summary: "Menambah kategori anggaran {$position->name}",
            subject: $position,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            after: $position->only(['id', 'budget_plan_id', 'type', 'name', 'pagu_amount', 'is_agreed', 'is_locked', 'is_non_target']),
        );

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
            'type' => ['sometimes', 'required', 'string', 'in:income,expense'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'origin' => ['nullable', 'string', 'in:reference_previous,resident_input,board_proposal,manual'],
            'pagu_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
            'is_locked' => ['nullable', 'boolean'],
            'is_non_target' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required_with:items', 'integer', 'exists:budget_position_items,id'],
            'items.*.amount' => ['nullable', 'integer', 'min:0'],
            'items.*.is_agreed' => ['nullable', 'boolean'],
        ]);

        $isCurrentlyLocked = $this->hasPositionColumn('is_locked') ? (bool) $position->is_locked : false;
        $tryingToUnlock = array_key_exists('is_locked', $validated) && (bool) $validated['is_locked'] === false;
        $tryingToMutateLockedMeta = $isCurrentlyLocked && (
            (array_key_exists('name', $validated) && $validated['name'] !== $position->name)
            || (array_key_exists('type', $validated) && $this->hasPositionColumn('type') && $validated['type'] !== ($position->type ?: 'expense'))
            || $tryingToUnlock
        );

        if ($tryingToMutateLockedMeta) {
            return response()->json([
                'message' => 'Kategori ini terkunci (is_locked) sehingga identitas/jenisnya tidak dapat diubah langsung.',
            ], 422);
        }

        $hasPosType = $this->hasPositionColumn('type');
        $hasPosLocked = $this->hasPositionColumn('is_locked');
        $hasPosNonTarget = $this->hasPositionColumn('is_non_target');

        $position->loadMissing('items');
        $trackedFields = ['type', 'name', 'purpose', 'origin', 'pagu_amount', 'is_agreed', 'is_locked', 'is_non_target'];
        $before = [
            ...$position->only($trackedFields),
            'items' => $position->items->map(fn ($i) => [
                'id' => $i->id,
                'amount' => $i->amount,
                'is_agreed' => (bool) $i->is_agreed,
            ])->values()->all(),
        ];

        DB::transaction(function () use ($validated, $position, $hasPosType, $hasPosLocked, $hasPosNonTarget) {
            $updateData = [];
            foreach (['name', 'purpose', 'origin', 'pagu_amount'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $updateData[$field] = $validated[$field];
                }
            }
            if ($hasPosType && array_key_exists('type', $validated)) {
                $updateData['type'] = $validated['type'];
            }
            if (array_key_exists('is_agreed', $validated)) {
                $updateData['is_agreed'] = (bool) $validated['is_agreed'];
            }
            if ($hasPosLocked && array_key_exists('is_locked', $validated)) {
                $updateData['is_locked'] = (bool) $validated['is_locked'];
            }
            if ($hasPosNonTarget && array_key_exists('is_non_target', $validated)) {
                $updateData['is_non_target'] = (bool) $validated['is_non_target'];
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

        $freshPosition = $position->fresh('items');
        $after = [
            ...$freshPosition->only($trackedFields),
            'items' => $freshPosition->items->map(fn ($i) => [
                'id' => $i->id,
                'amount' => $i->amount,
                'is_agreed' => (bool) $i->is_agreed,
            ])->values()->all(),
        ];

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_position.update',
            summary: "Memperbarui kategori anggaran {$freshPosition->name}",
            subject: $freshPosition,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: $before,
            after: $after,
        );

        return response()->json([
            'message' => 'Nominal kategori anggaran diperbarui.',
            'data' => $freshPosition,
        ]);
    }

    public function destroyPosition(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        if ($this->hasPositionColumn('is_locked') && (bool) $position->is_locked) {
            return response()->json([
                'message' => 'Kategori terkunci tidak dapat dihapus.',
            ], 422);
        }

        $positionId = $position->getKey();
        $positionName = $position->name;
        $before = $position->only(['id', 'budget_plan_id', 'type', 'name', 'pagu_amount']);

        try {
            $this->budgetPlanService->deletePositionSafely($position);

            ActivityLogger::record(
                domain: 'keuangan',
                action: 'budget_position.delete',
                summary: "Menghapus kategori anggaran {$positionName} (#{$positionId})",
                subject: null,
                actor: $request->user(),
                roleSnapshot: $this->roleSnapshot($request),
                before: $before,
            );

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
            'item_code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'integer', 'min:0'],
            'suggested_amount' => ['nullable', 'integer', 'min:0'],
            'is_agreed' => ['nullable', 'boolean'],
            'is_locked' => ['nullable', 'boolean'],
            'is_non_target' => ['nullable', 'boolean'],
        ]);

        $nextOrder = ((int) $position->items()->max('sort_order')) + 1;

        $payload = [
            'item_code' => $validated['item_code'] ?? null,
            'name' => $validated['name'],
            'note' => $validated['note'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'suggested_amount' => $validated['suggested_amount'] ?? null,
            'is_agreed' => (bool) ($validated['is_agreed'] ?? false),
            'sort_order' => $nextOrder,
        ];

        if ($this->hasItemColumn('is_locked')) {
            $payload['is_locked'] = (bool) ($validated['is_locked'] ?? false);
        }
        if ($this->hasItemColumn('is_non_target')) {
            $payload['is_non_target'] = (bool) ($validated['is_non_target'] ?? false);
        }

        $item = $position->items()->create($payload)->fresh();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_item.create',
            summary: "Menambah rincian pos {$item->name} pada {$position->name}",
            subject: $item,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            after: $item->only(['id', 'budget_position_id', 'name', 'amount', 'is_agreed', 'is_locked', 'is_non_target']),
        );

        return response()->json([
            'message' => 'Rincian pos item berhasil ditambahkan.',
            'data' => $item,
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
            'is_locked' => ['nullable', 'boolean'],
            'is_non_target' => ['nullable', 'boolean'],
        ]);

        if ($this->hasItemColumn('is_locked') && (bool) $item->is_locked) {
            $tryingToUnlock = array_key_exists('is_locked', $validated) && (bool) $validated['is_locked'] === false;
            if ((array_key_exists('name', $validated) && $validated['name'] !== $item->name) || $tryingToUnlock) {
                return response()->json([
                    'message' => 'Rincian pos item ini terkunci sehingga tidak dapat diubah langsung.',
                ], 422);
            }
        }

        $trackedFields = ['name', 'note', 'amount', 'suggested_amount', 'is_agreed', 'is_locked', 'is_non_target'];
        $before = $item->only($trackedFields);

        $updateData = [];
        foreach (['name', 'note', 'amount', 'suggested_amount'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }
        if (array_key_exists('is_agreed', $validated)) {
            $updateData['is_agreed'] = (bool) $validated['is_agreed'];
        }
        if ($this->hasItemColumn('is_locked') && array_key_exists('is_locked', $validated)) {
            $updateData['is_locked'] = (bool) $validated['is_locked'];
        }
        if ($this->hasItemColumn('is_non_target') && array_key_exists('is_non_target', $validated)) {
            $updateData['is_non_target'] = (bool) $validated['is_non_target'];
        }

        $item->update($updateData);
        $freshItem = $item->fresh();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_item.update',
            summary: "Memperbarui rincian pos {$freshItem->name}",
            subject: $freshItem,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: $before,
            after: $freshItem->only($trackedFields),
        );

        return response()->json([
            'message' => 'Rincian pos item diperbarui.',
            'data' => $freshItem,
        ]);
    }

    public function destroyPositionItem(Request $request, BudgetPositionItem $item): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk peran jabatan Anda.'], 403);
        }

        if ($this->hasItemColumn('is_locked') && (bool) $item->is_locked) {
            return response()->json([
                'message' => 'Rincian pos item terkunci tidak dapat dihapus.',
            ], 422);
        }

        $itemId = $item->getKey();
        $itemName = $item->name;
        $before = $item->only(['id', 'budget_position_id', 'name', 'amount']);

        try {
            $this->budgetPlanService->deletePositionItemSafely($item);

            ActivityLogger::record(
                domain: 'keuangan',
                action: 'budget_item.delete',
                summary: "Menghapus rincian pos {$itemName} (#{$itemId})",
                subject: null,
                actor: $request->user(),
                roleSnapshot: $this->roleSnapshot($request),
                before: $before,
            );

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

        $beforeStatus = $plan->status;

        try {
            $updated = $this->budgetPlanService->establishFromMeeting($plan, [
                ...$refs,
                'established_by' => $request->user()?->id,
            ]);

            ActivityLogger::record(
                domain: 'keuangan',
                action: 'budget_plan.establish',
                summary: "Menetapkan pagu anggaran periode {$updated->period_month}",
                subject: $updated,
                actor: $request->user(),
                roleSnapshot: $this->roleSnapshot($request),
                before: ['status' => $beforeStatus],
                after: ['status' => $updated->status, 'refs' => $refs],
            );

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

        $beforeStatus = $plan->status;
        $updated = $this->budgetPlanService->reopenDraft($plan);

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_plan.reopen',
            summary: "Membuka kembali draf pagu anggaran periode {$updated->period_month}",
            subject: $updated,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: ['status' => $beforeStatus],
            after: ['status' => $updated->status],
        );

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
        $item = null;
        $position = null;

        if (! empty($validated['budget_position_item_id'])) {
            $item = BudgetPositionItem::with('position')->find($validated['budget_position_item_id']);
            if ($item) {
                $position = $item->position;
                $positionId = $positionId ?: $item->budget_position_id;
                $planId = $planId ?: $position?->budget_plan_id;
            }
        } elseif (! empty($positionId)) {
            $position = BudgetPosition::find($positionId);
            $planId = $planId ?: $position?->budget_plan_id;
        }

        $isNonTarget = ($this->hasPositionColumn('is_non_target') && (bool) ($position?->is_non_target ?? false))
            || ($this->hasItemColumn('is_non_target') && (bool) ($item?->is_non_target ?? false));

        if ($isNonTarget && blank($validated['reference_code'] ?? null)) {
            return response()->json([
                'message' => 'Transaksi pada pos non-target wajib menyertakan nomor referensi / berita acara kesepakatan.',
            ], 422);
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

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'ledger.create',
            summary: "Mencatat mutasi {$entry->type} Rp " . number_format((int) $entry->amount, 0, ',', '.') . " ({$entry->description})",
            subject: $entry,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            after: $entry->only(['id', 'budget_plan_id', 'budget_position_id', 'budget_position_item_id', 'type', 'amount', 'reference_code', 'description', 'realized_at']),
        );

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
        $item = null;
        $position = null;

        if (! empty($validated['budget_position_item_id'])) {
            $item = BudgetPositionItem::with('position')->find($validated['budget_position_item_id']);
            if ($item) {
                $position = $item->position;
                $positionId = $positionId ?: $item->budget_position_id;
                $planId = $planId ?: $position?->budget_plan_id;
            }
        } elseif (! empty($positionId)) {
            $position = BudgetPosition::find($positionId);
            $planId = $planId ?: $position?->budget_plan_id;
        }

        $isNonTarget = ($this->hasPositionColumn('is_non_target') && (bool) ($position?->is_non_target ?? false))
            || ($this->hasItemColumn('is_non_target') && (bool) ($item?->is_non_target ?? false));
        $effectiveReference = $validated['reference_code'] ?? $entry->reference_code;

        if ($isNonTarget && blank($effectiveReference)) {
            return response()->json([
                'message' => 'Transaksi pada pos non-target wajib menyertakan nomor referensi / berita acara kesepakatan.',
            ], 422);
        }

        $trackedFields = ['budget_position_id', 'budget_position_item_id', 'type', 'amount', 'payment_method', 'reference_code', 'description', 'realized_at'];
        $before = $entry->only($trackedFields);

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
        $freshEntry = $entry->fresh();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'ledger.update',
            summary: "Mengubah mutasi #{$freshEntry->id} ({$freshEntry->type} Rp " . number_format((int) $freshEntry->amount, 0, ',', '.') . ")",
            subject: $freshEntry,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: $before,
            after: $freshEntry->only($trackedFields),
        );

        return response()->json([
            'message' => 'Perubahan transaksi Buku Besar berhasil disimpan.',
            'data' => $freshEntry,
        ]);
    }

    public function destroyLedgerEntry(Request $request, LedgerEntry $entry): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk menghapus mutasi Buku Besar.'], 403);
        }

        $entryId = $entry->getKey();
        $entrySummary = "Menghapus mutasi #{$entryId} ({$entry->type} Rp " . number_format((int) $entry->amount, 0, ',', '.') . ")";
        $before = $entry->only(['id', 'type', 'amount', 'reference_code', 'description', 'realized_at']);

        $entry->delete();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'ledger.delete',
            summary: $entrySummary,
            subject: $entry,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            before: $before,
        );

        return response()->json([
            'message' => 'Transaksi Buku Besar dihapus (soft-delete).',
        ]);
    }

    public function storeInKindContribution(Request $request): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mencatat kontribusi non-kas.'], 403);
        }

        $validated = $request->validate([
            'budget_position_item_id' => ['required', 'integer', 'exists:budget_position_items,id'],
            'donor_name' => ['required', 'string', 'max:150'],
            'donor_unit_code' => ['nullable', 'string', 'max:32'],
            'contribution_type' => ['nullable', 'string', 'in:direct_payment,goods,loan_valuation'],
            'reference_code' => ['nullable', 'string', 'max:120'],
            'estimated_amount' => ['required', 'integer', 'min:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = BudgetPositionItem::with('position')->findOrFail($validated['budget_position_item_id']);
        $position = $item->position;

        $contribution = InKindContribution::create([
            'budget_plan_id' => $position->budget_plan_id,
            'budget_position_id' => $position->id,
            'budget_position_item_id' => $item->id,
            'donor_name' => trim($validated['donor_name']),
            'donor_unit_code' => isset($validated['donor_unit_code']) ? trim($validated['donor_unit_code']) : null,
            'contribution_type' => $validated['contribution_type'] ?? 'direct_payment',
            'reference_code' => isset($validated['reference_code']) ? trim($validated['reference_code']) : null,
            'estimated_amount' => (int) $validated['estimated_amount'],
            'paid_at' => $validated['paid_at'],
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $request->user()?->id,
        ]);

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'in_kind.create',
            summary: "Mencatat kontribusi non-kas dari {$contribution->donor_name} (Rp " . number_format((int) $contribution->estimated_amount, 0, ',', '.') . ")",
            subject: $contribution,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            kavlingCode: $contribution->donor_unit_code,
            after: $contribution->only(['id', 'donor_name', 'donor_unit_code', 'contribution_type', 'estimated_amount', 'paid_at']),
        );

        return response()->json([
            'message' => 'Kontribusi non-kas (in-kind) berhasil dicatat.',
            'data' => $contribution->load(['position:id,name,type', 'item:id,name']),
        ], 201);
    }

    public function updateInKindContribution(Request $request, InKindContribution $contribution): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mengubah kontribusi non-kas.'], 403);
        }

        $validated = $request->validate([
            'budget_position_item_id' => ['sometimes', 'required', 'integer', 'exists:budget_position_items,id'],
            'donor_name' => ['sometimes', 'required', 'string', 'max:150'],
            'donor_unit_code' => ['nullable', 'string', 'max:32'],
            'contribution_type' => ['sometimes', 'required', 'string', 'in:direct_payment,goods,loan_valuation'],
            'reference_code' => ['nullable', 'string', 'max:120'],
            'estimated_amount' => ['sometimes', 'required', 'integer', 'min:100'],
            'paid_at' => ['sometimes', 'required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (array_key_exists('budget_position_item_id', $validated)) {
            $item = BudgetPositionItem::with('position')->findOrFail($validated['budget_position_item_id']);
            $validated['budget_plan_id'] = $item->position->budget_plan_id;
            $validated['budget_position_id'] = $item->position->id;
        }

        if (array_key_exists('donor_name', $validated)) {
            $validated['donor_name'] = trim($validated['donor_name']);
        }
        if (array_key_exists('donor_unit_code', $validated) && $validated['donor_unit_code'] !== null) {
            $validated['donor_unit_code'] = trim($validated['donor_unit_code']);
        }
        if (array_key_exists('reference_code', $validated) && $validated['reference_code'] !== null) {
            $validated['reference_code'] = trim($validated['reference_code']);
        }
        if (array_key_exists('estimated_amount', $validated)) {
            $validated['estimated_amount'] = (int) $validated['estimated_amount'];
        }

        $trackedFields = ['donor_name', 'donor_unit_code', 'contribution_type', 'reference_code', 'estimated_amount', 'paid_at'];
        $before = $contribution->only($trackedFields);

        $contribution->update($validated);
        $freshContribution = $contribution->fresh(['position:id,name,type', 'item:id,name']);

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'in_kind.update',
            summary: "Memperbarui kontribusi non-kas #{$freshContribution->id} ({$freshContribution->donor_name})",
            subject: $freshContribution,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            kavlingCode: $freshContribution->donor_unit_code,
            before: $before,
            after: $freshContribution->only($trackedFields),
        );

        return response()->json([
            'message' => 'Kontribusi non-kas berhasil diperbarui.',
            'data' => $freshContribution,
        ]);
    }

    public function destroyInKindContribution(Request $request, InKindContribution $contribution): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk menghapus kontribusi non-kas.'], 403);
        }

        $contributionId = $contribution->getKey();
        $donorName = $contribution->donor_name;
        $unitCode = $contribution->donor_unit_code;
        $before = $contribution->only(['id', 'donor_name', 'donor_unit_code', 'contribution_type', 'estimated_amount', 'paid_at']);

        $contribution->delete();

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'in_kind.delete',
            summary: "Menghapus kontribusi non-kas #{$contributionId} ({$donorName})",
            subject: $contribution,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            kavlingCode: $unitCode,
            before: $before,
        );

        return response()->json([
            'message' => 'Kontribusi non-kas dihapus (soft-delete).',
        ]);
    }

    public function reorderPositions(Request $request, BudgetPlan $plan): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mengubah urutan Pos Anggaran.'], 403);
        }

        try {
            $this->budgetPlanService->ensureDraftEditable($plan);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Rencana sudah ditetapkan.',
                'errors' => $e->errors(),
            ], 422);
        }

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer'],
        ]);

        $expenseIds = BudgetPosition::query()
            ->where('budget_plan_id', $plan->id)
            ->where(function ($q) {
                $q->whereNull('type')->orWhere('type', '!=', 'income');
            })
            ->pluck('id')
            ->all();

        $validOrder = array_values(array_intersect($validated['order'], $expenseIds));
        $remaining = array_values(array_diff($expenseIds, $validOrder));
        $finalOrder = [...$validOrder, ...$remaining];

        DB::transaction(function () use ($plan, $finalOrder) {
            foreach ($finalOrder as $index => $posId) {
                BudgetPosition::query()
                    ->where('budget_plan_id', $plan->id)
                    ->where('id', $posId)
                    ->update(['sort_order' => $index]);
            }
        });

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_position.reorder',
            summary: "Mengubah urutan pos anggaran periode {$plan->period_month}",
            subject: $plan,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            after: ['order' => $finalOrder],
        );

        return response()->json(['message' => 'Urutan Pos Anggaran diperbarui.']);
    }

    public function reorderPositionItems(Request $request, BudgetPosition $position): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['message' => 'Akses ditolak untuk mengubah urutan Item Anggaran.'], 403);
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
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer'],
        ]);

        $itemIds = $position->items()->pluck('id')->all();
        $validOrder = array_values(array_intersect($validated['order'], $itemIds));
        $remaining = array_values(array_diff($itemIds, $validOrder));
        $finalOrder = [...$validOrder, ...$remaining];

        DB::transaction(function () use ($position, $finalOrder) {
            foreach ($finalOrder as $index => $itemId) {
                $position->items()
                    ->where('id', $itemId)
                    ->update(['sort_order' => $index]);
            }
        });

        ActivityLogger::record(
            domain: 'keuangan',
            action: 'budget_item.reorder',
            summary: "Mengubah urutan rincian pos pada {$position->name}",
            subject: $position,
            actor: $request->user(),
            roleSnapshot: $this->roleSnapshot($request),
            after: ['order' => $finalOrder],
        );

        return response()->json(['message' => 'Urutan Item Anggaran diperbarui.']);
    }
}