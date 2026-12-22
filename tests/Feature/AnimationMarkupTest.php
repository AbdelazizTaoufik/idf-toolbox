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
        // 5 from this page's own 3 overlays (backdrop-only for both the create-loan
        // and return-loan modals' own entrance, since both panels now hand that off to
        // the shared-element morph instead - see book-loans-index.blade.php's
        // data-transition-id/data-transition-shape, same pattern as the profile-edit
        // modal already uses - plus 2 more for the create-loan modal's step-1/step-2
        // slide transition; + 1 for the single-element photo-zoom overlay), plus
        // 2 more from the navbar's shared <x-modal> profile-edit component
        // (backdrop+panel), plus 1 from the navbar's mobile menu (Task 7) - all of
        // which render on every authenticated page via x-layout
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

    public function test_meeting_group_edit_modal_shares_the_create_wizards_input_and_close_button_style(): void
    {
        // Issue #42: the edit form used boxed, bordered inputs and a plain
        // gray close button, while the create wizard right next to it used
        // underline inputs and a circular brand-colored close button -
        // two different UI languages for the exact same fields.
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(\App\Models\AdminModule::where('key', \App\Models\AdminModule::MEETING_GROUPS)->firstOrFail());

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('id="editName"', $html);
        $this->assertStringContainsString('border-0 border-b-2 border-stone-300', $html);
        $this->assertStringNotContainsString('bg-stone-50 dark:bg-night-800 text-stone-900 dark:text-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500', $html);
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

    public function test_fade_slide_in_does_not_leave_a_persistent_transform(): void
    {
        // `animation-fill-mode: both` holds the `to` keyframe's
        // `transform: translateY(0)` forever after the animation ends. Any
        // transform at all - even a no-op identity one - makes the element a
        // new containing block for `position: fixed` descendants (CSS
        // Transforms spec), so a return/photo modal rendered inside a
        // .animate-fade-slide-in card gets trapped inside that card's box
        // instead of covering the viewport (issues #8/#9). `backwards` keeps
        // the pre-delay hidden state (needed for the stagger effect) without
        // leaving anything applied once the animation completes.
        $css = $this->appCss();

        $this->assertMatchesRegularExpression('/animation:\s*fade-slide-in [^;]*\bbackwards\b/', $css);
        $this->assertDoesNotMatchRegularExpression('/animation:\s*fade-slide-in [^;]*\bboth\b/', $css);
    }

    public function test_mobile_menu_uses_alpine_transition(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('mobileMenuOpen', false);
        $response->assertSee('x-transition:enter', false);
        $response->assertSee(':aria-expanded', false);
    }

    public function test_hamburger_button_label_is_german_and_toggles_with_menu_state(): void
    {
        // Issue #58: the sr-only label was a static English "Open main menu"
        // that never updated after the menu opened, even though
        // aria-expanded was already wired correctly.
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee("x-text=\"mobileMenuOpen ? 'Menü schließen' : 'Menü öffnen'\"", false);
        $response->assertDontSee('Open main menu');
    }

    public function test_logout_form_is_not_nested_inside_profile_update_form(): void
    {
        // Regression test for a bug where the Logout <form> was nested inside
        // the profile-update <form> (both render inside the navbar's shared
        // profile-edit modal on every authenticated page). Nested <form>
        // elements are invalid HTML - per the WHATWG "in body" insertion mode,
        // browsers ignore a <form> start tag while one is already open - so
        // the inner Logout form never existed in the real DOM and its button
        // silently submitted the outer profile-update form (PATCH /profile)
        // instead of POST /logout.
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/');
        $response->assertOk();

        $html = $response->getContent();
        $formStart = strpos($html, '<form id="profile-information-form"');
        $this->assertNotFalse($formStart);

        $formEnd = strpos($html, '</form>', $formStart);
        $this->assertNotFalse($formEnd);

        $formBody = substr($html, $formStart, $formEnd - $formStart);

        $this->assertStringNotContainsString(route('logout'), $formBody);
    }

    public function test_card_toss_and_confirm_drop_keyframes_exist_and_are_reduced_motion_guarded(): void
    {
        $css = $this->appCss();

        $this->assertStringContainsString('@keyframes card-toss', $css);
        $this->assertStringContainsString('.animate-card-toss', $css);
        $this->assertStringContainsString('@keyframes confirm-drop', $css);
        $this->assertStringContainsString('.animate-confirm-drop', $css);

        $guardStart = strpos($css, 'prefers-reduced-motion: reduce');
        $this->assertNotFalse($guardStart);
        $guardBlock = substr($css, $guardStart);
        $this->assertStringContainsString('.animate-card-toss', $guardBlock);
        $this->assertStringContainsString('.animate-confirm-drop', $guardBlock);
    }

    public function test_delete_item_modal_no_longer_reloads_the_page(): void
    {
        $html = view('components.modals.delete-item', ['id' => 1])->render();

        $this->assertStringNotContainsString('location.reload()', $html);
        $this->assertStringContainsString('window.removeSubmissionCard', $html);
        $this->assertStringContainsString('window.showToast', $html);
    }

    public function test_remove_submission_card_ignores_bubbled_transitionend_from_descendants(): void
    {
        // Regression test: the submission card contains the delete-confirmation
        // modal (.modal-fade), which Flowbite closes by adding its own `hidden`
        // class synchronously on click - starting a 200ms opacity/visibility
        // transition on that descendant, independently of and before this
        // helper's own 300ms collapse transition. transitionend bubbles, so an
        // unfiltered `{ once: true }` listener on the card could be consumed by
        // the modal's bubbled event instead of the card's own, cutting the
        // collapse short whenever fetch() resolved faster than those 200ms -
        // intermittent by construction. The listener must check the event's
        // target before reacting.
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('if (event.target !== card) return;', $js);
    }

    public function test_remove_submission_card_helper_exists_and_is_reduced_motion_aware(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('window.removeSubmissionCard = function', $js);
        $this->assertStringContainsString('data-submission-id', $js);
        $this->assertStringContainsString('data-submission-empty', $js);
        $this->assertStringContainsString('prefers-reduced-motion', $js);
    }
}
