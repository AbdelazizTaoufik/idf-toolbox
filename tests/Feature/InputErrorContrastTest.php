<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InputErrorContrastTest extends TestCase
{
    public function test_error_text_uses_a_lighter_red_in_dark_mode_for_contrast_on_tinted_cards(): void
    {
        // Issue #43: on the login/register card (bg-white/10 over a red hero
        // background), dark:text-red-400 read as red-on-red with poor
        // contrast. A lighter dark:text-red-300 - already used for the
        // adjacent links on the same card - fixes this everywhere the
        // component is used.
        $html = Blade::render('<x-input-error :messages="[\'Fehler\']" />');

        $this->assertStringContainsString('dark:text-red-300', $html);
        $this->assertStringNotContainsString('dark:text-red-400', $html);
    }
}
