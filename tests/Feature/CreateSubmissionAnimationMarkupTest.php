<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSubmissionAnimationMarkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_has_toss_class_binding_confirm_box_and_live_region(): void
    {
        $html = $this->get('/create-submission')->assertOk()->getContent();

        $this->assertStringContainsString("'animate-card-toss': leaving", $html);
        $this->assertStringContainsString('animate-confirm-drop', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
    }

    public function test_redirect_target_is_the_homepage_url(): void
    {
        // route('welcome') is a Blade/PHP call compiled to a literal URL in the
        // rendered HTML, so assert against that resolved URL, not the call itself.
        $html = $this->get('/create-submission')->assertOk()->getContent();

        $this->assertStringContainsString("window.location.href = '" . route('welcome') . "'", $html);
    }

    public function test_departing_card_stays_in_layout_instead_of_being_removed(): void
    {
        // x-show toggles display:none, which collapses the card's box and
        // yanks the absolutely-centered confirmation out of place mid-drop
        // (review finding). The card must only become visually/a11y hidden
        // (`invisible`), never removed from layout, once its toss finishes.
        $html = $this->get('/create-submission')->assertOk()->getContent();

        $this->assertStringContainsString("'invisible': cardGone", $html);
        $this->assertStringNotContainsString('x-show="!cardGone"', $html);
    }

    public function test_generic_error_message_is_announced_as_an_alert(): void
    {
        $html = $this->get('/create-submission')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<p[^>]*x-text="genericError"[^>]*role="alert"[^>]*><\/p>/',
            $html
        );
    }
}
