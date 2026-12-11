<?php

namespace Tests\Unit;

use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\SubmissionCommentView;
use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionCollaborationModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_for_creates_new_row_on_each_mark_cycle(): void
    {
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $user = User::factory()->create();

        $this->assertTrue(SubmissionMark::toggleFor($submission, $user));
        $this->assertTrue($submission->isMarkedBy($user));

        $this->assertFalse(SubmissionMark::toggleFor($submission, $user));
        $this->assertFalse($submission->fresh()->isMarkedBy($user));

        $this->assertTrue(SubmissionMark::toggleFor($submission, $user));
        $this->assertSame(2, SubmissionMark::where('submission_id', $submission->id)->count());
    }

    public function test_mark_viewed_returns_previous_timestamp_and_updates_it(): void
    {
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $user = User::factory()->create();

        $first = SubmissionCommentView::markViewed($submission, $user);
        $this->assertNull($first);

        $second = SubmissionCommentView::markViewed($submission, $user);
        $this->assertNotNull($second);
    }

    public function test_deleting_submission_cascades_marks_and_comments(): void
    {
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $user = User::factory()->create();
        SubmissionMark::toggleFor($submission, $user);
        $submission->comments()->create(['user_id' => $user->id, 'body' => 'hi']);

        $submission->delete();

        $this->assertSame(0, SubmissionMark::count());
        $this->assertSame(0, SubmissionComment::count());
    }

    public function test_deleting_user_nulls_mark_and_comment_attribution_without_cascading(): void
    {
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $user = User::factory()->create();
        SubmissionMark::toggleFor($submission, $user);
        $comment = $submission->comments()->create(['user_id' => $user->id, 'body' => 'hi']);

        $user->delete();

        $this->assertSame(1, SubmissionMark::count());
        $this->assertNull(SubmissionMark::first()->user_id);
        $this->assertNull($comment->fresh()->user_id);
    }
}
