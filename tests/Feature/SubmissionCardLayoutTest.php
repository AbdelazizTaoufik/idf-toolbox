<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\MeetingGroup;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubmissionCardLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_submissions_index_renders_cards_not_a_table(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        Submission::create(['title' => 'Kartentest', 'text' => 'x']);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertDontSee('<table', false);
        $response->assertSee('Kartentest');
    }

    public function test_card_shows_mark_toggle_comment_count_and_unread_indicator(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $other = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 'Mit Kommentar', 'text' => 'x']);
        $submission->comments()->create(['user_id' => $other->id, 'body' => 'hi']);
        $uncommented = Submission::create(['title' => 'Ohne Kommentar', 'text' => 'x']);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee(route('admin.submission.mark', $submission), false);
        $response->assertSee(route('admin.submission.comments.index', $submission), false);

        // Verify the rendered comment-count badge value itself, not merely that a "1"
        // substring exists somewhere on the page (it would, via IDs in the route URLs).
        $commentsLinkHtml = $this->extractCommentsLinkMarkup($response->getContent(), $submission);
        $this->assertStringContainsString('>1<', $commentsLinkHtml, 'Expected comment-count badge of "1" inside the commented submission\'s comments link.');

        $uncommentedLinkHtml = $this->extractCommentsLinkMarkup($response->getContent(), $uncommented);
        $this->assertStringContainsString('>0<', $uncommentedLinkHtml, 'Expected comment-count badge of "0" inside the uncommented submission\'s comments link.');
    }

    private function extractCommentsLinkMarkup(string $html, Submission $submission): string
    {
        $url = route('admin.submission.comments.index', $submission);
        $start = strpos($html, 'href="' . $url . '"');
        $this->assertNotFalse($start, "Comments link for submission {$submission->id} not found in response.");
        $end = strpos($html, '</a>', $start);

        return substr($html, $start, $end - $start);
    }

    public function test_cards_carry_a_stable_submission_id_and_list_has_empty_placeholder(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 'x', 'text' => 'x']);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee('data-submission-list', false);
        $response->assertSee('data-submission-id="' . $submission->id . '"', false);
        $response->assertSee('data-submission-empty', false);
    }

    public function test_empty_placeholder_is_hidden_when_submissions_exist(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        Submission::create(['title' => 'x', 'text' => 'x']);

        $html = $this->actingAs($admin)->get('/admin/submissions')->getContent();

        $start = strpos($html, 'data-submission-empty');
        $tagStart = strrpos(substr($html, 0, $start), '<div');
        $tagEnd = strpos($html, '>', $start);
        $this->assertStringContainsString('display: none', substr($html, $tagStart, $tagEnd - $tagStart));
    }

    public function test_empty_placeholder_is_visible_when_no_submissions_exist(): void
    {
        $admin = $this->adminWithSubmissionsAccess();

        $html = $this->actingAs($admin)->get('/admin/submissions')->getContent();

        $start = strpos($html, 'data-submission-empty');
        $tagStart = strrpos(substr($html, 0, $start), '<div');
        $tagEnd = strpos($html, '>', $start);
        $this->assertStringContainsString('display: block', substr($html, $tagStart, $tagEnd - $tagStart));
    }

    public function test_old_session_flash_banner_is_removed(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        Submission::create(['title' => 'x', 'text' => 'x']);

        $html = $this->actingAs($admin)
            ->withSession(['success' => 'Der Beitrag wurde erfolgreich gelöscht.'])
            ->get('/admin/submissions')
            ->getContent();

        $this->assertStringNotContainsString('bg-green-100 dark:bg-green-900 text-green-700', $html);
    }

    public function test_filter_pills_for_marked_and_mine_are_present(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        Submission::create(['title' => 'x', 'text' => 'x']);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee('marked=any', false);
        $response->assertSee('marked=mine', false);
    }

    public function test_search_form_preserves_active_marked_pill_via_hidden_field(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        Submission::create(['title' => 'x', 'text' => 'x']);

        $response = $this->actingAs($admin)->get('/admin/submissions?marked=mine');

        $response->assertOk();
        $response->assertSee('name="marked"', false);
        $response->assertSee('value="mine"', false);
    }

    public function test_marked_card_is_highlighted_without_firing_extra_queries_per_card(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        // At least one submission needs a real meeting group: the card renders
        // $submission->meetingGroup for its group chip, and a null FK short-circuits the
        // BelongsTo without ever querying - which would leave this test blind to a missing
        // meetingGroup eager-load.
        $group = MeetingGroup::create(['name' => 'Redaktion']);
        $markedSubmission = Submission::create(['title' => 'Markiert', 'text' => 'x', 'meeting_group_id' => $group->id]);
        $unmarkedSubmission = Submission::create(['title' => 'Unmarkiert', 'text' => 'x', 'meeting_group_id' => $group->id]);

        $this->actingAs($admin)->post(route('admin.submission.mark', $markedSubmission))->assertRedirect();

        DB::enableQueryLog();
        $response = $this->actingAs($admin)->get('/admin/submissions');
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();

        // "Markierung entfernen" (remove mark) only renders for the card the viewer has marked.
        $response->assertSeeInOrder(['Markiert', 'Markierung entfernen'], false);

        $markButtonTitles = [];
        preg_match_all('/title="(Markieren|Markierung entfernen)"/', $response->getContent(), $markButtonTitles);
        $this->assertSame(['Markierung entfernen', 'Markieren'], $markButtonTitles[1], 'Expected exactly one marked and one unmarked mark-button state.');

        // activeMarks and meetingGroup must both be eager-loaded and reused per card (no N+1):
        // with both eager-loads in place this request fires exactly 8 queries (submissions,
        // counts, max dates, active marks, meeting group of the cards, comment-views, the
        // meeting-group filter list / search-suggestions, auth lookup). Dropping either
        // eager-load adds one query per card — verified by temporarily removing `meetingGroup`
        // from the controller's with([...]) call, which pushes this to 9 and fails here.
        $this->assertLessThanOrEqual(8, $queryCount, "Unexpectedly high query count ({$queryCount}); possible N+1 on activeMarks or meetingGroup.");
    }
}
