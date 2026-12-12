<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\MeetingGroup;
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

    public function test_marked_none_filter_shows_only_submissions_without_active_mark(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $other = User::factory()->create();
        // titles deliberately avoid the substring "Markiert" - it's always present
        // on the page via the filter pill labels themselves ("Markiert", "Meine
        // Markierungen", "Ohne Markierung"), which would make assertDontSee('Markiert')
        // pass/fail for the wrong reason regardless of the filter's actual behavior.
        $hasMark = Submission::create(['title' => 'Hat eine Flagge', 'text' => 'x']);
        $noMark = Submission::create(['title' => 'Ganz ohne Flagge', 'text' => 'x']);
        SubmissionMark::toggleFor($hasMark, $other);

        $response = $this->actingAs($admin)->get('/admin/submissions?marked=none');

        $response->assertOk()->assertSee('Ganz ohne Flagge')->assertDontSee('Hat eine Flagge');
    }

    public function test_search_meeting_group_and_marked_filters_combine_with_and(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $redaktion = MeetingGroup::create(['name' => 'Redaktion']);
        $technik = MeetingGroup::create(['name' => 'Technik']);

        // matches all three filters: title contains "Protokoll", group Redaktion, marked by me
        $match = Submission::create(['title' => 'Protokoll Treffer', 'text' => 'x', 'meeting_group_id' => $redaktion->id]);
        // right search term + right group, but nobody marked it
        $unmarked = Submission::create(['title' => 'Protokoll ohne Markierung', 'text' => 'x', 'meeting_group_id' => $redaktion->id]);
        // right search term + marked by me, but the wrong group
        $wrongGroup = Submission::create(['title' => 'Protokoll falsche Gruppe', 'text' => 'x', 'meeting_group_id' => $technik->id]);
        // right group + marked by me, but the title doesn't match the search term
        $wrongTitle = Submission::create(['title' => 'Notiz richtige Gruppe', 'text' => 'x', 'meeting_group_id' => $redaktion->id]);

        SubmissionMark::toggleFor($match, $admin);
        SubmissionMark::toggleFor($wrongGroup, $admin);
        SubmissionMark::toggleFor($wrongTitle, $admin);

        $response = $this->actingAs($admin)->get(
            '/admin/submissions?search=Protokoll&meeting_group_id='.$redaktion->id.'&marked=mine'
        );

        $response->assertOk();
        $response->assertSee($match->title);
        $response->assertDontSee($unmarked->title);
        $response->assertDontSee($wrongGroup->title);
        $response->assertDontSee($wrongTitle->title);
    }
}
