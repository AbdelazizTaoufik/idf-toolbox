<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionCommentTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_index_shows_comments_chronologically_with_date_and_time(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Erster Kommentar', 'created_at' => '2026-12-01 09:00:00']);
        $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Zweiter Kommentar', 'created_at' => '2026-12-02 10:30:00']);

        $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));

        $response->assertOk();
        $response->assertSeeInOrder(['Erster Kommentar', 'Zweiter Kommentar']);
        $response->assertSee('02.12.2026');
        $response->assertSee('10:30');
    }

    public function test_store_creates_comment_as_current_user(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)
            ->post(route('admin.submission.comments.store', $submission), ['body' => 'Neuer Kommentar'])
            ->assertRedirect(route('admin.submission.comments.index', $submission));

        $this->assertDatabaseHas('submission_comments', [
            'submission_id' => $submission->id,
            'user_id' => $admin->id,
            'body' => 'Neuer Kommentar',
        ]);
    }

    public function test_only_author_can_delete_own_comment(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $otherAdmin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $comment = $submission->comments()->create(['user_id' => $admin->id, 'body' => 'x']);

        $this->actingAs($otherAdmin)
            ->delete(route('admin.submission.comments.destroy', [$submission, $comment]))
            ->assertForbidden();
        $this->assertNotNull($comment->fresh());

        $this->actingAs($admin)
            ->delete(route('admin.submission.comments.destroy', [$submission, $comment]))
            ->assertRedirect();
        $this->assertNull($comment->fresh());
    }

    public function test_comment_routes_require_submissions_module_access(): void
    {
        $admin = User::factory()->create(['is_admin' => true]); // admin, but no 'submissions' module
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.submission.comments.store', $submission), ['body' => 'x'])->assertForbidden();
    }

    public function test_comment_of_a_deleted_author_renders_the_shared_avatar_fallback(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $author = User::factory()->create();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $submission->comments()->create(['user_id' => $author->id, 'body' => 'Verwaister Kommentar']);

        $author->delete(); // nullOnDelete leaves the comment with user_id = null

        $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));

        $response->assertOk();
        $response->assertSee('Verwaister Kommentar');
        $response->assertSee('Ehemaliger Nutzer');
        // rendered through the shared <x-avatar> component (same fallback-object pattern as
        // marker-stack), not a hand-copied duplicate of its internals
        $response->assertSee('inline-flex items-center justify-center rounded-full bg-stone-200 dark:bg-night-700 overflow-hidden shrink-0', false);
    }

    public function test_comment_input_is_pinned_to_the_bottom_of_the_viewport(): void
    {
        // Spec: "Eingabefeld unten fixiert, direkt über der Tastatur" - one of the two
        // reasons the comment thread is a full page instead of a modal.
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);

        $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));

        $response->assertOk();
        // `fixed` (not `sticky`) so the input pins to the viewport bottom even on a short
        // thread - `sticky` only pins within its own parent's box, which on a short thread
        // ends above the viewport bottom. The inner wrapper must carry an opaque
        // page-coloured background so scrolled comments don't show through it.
        $response->assertSeeInOrder([
            'fixed inset-x-0 bottom-0',
            'bg-stone-50 dark:bg-night-950',
            route('admin.submission.comments.store', $submission),
        ], false);
    }

    public function test_unread_divider_marks_comments_created_after_previous_visit(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 't', 'text' => 'x']);
        $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Alt', 'created_at' => now()->subDay()]);

        // first visit: nothing is "new" yet, but it records a viewed_at
        $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission))->assertOk();

        $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Neu seit letztem Besuch']);

        $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));
        $response->assertOk();
        $response->assertSeeInOrder(['Alt', 'Neue Kommentare', 'Neu seit letztem Besuch']);
    }
}
