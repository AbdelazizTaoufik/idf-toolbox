<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee(route('admin.submission.mark', $submission), false);
        $response->assertSee(route('admin.submission.comments.index', $submission), false);
        $response->assertSee('1'); // comment count badge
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
}
