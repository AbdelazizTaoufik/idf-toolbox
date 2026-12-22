<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_forgot_password_page_uses_the_same_hero_band_as_login_and_register(): void
    {
        // Issue #44: /forgot-password and /reset-password/{token} had no
        // hero band at all, unlike /login and /register which are part of
        // the same auth page family - looked like two different development
        // stages of the same flow.
        $response = $this->get('/forgot-password');

        $response->assertOk();
        $response->assertSee('bg-red-500 rounded-b-[72px] sm:rounded-br-[170px] sm:rounded-bl-[56px]', false);
    }

    public function test_reset_password_page_uses_the_same_hero_band_as_login_and_register(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertOk();
            $response->assertSee('bg-red-500 rounded-b-[72px] sm:rounded-br-[170px] sm:rounded-bl-[56px]', false);

            return true;
        });
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_reset_password_page_shows_a_hint_for_an_invalid_token(): void
    {
        // Issue #57: an invalid/expired token used to render the full form
        // with no upfront hint - the user only found out after filling it
        // out completely and submitting.
        $user = User::factory()->create();

        $response = $this->get('/reset-password/not-a-real-token?email='.urlencode($user->email));

        $response->assertOk();
        $response->assertSee('Dieser Link zum Zurücksetzen des Passworts ist ungültig.');
    }

    public function test_reset_password_page_shows_no_hint_for_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

            $response->assertOk();
            $response->assertDontSee('Dieser Link zum Zurücksetzen des Passworts ist ungültig.');

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertSessionHasNoErrors();

            return true;
        });
    }
}
