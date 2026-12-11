<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        // The profile-edit modal can be submitted from any page (see
        // ProfileController::update), so it redirects back to the referer
        // rather than to a fixed route.
        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
                'theme' => 'green',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Test User', $user->name);
        $this->assertSame('green', $user->theme);
    }

    public function test_an_invalid_theme_is_rejected(): void
    {
        $user = User::factory()->create(['theme' => 'red']);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
                'theme' => 'not-a-real-theme',
            ]);

        $response->assertSessionHasErrors('theme', null, 'profileUpdate');
        $this->assertSame('red', $user->fresh()->theme);
    }

    public function test_the_selected_theme_is_rendered_as_a_data_attribute_on_html(): void
    {
        $user = User::factory()->create(['theme' => 'blue']);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk();
        $response->assertSee('data-theme="blue"', false);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
