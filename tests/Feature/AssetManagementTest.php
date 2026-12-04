<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use App\Models\UserGovernanceRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedResidentWithGovernance(?string $roleCode = null): User
    {
        $user = User::factory()->create();

        ResidentProfile::create([
            'user_id' => $user->id,
            'display_name' => $user->name,
            'is_verified' => true,
        ]);

        $unit = Unit::create([
            'code' => 'A-01',
            'block' => 'A',
            'number' => '1',
            'zone' => 'ZONA-1',
            'unit_type' => 'rumah',
            'occupancy_status' => 'occupied',
            'sort_order' => 1,
        ]);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'entity_type' => 'owner',
            'sub_role' => 'primary_owner',
            'is_approved' => true,
            'is_primary_contact' => true,
        ]);

        if ($roleCode) {
            UserGovernanceRole::create([
                'user_id' => $user->id,
                'role_code' => $roleCode,
                'display_label' => 'Pengurus PPMT',
                'scope_type' => 'global',
                'scope_value' => null,
                'is_active' => true,
            ]);
        }

        return $user;
    }

    public function test_takmir_asset_page_is_accessible(): void
    {
        $this->get('/pengurus/takmir/aset')
            ->assertOk()
            ->assertSee('Aset Takmir Mushola');
    }

    public function test_admin_can_crud_mushola_assets_with_manual_custodian(): void
    {
        $admin = $this->createVerifiedResidentWithGovernance('ketua_paguyuban');
        Sanctum::actingAs($admin);

        $createRes = $this->postJson('/api/v1/assets', [
            'asset_code' => 'MUSH-001',
            'name' => 'Mic Wireless Shure',
            'ownership_type' => 'mushola',
            'category' => 'audio_elektronik',
            'quantity' => 2,
            'estimated_value' => 1850000,
            'custodian_name' => 'Pak Takmir Manual',
            'recorded_at' => '2026-12-05',
            'condition_status' => 'baik',
            'acquisition_source' => 'kotak_amal',
            'acquisition_detail' => 'Pengumpulan dana kotak amal Jumat',
            'location' => 'Mushola Baitus Sujud',
            'notes' => 'Baterai cadangan tersedia',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.name', 'Mic Wireless Shure')
            ->assertJsonPath('data.custodian_name', 'Pak Takmir Manual');

        $assetId = $createRes->json('data.id');

        $this->getJson('/api/v1/assets?ownership_type=mushola&q=Mic')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.custodian_display', 'Pak Takmir Manual')
            ->assertJsonPath('data.0.acquisition_label', 'Kotak Amal');

        $this->patchJson("/api/v1/assets/{$assetId}", [
            'quantity' => 3,
            'condition_status' => 'perlu_perbaikan',
        ])->assertOk()
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.condition_status', 'perlu_perbaikan');

        $this->deleteJson("/api/v1/assets/{$assetId}")
            ->assertOk();

        $this->assertSoftDeleted('assets', ['id' => $assetId]);
    }

    public function test_non_admin_resident_cannot_create_update_or_delete_assets(): void
    {
        $resident = $this->createVerifiedResidentWithGovernance(null);
        Sanctum::actingAs($resident);

        $asset = Asset::create([
            'name' => 'Sajadah Karpet',
            'ownership_type' => 'mushola',
            'category' => 'perlengkapan_ibadah',
            'quantity' => 5,
            'estimated_value' => 1200000,
            'custodian_name' => 'Warga PJ',
            'recorded_at' => '2026-12-05',
            'condition_status' => 'baik',
            'acquisition_source' => 'bantuan_pengembang',
            'created_by_user_id' => $resident->id,
        ]);

        $this->postJson('/api/v1/assets', [
            'name' => 'Speaker Aktif',
            'ownership_type' => 'mushola',
            'category' => 'audio_elektronik',
            'recorded_at' => '2026-12-05',
            'condition_status' => 'baik',
            'acquisition_source' => 'kotak_amal',
        ])->assertStatus(403);

        $this->patchJson("/api/v1/assets/{$asset->id}", [
            'quantity' => 6,
        ])->assertStatus(403);

        $this->deleteJson("/api/v1/assets/{$asset->id}")
            ->assertStatus(403);
    }
}