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
        // (backdrop+panel), which renders on every authenticated page via x-layout
        $this->assertSame(7, substr_count($response->getContent(), 'x-transition:enter='));
    }

    public function test_flowbite_modals_have_fade_treatment(): void
    {
        $this->assertStringContainsString('modal-fade', view('components.modals.delete-item', ['id' => 1])->render());
        // photo.blade.php reads $slot (a component-slot object), which only
        // exists via real <x-...> tag resolution, not the plain view() helper
        $this->assertStringContainsString('modal-fade', \Illuminate\Support\Facades\Blade::render('<x-modals.photo id="1" title="x" src="x" />'));
        $this->assertStringContainsString('modal-fade', view('components.modals.information', ['id' => 1, 'title' => 'x', 'text' => 'x'])->render());
    }
}
