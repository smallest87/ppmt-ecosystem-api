<?php

namespace Tests\Feature;

use App\Models\BudgetPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_plan_sub_items_establish_and_ledger_flow(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $overview = $this->actingAs($user)
            ->getJson('/api/v1/budget/overview?month=2026-12')
            ->assertOk();

        $planId = $overview->json('data.plan.id');

        $posRes = $this->actingAs($user)
            ->postJson('/api/v1/budget/positions', [
                'budget_plan_id' => $planId,
                'reference_code' => 'ref_operasional',
                'name' => 'Operasional Lingkungan',
                'origin' => 'reference_previous',
                'sub_items' => [
                    ['item_code' => 'listrik_masjid', 'name' => 'Tagihan Listrik Masjid', 'amount' => 650000, 'suggested_amount' => 650000],
                    ['item_code' => 'pdam_masjid', 'name' => 'Tagihan PDAM Masjid', 'amount' => 350000, 'suggested_amount' => 350000],
                    ['item_code' => 'listrik_pju', 'name' => 'Tagihan Listrik PJU', 'amount' => 650000, 'suggested_amount' => 650000],
                ],
            ])
            ->assertCreated();

        $posId = $posRes->json('data.id');
        $firstItemId = $posRes->json('data.items.0.id');

        $this->actingAs($user)
            ->postJson("/api/v1/budget/plans/{$planId}/establish", [
                'agenda_id' => 1,
                'meeting_minute_id' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'established');

        $this->actingAs($user)
            ->postJson('/api/v1/budget/ledger', [
                'budget_plan_id' => $planId,
                'budget_position_id' => $posId,
                'budget_position_item_id' => $firstItemId,
                'type' => 'expense',
                'amount' => 620000,
                'payment_method' => 'Transfer / QRIS',
                'description' => 'Bayar listrik masjid Desember',
                'realized_at' => '2026-12-02 14:30:00',
            ])
            ->assertCreated();

        // Pos yang sudah punya transaksi realisasi harus ditolak saat dihapus
        $this->actingAs($user)
            ->deleteJson("/api/v1/budget/positions/{$posId}")
            ->assertStatus(422);

        $check = $this->actingAs($user)
            ->getJson('/api/v1/budget/overview?month=2026-12')
            ->assertOk();

        $this->assertEquals(1650000, $check->json('data.summary.total_pagu'));
        $this->assertEquals(620000, $check->json('data.summary.total_realized'));
        $this->assertEquals(1030000, $check->json('data.summary.remaining_pagu'));
    }

    public function test_zero_base_draft_item_agreement_and_established_lock_flow(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $overview = $this->actingAs($user)
            ->getJson('/api/v1/budget/overview?month=2027-01')
            ->assertOk();

        $planId = $overview->json('data.plan.id');

        // 1. Buat kategori baru dari nol (tanpa nominal awal)
        $posRes = $this->actingAs($user)
            ->postJson('/api/v1/budget/positions', [
                'budget_plan_id' => $planId,
                'name' => 'Operasional Lingkungan',
                'origin' => 'board_proposal',
                'pagu_amount' => null,
                'sub_items' => [],
            ])
            ->assertCreated();

        $posId = $posRes->json('data.id');

        // 2. Tambah rincian item baru tanpa nominal & belum disepakati (is_agreed = false)
        $itemRes = $this->actingAs($user)
            ->postJson("/api/v1/budget/positions/{$posId}/items", [
                'name' => 'Tagihan Listrik Masjid',
                'amount' => null,
                'is_agreed' => false,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_agreed', false);

        $itemId = $itemRes->json('data.id');

        // 3. Tetapkan nominal pagu item via musyawarah (is_agreed = true)
        $this->actingAs($user)
            ->patchJson("/api/v1/budget/position-items/{$itemId}", [
                'amount' => 650000,
                'note' => 'Disepakati musyawarah bulanan',
                'is_agreed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.amount', 650000)
            ->assertJsonPath('data.is_agreed', true);

        // 4. Tetapkan rencana via musyawarah
        $this->actingAs($user)
            ->postJson("/api/v1/budget/plans/{$planId}/establish", [
                'agenda_id' => 1,
                'meeting_minute_id' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'established');

        // 5. Saat status established, perubahan pagu item harus ditolak (422)
        $this->actingAs($user)
            ->patchJson("/api/v1/budget/position-items/{$itemId}", [
                'amount' => 700000,
                'is_agreed' => true,
            ])
            ->assertStatus(422);

        // 6. Buka draf revisi lalu ubah nominal item kembali diperbolehkan
        $this->actingAs($user)
            ->postJson("/api/v1/budget/plans/{$planId}/reopen")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->actingAs($user)
            ->patchJson("/api/v1/budget/position-items/{$itemId}", [
                'amount' => 700000,
                'is_agreed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.amount', 700000);
    }
}