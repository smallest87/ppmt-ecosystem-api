<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityResource;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityResourceTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateVerifiedWarga(): User
    {
        $user = User::factory()->create([
            'name' => 'Warga Terverifikasi',
        ]);

        ResidentProfile::create([
            'user_id' => $user->id,
            'display_name' => 'Warga Terverifikasi',
            'global_role' => 'warga',
            'is_verified' => true,
            'claimed_at' => now(),
        ]);

        // Sesuaikan kolom wajib pada model Unit jika di migrasi units ada kolom lain yang NOT NULL
        $unit = Unit::create([
            'code' => 'C-21',
            'block' => 'C',
            'number' => '21',
            'sort_order' => 1,
            'unit_type' => 'rumah',
            'zone' => 'ZONA-1',
        ]);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'is_owner' => true,
            'owner_role' => 'primary_owner',
            'is_occupant' => true,
            'resident_role' => 'primary_resident',
            'entity_type' => 'owner',
            'sub_role' => 'primary_owner',
            'is_primary_contact' => true,
            'is_approved' => true,
            'valid_until' => null,
        ]);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_guest_cannot_access_activities(): void
    {
        $this->getJson('/api/v1/activities')
            ->assertUnauthorized();
    }

    public function test_unverified_user_cannot_access_activities_protected_by_warga_ppmt(): void
    {
        $user = User::factory()->create();

        ResidentProfile::create([
            'user_id' => $user->id,
            'display_name' => 'Warga Belum Verifikasi',
            'global_role' => 'pending',
            'is_verified' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/activities')
            ->assertForbidden();
    }

    public function test_can_create_activity_and_four_sample_resources(): void
    {
        $this->authenticateVerifiedWarga();

        $createActivityRes = $this->postJson('/api/v1/activities', [
            'title' => 'Pemungutan Suara Pemilihan Ketua RT.5B RW.02',
            'activity_type' => 'event',
            'location' => 'Area / Balai Warga PPMT',
            'starts_at' => '2026-12-20 07:30:00',
            'ends_at' => '2026-12-20 13:00:00',
            'status' => 'planned',
        ]);

        $createActivityRes->assertCreated()
            ->assertJsonPath('data.title', 'Pemungutan Suara Pemilihan Ketua RT.5B RW.02');

        $activityId = $createActivityRes->json('data.id');

        $samples = [
            [
                'name' => 'Camilan Kacang',
                'resource_category' => 'consumable',
                'acquisition_type' => 'donation',
                'quantity' => null,
                'unit' => 'paket',
                'status' => 'confirmed',
                'source_name' => 'Pak Rudi',
                'notes' => 'Sumbangan camilan saat acara',
            ],
            [
                'name' => 'Air Mineral Botol',
                'resource_category' => 'consumable',
                'acquisition_type' => 'donation',
                'quantity' => 4,
                'unit' => 'kardus',
                'status' => 'confirmed',
                'source_name' => 'Mas Bowo',
            ],
            [
                'name' => 'Tenda',
                'resource_category' => 'equipment',
                'acquisition_type' => 'loan',
                'quantity' => 1,
                'unit' => 'unit',
                'status' => 'confirmed',
                'source_name' => 'Mas Imam',
                'due_return_at' => '2026-12-20 17:00:00',
            ],
            [
                'name' => 'Sound System',
                'resource_category' => 'equipment',
                'acquisition_type' => 'loan',
                'quantity' => 1,
                'unit' => 'set',
                'status' => 'planned',
                'source_name' => 'Mushola',
                'notes' => 'Rencana menggunakan milik mushola',
            ],
        ];

        foreach ($samples as $item) {
            $this->postJson("/api/v1/activities/{$activityId}/resources", $item)
                ->assertCreated()
                ->assertJsonPath('data.name', $item['name']);
        }

        $this->getJson("/api/v1/activities/{$activityId}")
            ->assertOk()
            ->assertJsonPath('summary.total_resources', 4)
            ->assertJsonPath('summary.donations_count', 2)
            ->assertJsonPath('summary.pending_returns_count', 2);
    }

    public function test_can_update_resource_status_and_auto_set_returned_at(): void
    {
        $this->authenticateVerifiedWarga();

        $activity = Activity::create([
            'title' => 'Pemungutan Suara RT',
            'activity_type' => 'event',
            'status' => 'active',
        ]);

        $tenda = ActivityResource::create([
            'activity_id' => $activity->id,
            'name' => 'Tenda',
            'resource_category' => 'equipment',
            'acquisition_type' => 'loan',
            'quantity' => 1,
            'unit' => 'unit',
            'status' => 'received',
            'source_name' => 'Mas Imam',
        ]);

        $patchRes = $this->patchJson("/api/v1/activity-resources/{$tenda->id}", [
            'status' => 'returned',
        ]);

        $patchRes->assertOk()
            ->assertJsonPath('data.status', 'returned');

        $this->assertNotNull($patchRes->json('data.returned_at'));

        $this->getJson("/api/v1/activities/{$activity->id}")
            ->assertOk()
            ->assertJsonPath('summary.pending_returns_count', 0);
    }

    public function test_can_filter_activities_and_delete_resource(): void
    {
        $this->authenticateVerifiedWarga();

        $activity = Activity::create([
            'title' => 'Kerja Bakti Lingkungan',
            'activity_type' => 'routine',
            'status' => 'planned',
        ]);

        $resource = ActivityResource::create([
            'activity_id' => $activity->id,
            'name' => 'Cangkul',
            'resource_category' => 'equipment',
            'acquisition_type' => 'loan',
            'status' => 'planned',
            'source_name' => 'Warga',
        ]);

        $this->getJson('/api/v1/activities?activity_type=routine')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/v1/activity-resources/{$resource->id}")
            ->assertOk();

        $this->assertDatabaseMissing('activity_resources', [
            'id' => $resource->id,
        ]);
    }
}