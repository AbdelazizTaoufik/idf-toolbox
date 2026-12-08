<?php

namespace Tests\Feature;

use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookLoanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_page_renders_lend_button_and_photo_instruction()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $response->assertSee('Buch ausleihen');
        $response->assertSee('Vorderseite (Cover)', false);
    }

    public function test_title_suggestions_requires_authentication()
    {
        $this->get('/buecher/titles?q=Herr')->assertRedirect('/login');
    }

    public function test_title_suggestions_matches_case_insensitively_across_all_users()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        BookLoan::create([
            'user_id' => $otherUser->id,
            'title' => 'Der Herr der Ringe',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);
        BookLoan::create([
            'user_id' => $otherUser->id,
            'title' => 'Die unendliche Geschichte',
            'loan_photo_path' => 'book-loans/b.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher/titles?q=herr');

        $response->assertOk();
        $response->assertJson(['Der Herr der Ringe']);
    }

    public function test_title_suggestions_are_distinct()
    {
        $user = User::factory()->create();

        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Mehrfach ausgeliehen',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now()->subDays(2),
            'return_photo_path' => 'book-loans/a-return.jpg',
            'returned_at' => now()->subDay(),
        ]);
        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Mehrfach ausgeliehen',
            'loan_photo_path' => 'book-loans/c.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher/titles?q=Mehrfach');

        $response->assertOk();
        $response->assertJson(['Mehrfach ausgeliehen']);
    }

    public function test_title_suggestions_returns_empty_array_for_blank_query()
    {
        $user = User::factory()->create();

        BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Irgendein Buch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher/titles?q=');

        $response->assertOk();
        $response->assertJson([]);
    }
}
