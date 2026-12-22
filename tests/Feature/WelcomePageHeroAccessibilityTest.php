<?php

namespace Tests\Feature;

use Tests\TestCase;

class WelcomePageHeroAccessibilityTest extends TestCase
{
    public function test_hero_heading_and_subtitle_expose_the_hooks_the_reveal_script_needs(): void
    {
        // Issue #50: resources/js/hero-text-reveal.js sets aria-label on
        // these elements and aria-hidden on the per-character/per-word
        // wrapper it builds at runtime. This guards the data-* hooks the
        // script relies on to find and label them (the resulting DOM
        // mutation itself is client-side only - no JS test runner exists
        // in this repo - and was verified with `vite build` + a compiled
        // output grep for "aria-hidden").
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-hero-heading', false);
        $response->assertSee('data-hero-subtitle', false);
        $response->assertSee('data-reveal-lines=', false);
    }
}
