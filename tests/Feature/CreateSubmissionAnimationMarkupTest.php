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
}
