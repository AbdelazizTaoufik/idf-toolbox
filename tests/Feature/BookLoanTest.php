<?php

namespace Tests\Feature;

use App\Models\BookLoan;
use App\Models\User;
use App\Services\BookTitleOcrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_book_loan_for_the_authenticated_user()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $countBefore = BookLoan::count();

        $response = $this->actingAs($user)->post('/buecher', [
            'title' => 'Ein echtes Buch',
            'note' => 'Testnotiz',
            'photo' => UploadedFile::fake()->image('cover.jpg'),
        ]);

        $response->assertRedirect(route('book-loans.index'));
        $this->assertSame($countBefore + 1, BookLoan::count());
        $this->assertDatabaseHas('book_loans', ['user_id' => $user->id, 'title' => 'Ein echtes Buch']);
    }

    public function test_store_ignores_duplicate_submission_while_previous_request_is_still_in_flight()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $countBefore = BookLoan::count();

        $lock = Cache::lock('book-loan-store:' . $user->id, 10);
        $lock->get();

        try {
            $response = $this->actingAs($user)->post('/buecher', [
                'title' => 'Doppelt geklickt',
                'photo' => UploadedFile::fake()->image('cover.jpg'),
            ]);

            $response->assertRedirect(route('book-loans.index'));
            $this->assertSame($countBefore, BookLoan::count());
        } finally {
            $lock->release();
        }
    }

    public function test_return_marks_the_loan_as_returned()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $loan = BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Zurückzugebendes Buch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->post("/buecher/{$loan->id}/return", [
            'return_photo' => UploadedFile::fake()->image('shelf.jpg'),
        ]);

        $response->assertRedirect(route('book-loans.index'));
        $this->assertTrue($loan->fresh()->isReturned());
    }

    public function test_return_ignores_duplicate_submission_while_previous_request_is_still_in_flight()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $loan = BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Doppelt zurückgegeben',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $lock = Cache::lock('book-loan-return:' . $loan->id, 10);
        $lock->get();

        try {
            $response = $this->actingAs($user)->post("/buecher/{$loan->id}/return", [
                'return_photo' => UploadedFile::fake()->image('shelf.jpg'),
            ]);

            $response->assertRedirect(route('book-loans.index'));
            $this->assertFalse($loan->fresh()->isReturned());
        } finally {
            $lock->release();
        }
    }

    public function test_store_responds_with_json_and_does_not_redirect_for_ajax_requests()
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/buecher', [
            'title' => 'Ein echtes Buch',
            'note' => 'Testnotiz',
            'photo' => UploadedFile::fake()->image('cover.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $loan = BookLoan::where('title', 'Ein echtes Buch')->firstOrFail();
        $response->assertJsonPath('loan.id', $loan->id);
        $response->assertJsonPath('loan.title', 'Ein echtes Buch');
        $response->assertJsonPath('loan.note', 'Testnotiz');
    }

    public function test_return_responds_with_json_and_does_not_redirect_for_ajax_requests()
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $loan = BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Zurückzugebendes Buch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->post("/buecher/{$loan->id}/return", [
            'return_photo' => UploadedFile::fake()->image('shelf.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('loan_id', $loan->id);
        $this->assertTrue($loan->fresh()->isReturned());
    }

    public function test_recognize_title_returns_the_services_best_guess()
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->mock(BookTitleOcrService::class, function ($mock) {
            $mock->shouldReceive('recognize')->once()->andReturn('Der Steppenwolf');
        });

        $response = $this->actingAs($user)->post('/buecher/recognize-title', [
            'photo' => UploadedFile::fake()->image('cover.jpg'),
        ]);

        $response->assertOk();
        $response->assertJson(['title' => 'Der Steppenwolf']);
    }

    public function test_recognize_title_returns_a_null_title_when_nothing_was_recognized()
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->mock(BookTitleOcrService::class, function ($mock) {
            $mock->shouldReceive('recognize')->once()->andReturn(null);
        });

        $response = $this->actingAs($user)->post('/buecher/recognize-title', [
            'photo' => UploadedFile::fake()->image('cover.jpg'),
        ]);

        $response->assertOk();
        $response->assertJson(['title' => null]);
    }

    public function test_recognize_title_requires_authentication()
    {
        $this->post('/buecher/recognize-title', [
            'photo' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertRedirect('/login');
    }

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
