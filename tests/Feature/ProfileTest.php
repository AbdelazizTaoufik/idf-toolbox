<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        // The profile-edit modal can be submitted from any page (see
        // ProfileController::update), so it redirects back to the referer
        // rather than to a fixed route.
        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Test User', $user->name);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_avatar_zoom_overlay_is_teleported_and_has_a_close_button(): void
    {
        // Regression test: the navbar's profile-edit modal (<x-modal
        // transition-id="profile-card">) gives its panel Tailwind's
        // `transform` utility for the shared-element morph - even with no
        // translate/scale/rotate actually applied, that alone makes the
        // panel a containing block for `position: fixed` descendants, so
        // the avatar zoom-in's `fixed inset-0` dark backdrop only covered
        // the modal panel's box instead of the full viewport without
        // x-teleport (see docs/design-system.md). It also had no explicit
        // close button, relying on click-anywhere-to-dismiss alone.
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('aria-label="Schließen"', $html);
    }

    public function test_avatar_picker_includes_a_mandatory_crop_dialog(): void
    {
        // Issue #34: picking a new avatar file must never upload the raw
        // original straight away - a crop dialog (1:1, client-compressed via
        // canvas) always gates the file before it reaches the preview/input.
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('x-ref="cropperImage"', $html);
        $this->assertStringContainsString('x-on:click="confirmCrop()"', $html);
        $this->assertStringContainsString('x-on:click="cancelCrop()"', $html);
    }

    public function test_hold_to_delete_hint_is_always_visible_not_only_after_a_failed_attempt(): void
    {
        // Issue #53: the hint explaining the 5-second hold-to-delete gesture
        // was hidden by default (x-show="showHint", starts false) and only
        // appeared after a user had already pressed and released the
        // button early. A first-time user saw no reaction at all.
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('id="hold-to-delete-hint"', $html);
        $this->assertStringNotContainsString('x-show="showHint"', $html);
        $this->assertMatchesRegularExpression(
            '/<p id="hold-to-delete-hint" class="[^"]*">\s*Bitte halte den Button 5 Sekunden lang gedrückt/',
            $html
        );
    }

    public function test_preset_avatar_image_src_binding_avoids_preset_null_requests(): void
    {
        // Issue #51: the hidden preset <img>'s :src was always bound to
        // presetUrl(selectedPreset), which builds "preset-null.svg" (and
        // 404s) whenever selectedPreset is null - the default for every
        // user without a chosen preset - on every single page load (the
        // navbar renders this form's modal globally).
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString(':src="selectedPreset ? presetUrl(selectedPreset) : null"', $html);
    }

    public function test_profile_modal_logout_button_is_labeled_in_german(): void
    {
        // Issue #45: the only way to log out was labeled "Logout", an
        // English leftover in an otherwise consistently German app.
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('Abmelden', $html);
        $this->assertStringNotContainsString('>Logout<', $html);
    }

    public function test_crop_dialog_confirm_button_follows_the_green_primary_action_convention(): void
    {
        // Issue #37: "Übernehmen" is a confirming, non-destructive action and
        // must use the shared green primary-button styling, not the red
        // brand color reserved for danger/destructive actions.
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('bg-green-600', $html);
        $this->assertStringNotContainsString('bg-brand-600 hover:bg-brand-500', $html);
    }
}
