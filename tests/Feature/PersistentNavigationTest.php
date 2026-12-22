<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersistentNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_links_to_all_main_areas_from_any_page(): void
    {
        // Issue #47: the only navigation was the logo (back to start) - no
        // way to reach Kummerkasten/Wochenplan/Bücher-Ausleihe from a deep
        // page like /buecher without going back to "/" first.
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $response->assertSee('href="'.route('create.submission.view').'"', false);
        $response->assertSee('href="'.route('schedule.index').'"', false);
        $response->assertSee('href="'.route('book-loans.index').'"', false);
    }

    public function test_navbar_highlights_the_active_page(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('schedule.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('schedule.index'), '/').'"\s+class="[^"]*bg-red-500[^"]*"/',
            $html
        );
    }

    public function test_navbar_only_shows_admin_link_to_admins(): void
    {
        // Checked on /buecher (not "/") so the assertion is only about the
        // navbar link, not the unrelated "Admin-Bereich" start-page card.
        $user = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::USERS)->firstOrFail());

        $this->actingAs($user)->get('/buecher')->assertDontSee('Admin-Bereich');
        $this->actingAs($admin)->get('/buecher')->assertSee('Admin-Bereich');
    }

    public function test_navbar_links_are_also_in_the_mobile_menu(): void
    {
        // /buecher has no Wochenplan card of its own (unlike "/"), so both
        // occurrences of the link can only come from the desktop nav and
        // the mobile menu.
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'href="'.route('schedule.index').'"'));
    }
}
