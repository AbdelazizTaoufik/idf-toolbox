<?php

namespace Tests\Feature;

use App\Models\MeetingGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_submission_returns_json_success(): void
    {
        $response = $this->postJson(route('store.submission'), [
            'title' => 'Mein Anliegen',
            'text' => 'Beschreibung des Anliegens.',
        ]);

        $response->assertCreated();
        $response->assertJsonStructure(['message']);
        $this->assertDatabaseHas('submissions', ['title' => 'Mein Anliegen']);
    }

    public function test_missing_title_returns_422_with_validation_errors(): void
    {
        $response = $this->postJson(route('store.submission'), [
            'title' => '',
            'text' => 'Beschreibung.',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('title');
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_dangling_meeting_group_id_returns_422_with_validation_errors(): void
    {
        $response = $this->postJson(route('store.submission'), [
            'title' => 'Mein Anliegen',
            'text' => 'Beschreibung.',
            'meeting_group_id' => '00000000-0000-0000-0000-000000000000',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('meeting_group_id');
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_valid_submission_with_existing_meeting_group_succeeds(): void
    {
        $group = MeetingGroup::create(['name' => 'Gruppe A']);

        $response = $this->postJson(route('store.submission'), [
            'title' => 'Mein Anliegen',
            'text' => 'Beschreibung.',
            'meeting_group_id' => $group->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('submissions', ['title' => 'Mein Anliegen', 'meeting_group_id' => $group->id]);
    }

    public function test_non_json_submission_still_redirects_to_the_thank_you_page(): void
    {
        // A plain (non-AJAX) POST - e.g. the browser submitted natively because
        // JS hadn't booted yet, or is disabled - must keep working the way it
        // did before this endpoint learned to return JSON (review finding).
        $response = $this->post(route('store.submission'), [
            'title' => 'Mein Anliegen',
            'text' => 'Beschreibung des Anliegens.',
        ]);

        $response->assertRedirect('submission-response');
        $this->assertDatabaseHas('submissions', ['title' => 'Mein Anliegen']);
    }
}
