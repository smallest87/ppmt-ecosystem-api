<?php

namespace App\Services;

use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetPlanService
{
    /**
     * Tetapkan rencana anggaran menjadi ketetapan hasil musyawarah.
     *
     * @param  array{
     *     agenda_id?: int|null,
     *     meeting_minute_id?: int|null,
     *     tatib_id?: int|null,
     *     announcement_id?: int|null,
     *     established_by?: int|null
     * }  $governanceRefs
     */
    public function establishFromMeeting(BudgetPlan $plan, array $governanceRefs = []): BudgetPlan
    {
        return DB::transaction(function () use ($plan, $governanceRefs) {
            $plan->loadMissing('positions.items');

            if ($plan->positions->isEmpty()) {
                throw ValidationException::withMessages([
                    'positions' => 'Rancangan anggaran belum memiliki pos apa pun untuk ditetapkan.',
                ]);
            }

            foreach ($plan->positions as $position) {
                if ($position->items->isNotEmpty()) {
                    foreach ($position->items as $item) {
                        if ($item->amount === null || (int) $item->amount <= 0) {
                            throw ValidationException::withMessages([
                                'items' => "Rincian \"{$item->name}\" pada pos \"{$position->name}\" belum memiliki nominal anggaran.",
                            ]);
                        }
                    }
                } elseif ($position->pagu_amount === null || (int) $position->pagu_amount <= 0) {
                    throw ValidationException::withMessages([
                        'positions' => "Pos \"{$position->name}\" belum memiliki nominal anggaran.",
                    ]);
                }
            }

            $plan->update([
                'status' => 'established',
                'agenda_id' => $governanceRefs['agenda_id'] ?? $plan->agenda_id,
                'meeting_minute_id' => $governanceRefs['meeting_minute_id'] ?? $plan->meeting_minute_id,
                'tatib_id' => $governanceRefs['tatib_id'] ?? $plan->tatib_id,
                'announcement_id' => $governanceRefs['announcement_id'] ?? $plan->announcement_id,
                'established_at' => now(),
                'established_by' => $governanceRefs['established_by'] ?? $plan->established_by,
            ]);

            return $plan->fresh(['positions.items', 'ledgerEntries']);
        });
    }

    /**
     * Kembalikan rencana ke status draft untuk penyesuaian/revisi.
     */
    public function reopenDraft(BudgetPlan $plan): BudgetPlan
    {
        $plan->update([
            'status' => 'draft',
        ]);

        return $plan->fresh(['positions.items', 'ledgerEntries']);
    }

    /**
     * Hapus pos anggaran hanya jika belum memiliki catatan realisasi di Buku Besar.
     */
    public function deletePositionSafely(BudgetPosition $position): void
    {
        $hasDirectLedger = $position->ledgerEntries()->exists();
        $hasItemLedger = $position->items()
            ->whereHas('ledgerEntries')
            ->exists();

        if ($hasDirectLedger || $hasItemLedger) {
            throw ValidationException::withMessages([
                'position' => "Pos \"{$position->name}\" tidak dapat dihapus karena sudah memiliki catatan realisasi di Buku Besar.",
            ]);
        }

        DB::transaction(function () use ($position) {
            $position->items()->delete();
            $position->delete();
        });
    }

    /**
     * Hapus sub-item pos hanya jika belum memiliki catatan realisasi di Buku Besar.
     */
    public function deletePositionItemSafely(BudgetPositionItem $item): void
    {
        if ($item->ledgerEntries()->exists()) {
            throw ValidationException::withMessages([
                'item' => "Rincian \"{$item->name}\" tidak dapat dihapus karena sudah memiliki catatan realisasi di Buku Besar.",
            ]);
        }

        $item->delete();
    }
}