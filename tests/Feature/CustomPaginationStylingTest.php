<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomPaginationStylingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_page_is_more_prominent_than_inactive_pages_with_a_dark_mode_variant(): void
    {
        // Issue #60: the active page used the darker brand-800 with no
        // dark: variant (nearly invisible in dark mode), while inactive
        // pages used the brighter brand-500/wine-500 - the opposite of
        // what users expect (current page should stand out most).
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::USERS)->firstOrFail());
        User::factory()->count(15)->create();

        $response = $this->actingAs($admin)->get('/admin/users?per_page=10');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('bg-brand-500 dark:bg-wine-500 rounded-2xl ring-2', $html);
        $this->assertStringNotContainsString('bg-brand-800', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
    }
}
