<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\SubmissionMark;

class SubmissionMarkController extends Controller
{
    public function toggle(Submission $submission)
    {
        SubmissionMark::toggleFor($submission, auth()->user());
        return back();
    }
}
