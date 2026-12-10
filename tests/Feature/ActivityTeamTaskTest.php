<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityTask;
use App\Models\ActivityTeam;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityTeamTaskTest extends TestCase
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

    public function test_can_create_team_and_tasks_with_due_dates(): void
    {
        $this->authenticateVerifiedWarga();

        $activity = Activity::create([
            'title' => 'Pemungutan Suara Pemilihan Ketua RT.5B RW.02',
            'activity_type' => 'event',
            'status' => 'planned',
        ]);

        $teamRes = $this->postJson("/api/v1/activities/{$activity->id}/teams", [
            'name' => 'Tim Logistik & Perlengkapan',
            'scope_notes' => 'Menyiapkan tenda, sound system, dan konsumsi',
            'lead_name' => 'Mas Imam',
        ]);

        $teamRes->assertCreated()
            ->assertJsonPath('data.name', 'Tim Logistik & Perlengkapan');

        $teamId = $teamRes->json('data.id');

        $task1Res = $this->postJson("/api/v1/activities/{$activity->id}/tasks", [
            'team_id' => $teamId,
            'title' => 'Konfirmasi peminjaman sound system mushola',
            'priority' => 'high',
            'status' => 'todo',
            'due_at' => '2026-12-18 17:00:00',
            'assigned_name' => 'Mas Bowo',
        ]);

        $task1Res->assertCreated()
            ->assertJsonPath('data.title', 'Konfirmasi peminjaman sound system mushola')
            ->assertJsonPath('data.team_id', $teamId);

        $task2Res = $this->postJson("/api/v1/activities/{$activity->id}/tasks", [
            'team_id' => $teamId,
            'title' => 'Jemput dan pasang tenda warga',
            'priority' => 'urgent',
            'status' => 'in_progress',
            'due_at' => '2026-12-19 16:00:00',
            'assigned_name' => 'Mas Imam',
        ]);

        $task2Res->assertCreated();

        $this->getJson("/api/v1/activities/{$activity->id}/tasks?team_id={$teamId}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/v1/activities/{$activity->id}")
            ->assertOk()
            ->assertJsonPath('summary.total_teams', 1)
            ->assertJsonPath('summary.total_tasks', 2)
            ->assertJsonPath('summary.open_tasks_count', 2);
    }

    public function test_can_complete_task_and_filter_overdue_tasks(): void
    {
        $this->authenticateVerifiedWarga();

        $activity = Activity::create([
            'title' => 'Pemungutan Suara RT',
            'activity_type' => 'event',
            'status' => 'active',
        ]);

        $team = ActivityTeam::create([
            'activity_id' => $activity->id,
            'name' => 'Tim TPS',
            'lead_name' => 'Pak Rudi',
        ]);

        $overdueTask = ActivityTask::create([
            'activity_id' => $activity->id,
            'team_id' => $team->id,
            'title' => 'Cetak surat suara cadangan',
            'priority' => 'high',
            'status' => 'in_progress',
            'due_at' => now()->subHours(3),
        ]);

        $normalTask = ActivityTask::create([
            'activity_id' => $activity->id,
            'team_id' => $team->id,
            'title' => 'Rekap hasil penghitungan suara',
            'priority' => 'normal',
            'status' => 'todo',
            'due_at' => now()->addHours(6),
        ]);

        $this->getJson("/api/v1/activities/{$activity->id}/tasks?overdue=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $overdueTask->id);

        $patchRes = $this->patchJson("/api/v1/activity-tasks/{$overdueTask->id}", [
            'status' => 'done',
        ]);

        $patchRes->assertOk()
            ->assertJsonPath('data.status', 'done');

        $this->assertNotNull($patchRes->json('data.completed_at'));

        $this->getJson("/api/v1/activities/{$activity->id}/tasks?overdue=1")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->deleteJson("/api/v1/activity-tasks/{$normalTask->id}")
            ->assertOk();

        $this->assertDatabaseMissing('activity_tasks', [
            'id' => $normalTask->id,
        ]);
    }

    public function test_can_link_resource_to_team_and_task(): void
    {
        $this->authenticateVerifiedWarga();

        $activity = Activity::create([
            'title' => 'Pemungutan Suara RT',
            'activity_type' => 'event',
            'status' => 'planned',
        ]);

        $team = ActivityTeam::create([
            'activity_id' => $activity->id,
            'name' => 'Tim Konsumsi',
        ]);

        $task = ActivityTask::create([
            'activity_id' => $activity->id,
            'team_id' => $team->id,
            'title' => 'Koordinasi konsumsi & air mineral warga',
            'status' => 'in_progress',
        ]);

        $res = $this->postJson("/api/v1/activities/{$activity->id}/resources", [
            'team_id' => $team->id,
            'task_id' => $task->id,
            'name' => 'Air Mineral Botol',
            'resource_category' => 'consumable',
            'acquisition_type' => 'donation',
            'quantity' => 4,
            'unit' => 'kardus',
            'status' => 'confirmed',
            'source_name' => 'Mas Bowo',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.team_id', $team->id)
            ->assertJsonPath('data.task_id', $task->id);
    }
}