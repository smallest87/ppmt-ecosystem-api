<?php

namespace App\Services;

use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use App\Models\InKindContribution;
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
                $posType = (string) ($position->type ?? 'expense');

                // Estimasi pendapatan tidak memblokir penetapan pagu belanja
                if ($posType === 'income') {
                    continue;
                }

                $posIsNonTarget = (bool) ($position->is_non_target ?? false);

                if ($position->items->isNotEmpty()) {
                    foreach ($position->items as $item) {
                        $itemIsNonTarget = $posIsNonTarget || (bool) ($item->is_non_target ?? false);
                        if (! $itemIsNonTarget && ($item->amount === null || (int) $item->amount <= 0)) {
                            throw ValidationException::withMessages([
                                'items' => "Rincian \"{$item->name}\" pada pos \"{$position->name}\" belum memiliki nominal anggaran.",
                            ]);
                        }
                    }
                } elseif (! $posIsNonTarget && ($position->pagu_amount === null || (int) $position->pagu_amount <= 0)) {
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
     * Hapus pos anggaran hanya jika tidak terkunci, belum memiliki realisasi Buku Besar,
     * dan belum memiliki catatan kontribusi non-kas (in-kind).
     */
    public function deletePositionSafely(BudgetPosition $position): void
    {
        if ((bool) ($position->is_locked ?? false)) {
            throw ValidationException::withMessages([
                'position' => "Kategori \"{$position->name}\" terkunci (is_locked) dan tidak dapat dihapus.",
            ]);
        }

        $directCount = $position->ledgerEntries()->count();
        $itemCount = (int) $position->items()
            ->withCount('ledgerEntries')
            ->get()
            ->sum('ledger_entries_count');

        $totalEntries = $directCount + $itemCount;

        if ($totalEntries > 0) {
            throw ValidationException::withMessages([
                'position' => "Kategori \"{$position->name}\" tidak dapat dihapus karena sudah terikat pada {$totalEntries} catatan realisasi di Buku Besar (demi menjaga integritas riwayat & sisa pagu).",
            ]);
        }

        $inKindCount = InKindContribution::query()
            ->where('budget_position_id', $position->id)
            ->count();

        if ($inKindCount > 0) {
            throw ValidationException::withMessages([
                'position' => "Kategori \"{$position->name}\" tidak dapat dihapus karena masih memiliki {$inKindCount} catatan kontribusi non-kas/donatur.",
            ]);
        }

        DB::transaction(function () use ($position) {
            $position->items()->delete();
            $position->delete();
        });
    }

    /**
     * Hapus sub-item pos hanya jika tidak terkunci, belum memiliki realisasi Buku Besar,
     * dan belum memiliki catatan kontribusi non-kas (in-kind).
     */
    public function deletePositionItemSafely(BudgetPositionItem $item): void
    {
        if ((bool) ($item->is_locked ?? false)) {
            throw ValidationException::withMessages([
                'item' => "Rincian \"{$item->name}\" terkunci (is_locked) dan tidak dapat dihapus.",
            ]);
        }

        $entryCount = $item->ledgerEntries()->count();

        if ($entryCount > 0) {
            $realized = number_format((int) ($item->total_realized ?? 0), 0, ',', '.');
            throw ValidationException::withMessages([
                'item' => "Rincian \"{$item->name}\" tidak dapat dihapus karena sudah memiliki {$entryCount} catatan realisasi di Buku Besar (total realisasi: Rp {$realized}). Jika ada perubahan rincian, gunakan tombol Edit.",
            ]);
        }

        $inKindCount = InKindContribution::query()
            ->where('budget_position_item_id', $item->id)
            ->count();

        if ($inKindCount > 0) {
            $inKindTotal = number_format(
                (int) InKindContribution::query()
                    ->where('budget_position_item_id', $item->id)
                    ->sum('estimated_amount'),
                0,
                ',',
                '.'
            );
            throw ValidationException::withMessages([
                'item' => "Rincian \"{$item->name}\" tidak dapat dihapus karena sudah memiliki {$inKindCount} bukti kontribusi non-kas/donatur (total valuasi: Rp {$inKindTotal}).",
            ]);
        }

        $item->delete();
    }

    public function ensureDraftEditable(BudgetPlan $plan): void
    {
        if ($plan->isEstablished()) {
            throw ValidationException::withMessages([
                'plan' => 'Rencana anggaran periode ini sudah ditetapkan via musyawarah. Klik "Buka Draf Revisi" terlebih dahulu untuk mengubah struktur atau pagu.',
            ]);
        }
    }
}