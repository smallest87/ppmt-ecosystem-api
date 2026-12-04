<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TakmirWorkspaceRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengurus_takmir_route_renders_successfully(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $levelBefore = ob_get_level();

        $this->actingAs($user)
            ->get('/pengurus/takmir')
            ->assertOk()
            ->assertSee('Wadah Kerja Takmir Mushola Baitus Sujud');

        while (ob_get_level() > $levelBefore) {
            ob_end_clean();
        }
    }
}