<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaguyubanWorkspaceRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengurus_paguyuban_route_renders_successfully(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $levelBefore = ob_get_level();

        $this->actingAs($user)
            ->get('/pengurus/paguyuban')
            ->assertOk()
            ->assertSee('Wadah Kerja Pengurus Paguyuban PPMT');

        while (ob_get_level() > $levelBefore) {
            ob_end_clean();
        }
    }
}