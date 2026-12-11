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
        // The marking user is deliberately NOT the viewer: the navbar prints the logged-in
        // user's name twice, which would blur the marker-stack occurrence count below.
        $marker = User::factory()->create(['name' => 'Marker Markiererin']);
        $submission = Submission::create(['title' => 'Mit Marker', 'text' => 'x']);
        SubmissionMark::toggleFor($submission, $marker);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $content = $response->getContent();

        // The information modal for this submission must exist (its wrapper id is the
        // submission id) ...
        $this->assertStringContainsString("id=\"{$submission->id}\"", $content);

        // ... and the marker-stack must be rendered TWICE for this one active mark:
        // once in the always-visible card body, once inside the information modal's slot.
        // A count of 1 means one of the two <x-marker-stack> instances was dropped —
        // exactly the regression this test guards.
        $this->assertSame(
            2,
            substr_count($content, $marker->name),
            'Expected the marking user to appear twice: once in the card-body marker-stack '
            .'and once in the information-modal slot.'
        );

        // And one of those occurrences has to be inside the modal wrapper, not both in the card.
        $modalStart = strpos($content, "id=\"{$submission->id}\"");
        $this->assertStringContainsString(
            $marker->name,
            substr($content, $modalStart),
            'Expected the marker-stack to be rendered inside the information modal.'
        );
    }
}
