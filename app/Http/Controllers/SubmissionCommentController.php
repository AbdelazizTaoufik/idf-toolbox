<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\SubmissionCommentView;
use Illuminate\Http\Request;

class SubmissionCommentController extends Controller
{
    public function index(Submission $submission)
    {
        $previousViewedAt = SubmissionCommentView::markViewed($submission, auth()->user());
        $comments = $submission->comments()->with('user')->get();

        return view('admin.submission-comments', compact('submission', 'comments', 'previousViewedAt'));
    }

    public function store(Request $request, Submission $submission)
    {
        $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $submission->comments()->create([
            'user_id' => auth()->id(),
            'body' => $request->body,
        ]);

        return redirect()->route('admin.submission.comments.index', $submission);
    }

    public function destroy(Submission $submission, SubmissionComment $comment)
    {
        abort_if($comment->submission_id !== $submission->id, 404);

        // Reaching this action already requires admin + the submissions
        // module (see routes/web.php), the same access level that lets an
        // admin manage every other record in the admin area - comments are
        // no longer restricted to only the admin who wrote them (issue #54).
        $comment->delete();

        return redirect()->route('admin.submission.comments.index', $submission);
    }
}
