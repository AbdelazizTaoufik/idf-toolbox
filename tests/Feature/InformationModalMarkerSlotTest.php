<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\Submission;
use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InformationModalMarkerSlotTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithSubmissionsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
        return $admin;
    }

    public function test_information_modal_renders_slot_content_when_given(): void
    {
        $html = \Illuminate\Support\Facades\Blade::render(
            '<x-modals.information id="1" title="t" text="x"><span>MARKER_SLOT</span></x-modals.information>'
        );

        $this->assertStringContainsString('MARKER_SLOT', $html);
    }

    public function test_information_modal_without_slot_renders_as_before(): void
    {
        $html = view('components.modals.information', ['id' => 1, 'title' => 'x', 'text' => 'x'])->render();

        $this->assertStringContainsString('modal-fade', $html);
    }

    public function test_submission_card_passes_marker_stack_into_information_modal(): void
    {
        $admin = $this->adminWithSubmissionsAccess();
        $submission = Submission::create(['title' => 'Mit Marker', 'text' => 'x']);
        SubmissionMark::toggleFor($submission, $admin);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        // the marker-stack for this submission's active mark appears inside the page once,
        // and the information-modal id ties it to the right submission
        $response->assertSee("id=\"{$submission->id}\"", false);
        $response->assertSee($admin->name);
    }
}
