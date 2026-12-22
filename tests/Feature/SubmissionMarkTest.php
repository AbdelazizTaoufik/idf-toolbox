<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionMarkTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_toggling_mark_sets_and_unsets_it(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertRedirect();
        $this->assertTrue($submission->fresh()->isMarkedBy($admin));

        $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertRedirect();
        $this->assertFalse($submission->fresh()->isMarkedBy($admin));
    }

    public function test_mark_toggle_requires_submissions_module_access(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertForbidden();
    }

    public function test_mark_toggle_requires_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($user)->post(route('admin.submission.mark', $submission))->assertForbidden();
        // non-admins are denied by the `admin` middleware, never reach the toggle
        $this->assertFalse($submission->fresh()->isMarkedBy($user));
    }

    public function test_ajax_toggle_returns_json_fragments_instead_of_redirecting(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.submission.mark', $submission));

        $response->assertOk();
        $response->assertJsonStructure(['markSectionHtml', 'markButtonHtml']);
        $this->assertStringContainsString('Markiert von:', $response->json('markSectionHtml'));
        $this->assertStringContainsString('Markierung entfernen', $response->json('markButtonHtml'));
    }

    public function test_ajax_untoggle_returns_an_empty_mark_section(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        SubmissionMark::toggleFor($submission, $admin);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.submission.mark', $submission));

        $response->assertOk();
        $this->assertSame('', trim($response->json('markSectionHtml')));
        $this->assertStringContainsString('title="Markieren"', $response->json('markButtonHtml'));
    }
}
