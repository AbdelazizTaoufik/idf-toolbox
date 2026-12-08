<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimationMarkupTest extends TestCase
{
    use RefreshDatabase;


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

    public function test_reduced_motion_guard_zeroes_animation_delay(): void
    {
        $css = $this->appCss();

        // .animate-fade-slide-in uses `animation: ... both`, which applies the
        // `from` keyframe (opacity: 0) for the whole --stagger-delay period.
        // Zeroing animation-duration alone still leaves rows invisible for up
        // to 600ms before popping in - the guard must also zero the delay.
        preg_match('/@media \(prefers-reduced-motion: reduce\) \{(.*)\}\s*\}\s*$/s', $css, $matches);
        $this->assertNotEmpty($matches, 'reduced-motion media block not found');
        $this->assertStringContainsString('animation-delay: 0s', $matches[1]);
    }

    public function test_reduced_motion_guard_covers_overlay_transitions(): void
    {
        $css = $this->appCss();

        preg_match('/@media \(prefers-reduced-motion: reduce\) \{(.*)\}\s*\}\s*$/s', $css, $matches);
        $this->assertNotEmpty($matches, 'reduced-motion media block not found');
        $this->assertStringContainsString('.overlay-fade', $matches[1]);
    }

    public function test_book_loans_index_overlays_have_reduced_motion_marker(): void
    {
        $user = \App\Models\User::factory()->create();
        \App\Models\BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Testbuch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        // 5 from this page's own 3 overlays (create-loan backdrop+panel,
        // return-loan backdrop+panel, photo-zoom single) + 2 more from the
        // navbar's shared <x-modal> profile-edit instance (backdrop+panel),
        // which renders on every authenticated page via x-layout
        $this->assertSame(7, substr_count($response->getContent(), 'overlay-fade'));
    }

    public function test_shared_modal_component_has_reduced_motion_marker(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // backdrop + panel of the navbar's profile-edit <x-modal> instance
        $this->assertGreaterThanOrEqual(2, substr_count($response->getContent(), 'overlay-fade'));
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

    public function test_admin_users_table_rows_have_stagger_animation(): void
    {
        \App\Models\User::factory()->count(3)->create();
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::USERS)->firstOrFail());

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertSee('animate-fade-slide-in', false);
        $response->assertSee('--stagger-delay', false);
    }

    public function test_book_loans_index_cards_have_stagger_animation(): void
    {
        $user = \App\Models\User::factory()->create();
        \App\Models\BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Testbuch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        $response->assertSee('animate-fade-slide-in', false);
    }

    public function test_book_loans_index_overlays_have_transitions(): void
    {
        // the return-loan modal and photo-zoom overlay only render per loan card,
        // inside @forelse($bookLoans as $loan) - a user with no loans would only
        // ever produce the page-level create-loan modal's transition block
        $user = \App\Models\User::factory()->create();
        \App\Models\BookLoan::create([
            'user_id' => $user->id,
            'title' => 'Testbuch',
            'loan_photo_path' => 'book-loans/a.jpg',
            'loaned_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/buecher');

        $response->assertOk();
        // 5 from this page's own 3 overlays (backdrop+panel for create-loan and
        // return-loan modals = 4, + 1 for the single-element photo-zoom overlay),
        // plus 2 more from the navbar's shared <x-modal> profile-edit component
        // (backdrop+panel), plus 1 from the navbar's mobile menu (Task 7) -
        // all of which render on every authenticated page via x-layout
        $this->assertSame(8, substr_count($response->getContent(), 'x-transition:enter='));
    }

    public function test_flowbite_modals_have_fade_treatment(): void
    {
        $this->assertStringContainsString('modal-fade', view('components.modals.delete-item', ['id' => 1])->render());
        // photo.blade.php reads $slot (a component-slot object), which only
        // exists via real <x-...> tag resolution, not the plain view() helper
        $this->assertStringContainsString('modal-fade', \Illuminate\Support\Facades\Blade::render('<x-modals.photo id="1" title="x" src="x" />'));
        $this->assertStringContainsString('modal-fade', view('components.modals.information', ['id' => 1, 'title' => 'x', 'text' => 'x'])->render());
    }

    public function test_meeting_group_edit_modal_uses_shared_modal_component(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::MEETING_GROUPS)->firstOrFail());
        \App\Models\MeetingGroup::create(['name' => 'Test Gruppe']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        // this button sits in a plain onclick="" attribute, outside any Alpine
        // scope, so it dispatches via vanilla CustomEvent rather than Alpine's
        // $dispatch() magic (which isn't reachable there)
        $response->assertSee("new CustomEvent('open-modal', { detail: 'meeting-group-edit'", false);
        $response->assertDontSee('data-modal-target="editModal"', false);
    }

    public function test_edit_buttons_carry_each_rows_own_data(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::MEETING_GROUPS)->firstOrFail());
        $a = \App\Models\MeetingGroup::create(['name' => 'Gruppe A', 'weekday' => 'monday']);
        $b = \App\Models\MeetingGroup::create(['name' => 'Gruppe B', 'weekday' => 'friday']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $response->assertSee("editGroup('{$a->id}', 'Gruppe A'", false);
        $response->assertSee("editGroup('{$b->id}', 'Gruppe B'", false);
    }

    public function test_mobile_menu_uses_alpine_transition(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('mobileMenuOpen', false);
        $response->assertSee('x-transition:enter', false);
        $response->assertSee(':aria-expanded', false);
    }

    public function test_mobile_menu_has_no_fouc(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        // Alpine boots after the page paints (deferred @vite module script),
        // so without a server-rendered display:none the expanded menu panel
        // would flash open on every load before Alpine hides it
        $this->assertMatchesRegularExpression(
            '/id="mobile-menu"[^>]*style="display: none;"/',
            $response->getContent()
        );
        // same FOUC concern for the aria-expanded state: a static fallback
        // keeps the attribute correct (collapsed) before Alpine initializes
        $this->assertMatchesRegularExpression(
            '/id="mobile-menu-button"[\s\S]{0,400}aria-expanded="false"/',
            $response->getContent()
        );
    }

    public function test_trigger_buttons_start_hidden_when_modal_auto_opens(): void
    {
        $user = \App\Models\User::factory()->create();

        // mirrors profile-edit.blade.php's own :show condition - when the
        // modal auto-opens server-side (e.g. after a redirect with
        // validation errors, or a successful update), the trigger buttons
        // must start already hidden, or the avatar+name would render twice
        // (once in the visible button, once in the already-open modal)
        $response = $this->actingAs($user)
            ->withSession(['status' => 'profile-updated'])
            ->get('/');

        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), "x-data=\"{ open: true }\""));
    }

    public function test_navbar_has_view_transition_anchors(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // both desktop and mobile trigger buttons call the morph helper
        $this->assertSame(2, substr_count($response->getContent(), 'openProfileModalMorph'));
    }

    public function test_profile_modal_close_button_uses_morph_close(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('closeProfileModalMorph', false);
    }

    public function test_profile_modal_has_view_transition_anchors(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // 2 on the navbar buttons + 1 inside the modal each
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-avatar"'));
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-name"'));
    }
}
