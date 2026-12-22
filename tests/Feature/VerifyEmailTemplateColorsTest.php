<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class VerifyEmailTemplateColorsTest extends TestCase
{
    public function test_verify_email_template_uses_the_apps_brand_red_palette(): void
    {
        // Issue #46: the email used a self-contained brown/terracotta color
        // world (#432018, #5a2a1d, #ac4f3a) unrelated to the app's vivid red
        // brand color (brand-500/#ef4444 family), looking like a different
        // brand entirely. It now reuses the same red palette
        // (brand-600/#dc2626, brand-700/#b91c1c) as the rest of the app.
        $user = User::factory()->make(['name' => 'Test Nutzer']);

        $html = view('emails.verify-email', ['url' => 'https://example.test/verify', 'user' => $user])->render();

        $this->assertStringContainsString('#dc2626', $html);
        $this->assertStringContainsString('#b91c1c', $html);
        $this->assertStringNotContainsString('#432018', $html);
        $this->assertStringNotContainsString('#5a2a1d', $html);
        $this->assertStringNotContainsString('#ac4f3a', $html);
        $this->assertStringNotContainsString('#fbf1ef', $html);
    }
}
