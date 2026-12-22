<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToastComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_toast_component_is_mounted_in_layout(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('toast:show.window', $html);
    }

    public function test_toast_markup_has_status_role_and_live_region(): void
    {
        $html = view('components.toast')->render();
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
    }

    public function test_show_toast_helper_exists_in_app_js(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('window.showToast = function', $js);
        $this->assertStringContainsString("new CustomEvent('toast:show'", $js);
    }
}
