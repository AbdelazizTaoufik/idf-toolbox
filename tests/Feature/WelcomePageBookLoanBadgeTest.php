<?php

namespace Tests\Feature;

use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageBookLoanBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_open_loan_count_badge_when_the_user_has_borrowed_books()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Buch eins',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);
        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Buch zwei',
            'loan_photo_path' => 'book-loans/b.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $this->assertMatchesRegularExpression('/bg-red-600[^>]*>\s*2\s*</', $response->getContent());
    }

    public function test_badge_uses_a_smaller_offset_on_mobile_to_avoid_viewport_clipping()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Buch eins',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('-top-1.5 -right-1.5 sm:-top-2 sm:-right-2', false);
    }

    public function test_does_not_show_a_badge_when_the_user_has_no_open_loans()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertDontSee('ring-2 ring-white dark:ring-night-950', false);
    }

    public function test_does_not_count_already_returned_loans()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Zurückgegebenes Buch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now()->subDay(),
            'return_photo_path' => 'book-loans/a-return.jpg',
            'returned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertDontSee('ring-2 ring-white dark:ring-night-950', false);
    }

    public function test_guests_see_the_page_without_errors()
    {
        $this->get('/')->assertOk();
    }

    public function test_guests_see_a_clickable_book_loans_tile_instead_of_a_disabled_one()
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('book-loans.index'), false);
        $response->assertDontSee('cursor-not-allowed');
    }

    public function test_guests_are_redirected_to_login_when_opening_book_loans()
    {
        $this->get(route('book-loans.index'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_still_see_the_disabled_tile()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('cursor-not-allowed', false);
    }
}
