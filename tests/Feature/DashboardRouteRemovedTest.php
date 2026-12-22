<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRouteRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_route_no_longer_exists(): void
    {
        // Issue #49: /dashboard was a content-empty Laravel Breeze
        // leftover, not linked from anywhere in the app (login already
        // redirects to "/" via RouteServiceProvider::HOME). Removed
        // entirely rather than filled with content nobody asked for.
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/dashboard')->assertNotFound();
    }
}
