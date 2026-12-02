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
}