<?php

namespace Tests\Feature;

use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookLoanCardConfirmDialogTest extends TestCase
{
    use RefreshDatabase;

    public function test_discard_confirmation_uses_the_styled_confirm_dialog_not_native_confirm(): void
    {
        // Issue #59: aborting the return-photo step used the native,
        // unstyled window.confirm() instead of the app's own
        // <x-confirm-dialog> (window.confirmDialog()), breaking visual
        // consistency with the rest of the app's confirmations.
        $user = User::factory()->create(['email_verified_at' => now()]);
        $loan = BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Ein Buch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString("await window.confirmDialog('Eingaben verwerfen?')", $html);
        $this->assertStringNotContainsString("confirm('Eingaben verwerfen?')", $html);
    }
}
