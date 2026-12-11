<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionsRequesst;
use App\Models\MeetingGroup;
use App\Models\Submission;
use App\Models\SubmissionCommentView;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function store(StoreSubmissionsRequesst $request)
    {
        Submission::create([
            'title' => $request->title,
            'text' => $request->text,
            'meeting_group_id' => $request->meeting_group_id
        ]);

        return redirect('submission-response');
    }

    public function destroy(Submission $submission)
    {
        $submission->delete();

        return response(null, 204);
    } 

    public function getCreateSubmissionView()
    {
        $meetingGroups = MeetingGroup::orderBy('name')->get();
        return view('create-submission', compact('meetingGroups'));
    }

    public function getAdminSubmissionView(Request $request)
    {
        $query = Submission::query();

        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', $searchTerm)
                ->orWhere('text', 'like', $searchTerm);
            });
        }

        if ($request->has('meeting_group_id') && !empty($request->meeting_group_id)) {
            if ($request->meeting_group_id === 'none') {
                $query->whereNull('meeting_group_id');
            } else {
                $query->where('meeting_group_id', $request->meeting_group_id);
            }
        }

        if ($request->input('marked') === 'any') {
            $query->whereHas('activeMarks');
        } elseif ($request->input('marked') === 'mine') {
            $query->whereHas('activeMarks', fn ($q) => $q->where('user_id', auth()->id()));
        }

        $query->with('activeMarks.user')->withCount('comments')->withMax('comments', 'created_at');

        $submissions = $query->orderBy('created_at', 'desc')->paginate(10);
        $meetingGroups = MeetingGroup::orderBy('name')->get();

        $lastViewedMap = SubmissionCommentView::where('user_id', auth()->id())
            ->whereIn('submission_id', $submissions->pluck('id'))
            ->pluck('viewed_at', 'submission_id');

        // Get search suggestions from filtered query (clone to avoid pagination effects)
        $suggestionQuery = Submission::query();
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = '%' . $request->search . '%';
            $suggestionQuery->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', $searchTerm)
                ->orWhere('text', 'like', $searchTerm);
            });
        }
        if ($request->has('meeting_group_id') && !empty($request->meeting_group_id)) {
            if ($request->meeting_group_id === 'none') {
                $suggestionQuery->whereNull('meeting_group_id');
            } else {
                $suggestionQuery->where('meeting_group_id', $request->meeting_group_id);
            }
        }
        if ($request->input('marked') === 'any') {
            $suggestionQuery->whereHas('activeMarks');
        } elseif ($request->input('marked') === 'mine') {
            $suggestionQuery->whereHas('activeMarks', fn ($q) => $q->where('user_id', auth()->id()));
        }
        $searchSuggestions = $suggestionQuery->orderBy('title')->pluck('title')->unique();

        return view('admin.submission', compact('submissions', 'meetingGroups', 'searchSuggestions', 'lastViewedMap'));
    }
}
