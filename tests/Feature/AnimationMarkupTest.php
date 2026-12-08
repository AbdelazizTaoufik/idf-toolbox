<?php

namespace Tests\Feature;

use Tests\TestCase;

class AnimationMarkupTest extends TestCase
{
    private function appCss(): string
    {
        return file_get_contents(resource_path('css/app.css'));
    }

    public function test_fade_slide_in_keyframe_and_stagger_delay_exist(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('@keyframes fade-slide-in', $css);
        $this->assertStringContainsString('.animate-fade-slide-in', $css);
        $this->assertStringContainsString('--stagger-delay', $css);
    }

    public function test_modal_fade_utility_exists(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('.modal-fade.hidden', $css);
        $this->assertStringContainsString('.modal-fade:not(.hidden)', $css);
    }

    public function test_reduced_motion_guard_exists(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }

    public function test_delete_item_modal_close_button_has_transition(): void
    {
        $html = view('components.modals.delete-item', ['id' => 1])->render();

        // every hover: class on the close (X) button must be paired with `transition` in the same
        // class attribute - order-independent (lookaheads), since class order isn't meaningful
        $this->assertMatchesRegularExpression('/class="(?=[^"]*transition)(?=[^"]*hover:text-stone-900)[^"]*"/', $html);
    }

    public function test_legal_pages_links_have_transition(): void
    {
        // scoped to the mailto/external links specifically (hover:underline is
        // unique to them - the shared layout doesn't use it elsewhere), since
        // the layout's navbar already contains the word "transition" and would
        // make an unscoped assertSee('transition') pass regardless of these links
        $datenschutz = $this->get('/datenschutz')->assertOk()->getContent();
        $impressum = $this->get('/impressum')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/class="(?=[^"]*transition)(?=[^"]*hover:underline)[^"]*"/', $datenschutz);
        $this->assertMatchesRegularExpression('/class="(?=[^"]*transition)(?=[^"]*hover:underline)[^"]*"/', $impressum);
    }
}
