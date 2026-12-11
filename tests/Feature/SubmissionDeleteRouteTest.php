<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionDeleteRouteTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_guest_cannot_delete_a_submission(): void
    {
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->delete(route('destroy.submission', $submission))->assertRedirect(route('login'));

        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);
    }

    public function test_non_admin_cannot_delete_a_submission(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($user)->delete(route('destroy.submission', $submission))->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);
    }

    public function test_admin_without_submissions_module_cannot_delete_a_submission(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)->delete(route('destroy.submission', $submission))->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);
    }

    public function test_authorized_admin_can_delete_a_submission(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)->delete(route('destroy.submission', $submission))->assertNoContent();

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
    }

    public function test_delete_route_is_reachable_via_the_modals_method_spoofed_post(): void
    {
        // resources/views/components/modals/delete-item.blade.php submits the form via
        // fetch() with method POST plus the @method('DELETE') hidden field, so the route
        // has to stay reachable through Laravel's method spoofing under the web group.
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)
            ->post(route('destroy.submission', $submission), ['_method' => 'DELETE'])
            ->assertNoContent();

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
    }
}
