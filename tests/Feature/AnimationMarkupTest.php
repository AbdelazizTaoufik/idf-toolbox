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

    public function test_navbar_has_view_transition_anchors(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        // both desktop and mobile trigger buttons call the morph helper
        $this->assertSame(2, substr_count($response->getContent(), 'openProfileModalMorph'));
        // 2 on the navbar buttons + 1 inside the modal itself (added in Step 6) = 3
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-avatar"'));
        $this->assertSame(3, substr_count($response->getContent(), 'data-vt="profile-name"'));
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
