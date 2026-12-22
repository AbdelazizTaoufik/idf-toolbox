<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PhotoModalLabelTest extends TestCase
{
    public function test_close_button_has_a_german_screen_reader_label(): void
    {
        // Issue #41: the close button's screen-reader label was the
        // leftover English "Close modal" while the rest of the UI (and the
        // visible "Schließen" button in the same modal) is German.
        $html = Blade::render('<x-modals.photo id="1" title="x" src="x" />');

        $this->assertStringContainsString('Modal schließen', $html);
        $this->assertStringNotContainsString('Close modal', $html);
    }
}
