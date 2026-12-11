<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionFilterTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_marked_any_filter_shows_only_submissions_with_active_mark(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $other = User::factory()->create();
        $marked = Submission::create(['title' => 'Markiert', 'text' => 'x']);
        $unmarked = Submission::create(['title' => 'Unmarkiert', 'text' => 'x']);
        SubmissionMark::toggleFor($marked, $other);

        $response = $this->actingAs($admin)->get('/admin/submissions?marked=any');

        $response->assertOk()->assertSee('Markiert')->assertDontSee('Unmarkiert');
    }

    public function test_marked_mine_filter_shows_only_own_marks(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $other = User::factory()->create();
        $mine = Submission::create(['title' => 'Meine', 'text' => 'x']);
        $theirs = Submission::create(['title' => 'Fremde', 'text' => 'x']);
        SubmissionMark::toggleFor($mine, $admin);
        SubmissionMark::toggleFor($theirs, $other);

        $response = $this->actingAs($admin)->get('/admin/submissions?marked=mine');

        $response->assertOk()->assertSee('Meine')->assertDontSee('Fremde');
    }

}
