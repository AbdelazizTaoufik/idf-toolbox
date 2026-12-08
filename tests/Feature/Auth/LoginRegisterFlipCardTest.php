<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRegisterFlipCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_the_card_with_login_as_the_active_face(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('data-initial-face="login"', false);
        $response->assertSee('Anmelden');
        $response->assertSee('Noch kein Konto?');
    }

    public function test_register_page_shows_the_card_with_register_as_the_active_face(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('data-initial-face="register"', false);
        $response->assertSee('Registrieren');
        $response->assertSee('Bereits registriert?');
    }

    public function test_both_login_and_register_forms_are_present_on_both_pages_for_the_flip_animation(): void
    {
        $login = $this->get('/login');
        $register = $this->get('/register');

        foreach ([$login, $register] as $response) {
            $response->assertSee('name="email"', false);
            $response->assertSee('name="password"', false);
            $response->assertSee('name="name"', false);
            $response->assertSee('name="password_confirmation"', false);
        }
    }
}
