<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\SubmissionMark;
use Illuminate\Http\Request;

class SubmissionMarkController extends Controller
{
    public function toggle(Submission $submission, Request $request)
    {
        SubmissionMark::toggleFor($submission, auth()->user());

        if ($request->expectsJson()) {
            $submission->load('activeMarks.user');

            return response()->json([
                'markSectionHtml' => view('components.submission-mark-section', ['marks' => $submission->activeMarks])->render(),
                'markButtonHtml' => view('components.submission-mark-button', ['submission' => $submission])->render(),
            ]);
        }

        return back();
    }
}
