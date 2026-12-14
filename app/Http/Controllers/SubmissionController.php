<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubmissionsRequesst;
use App\Models\MeetingGroup;
use App\Models\Submission;
use App\Models\SubmissionCommentView;
use Illuminate\Database\Eloquent\Builder;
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

        return $request->expectsJson()
            ? response()->json(['message' => 'Dein Beitrag wurde übermittelt.'], 201)
            : redirect('submission-response');
    }

    public function destroy(Submission $submission)
    {
        $submission->delete();

        session()->flash('success', 'Der Beitrag wurde erfolgreich gelöscht.');

        return response(null, 204);
    }

    public function getCreateSubmissionView()
    {
        $meetingGroups = MeetingGroup::orderBy('name')->get();
        return view('create-submission', compact('meetingGroups'));
    }

    /**
     * Apply the admin submission list's search / meeting-group / marked filters.
     *
     * Used for both the paginated list query and the search-suggestion query, so the
     * suggestions always stay in sync with what the list actually shows.
     */
    private function applySubmissionFilters(Builder $query, Request $request): void
    {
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
        } elseif ($request->input('marked') === 'none') {
            $query->whereDoesntHave('activeMarks');
        }
    }

    public function getAdminSubmissionView(Request $request)
    {
        $query = Submission::query();

        $this->applySubmissionFilters($query, $request);

        // meetingGroup is eager-loaded because every card renders its group chip.
        $query->with(['activeMarks.user', 'meetingGroup'])->withCount('comments')->withMax('comments', 'created_at');

        $submissions = $query->orderBy('created_at', 'desc')->paginate(10);
        $meetingGroups = MeetingGroup::orderBy('name')->get();

        $lastViewedMap = SubmissionCommentView::where('user_id', auth()->id())
            ->whereIn('submission_id', $submissions->pluck('id'))
            ->pluck('viewed_at', 'submission_id');

        // Get search suggestions from a separately filtered query (not the paginated one,
        // to avoid pagination effects)
        $suggestionQuery = Submission::query();
        $this->applySubmissionFilters($suggestionQuery, $request);
        $searchSuggestions = $suggestionQuery->orderBy('title')->pluck('title')->unique();

        return view('admin.submission', compact('submissions', 'meetingGroups', 'searchSuggestions', 'lastViewedMap'));
    }
}
