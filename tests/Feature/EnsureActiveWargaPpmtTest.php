<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureActiveWargaPpmt;
use App\Models\ResidentProfile;
use App\Models\Unit;
use App\Models\UnitMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class EnsureActiveWargaPpmtTest extends TestCase
{
    use RefreshDatabase;

    private int $phoneSequence = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'warga.ppmt'])
            ->get('/_test/warga-ppmt-gate', function () {
                return response()->json(['ok' => true], 200);
            });
    }

    private function nextPhone(): string
    {
        $this->phoneSequence++;

        return '0812345' . $this->phoneSequence;
    }

    private function createProfile(User $user, bool $isVerified): ResidentProfile
    {
        return ResidentProfile::create([
            'user_id' => $user->id,
            'phone' => $this->nextPhone(),
            'is_verified' => $isVerified,
        ]);
    }

    private function createUnit(
        string $code = 'A-1',
        string $block = 'A',
        string $number = '1',
        int $sortOrder = 1,
        string $unitType = 'rumah',
        string $zone = 'ZONA-1'
    ): Unit {
        return Unit::create([
            'code' => $code,
            'block' => $block,
            'number' => $number,
            'sort_order' => $sortOrder,
            'unit_type' => $unitType,
            'zone' => $zone,
        ]);
    }

    public function test_unauthenticated_request_is_rejected_by_auth_middleware(): void
    {
        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(401);
    }

    public function test_middleware_directly_rejects_null_user_with_expected_code(): void
    {
        $middleware = new EnsureActiveWargaPpmt();
        $request = Request::create('/api/v1/test', 'GET', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        /** @var Response $response */
        $response = $middleware->handle($request, function () {
            return response()->json(['ok' => true], 200);
        });

        $this->assertSame(403, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertSame('UNAUTHENTICATED_WARGA_PPMT', $payload['code'] ?? null);
    }

    public function test_rejects_user_without_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(403)
            ->assertJson([
                'code' => 'UNVERIFIED_WARGA_PPMT',
            ]);
    }

    public function test_rejects_unverified_resident_profile(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, false);
        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(403)
            ->assertJson([
                'code' => 'UNVERIFIED_WARGA_PPMT',
            ]);
    }

    public function test_rejects_verified_user_without_any_unit_membership(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(403)
            ->assertJson([
                'code' => 'MEMBERSHIP_EXPIRED',
            ]);
    }

    public function test_rejects_unapproved_membership_even_without_expiry(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        $unit = $this->createUnit('A-2', 'A', '2', 2);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'entity_type' => 'owner',
            'sub_role' => 'primary_owner',
            'is_owner' => true,
            'is_occupant' => true,
            'is_approved' => false,
            'valid_until' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(403)
            ->assertJson([
                'code' => 'MEMBERSHIP_EXPIRED',
            ]);
    }

    public function test_rejects_approved_membership_expired_yesterday(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        $unit = $this->createUnit('A-3', 'A', '3', 3);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'entity_type' => 'resident',
            'sub_role' => 'tenant',
            'is_owner' => false,
            'is_occupant' => true,
            'is_approved' => true,
            'valid_until' => now()->subDay()->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(403)
            ->assertJson([
                'code' => 'MEMBERSHIP_EXPIRED',
            ]);
    }

    public function test_allows_approved_membership_valid_until_today(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        $unit = $this->createUnit('A-4', 'A', '4', 4);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'entity_type' => 'resident',
            'sub_role' => 'tenant',
            'is_owner' => false,
            'is_occupant' => true,
            'is_approved' => true,
            'valid_until' => now()->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_allows_approved_membership_with_null_valid_until(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        $unit = $this->createUnit('A-5', 'A', '5', 5);

        UnitMembership::create([
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'entity_type' => 'owner',
            'sub_role' => 'primary_owner',
            'is_owner' => true,
            'is_occupant' => true,
            'is_approved' => true,
            'valid_until' => null,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_allows_when_at_least_one_membership_is_active_alongside_an_expired_one(): void
    {
        $user = User::factory()->create();
        $this->createProfile($user, true);
        $unitExpired = $this->createUnit('A-6', 'A', '6', 6);
        $unitActive = $this->createUnit('A-7', 'A', '7', 7);

        UnitMembership::create([
            'unit_id' => $unitExpired->id,
            'user_id' => $user->id,
            'entity_type' => 'resident',
            'sub_role' => 'tenant',
            'is_owner' => false,
            'is_occupant' => true,
            'is_approved' => true,
            'valid_until' => now()->subDays(5)->toDateString(),
        ]);

        UnitMembership::create([
            'unit_id' => $unitActive->id,
            'user_id' => $user->id,
            'entity_type' => 'owner',
            'sub_role' => 'primary_owner',
            'is_owner' => true,
            'is_occupant' => true,
            'is_approved' => true,
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/_test/warga-ppmt-gate');

        $response->assertStatus(200)
            ->assertJson(['ok' => true]);
    }
}