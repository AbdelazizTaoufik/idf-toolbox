<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageGridLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_see_a_four_column_grid_for_their_four_cards()
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $response->assertSee('lg:grid-cols-4', false);
        $response->assertDontSee('lg:grid-cols-3', false);
    }

    public function test_regular_users_see_a_three_column_grid_for_their_three_cards()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('lg:grid-cols-3', false);
        $response->assertDontSee('lg:grid-cols-4', false);
    }

    public function test_guests_see_a_three_column_grid_for_their_three_cards()
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('lg:grid-cols-3', false);
        $response->assertDontSee('lg:grid-cols-4', false);
    }
}
