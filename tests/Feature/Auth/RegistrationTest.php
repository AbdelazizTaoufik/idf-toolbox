<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));
    }

    public function test_password_confirmation_mismatch_error_appears_on_the_confirmation_field(): void
    {
        // Issue #55: Laravel's 'confirmed' rule attached this error to the
        // base 'password' field, making users suspect a typo in the upper
        // (password) field instead of "Passwort bestätigen".
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password1',
            'password_confirmation' => 'does-not-match',
        ]);

        $response->assertSessionHasErrors('password_confirmation');
        $this->assertFalse(session('errors')->has('password'));
    }

    public function test_static_password_hint_is_hidden_once_the_error_message_is_shown(): void
    {
        // Issue #55: the static "Mindestens 8 Zeichen..." hint stayed
        // visible even once the red error message already said the same
        // thing, duplicating the information.
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');

        $html = $this->get('/register')->getContent();
        $this->assertStringNotContainsString('Mindestens 8 Zeichen, ein Großbuchstabe und eine Zahl erforderlich', $html);
    }
}
