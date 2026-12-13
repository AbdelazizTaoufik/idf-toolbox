<?php

namespace App\Http\Controllers;

use App\Models\MeetingGroup;
use Illuminate\Http\Request;

class MeetingGroupController extends Controller
{
    /**
     * Public weekly schedule of all publicly visible meeting groups.
     * Accessible to everyone, including guests.
     */
    public function schedule()
    {
        $weekdays = MeetingGroup::getWeekdays();

        $meetingGroups = MeetingGroup::where('is_public', true)
            ->orderBy('time')
            ->get()
            ->groupBy('weekday');

        return view('meeting-groups-schedule', compact('meetingGroups', 'weekdays'));
    }

    public function index(Request $request)
    {
        $sortable = ['name', 'weekday', 'time', 'is_public'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $query = MeetingGroup::query();

        if ($sort === 'weekday') {
            $weekdayOrder = array_keys(MeetingGroup::getWeekdays());
            $query->orderByRaw(
                'CASE weekday '
                . collect($weekdayOrder)->map(fn ($day, $i) => "WHEN '{$day}' THEN {$i}")->implode(' ')
                . ' ELSE ' . count($weekdayOrder) . ' END ' . $direction
            );
        } else {
            $query->orderBy($sort, $direction);
        }

        $meetingGroups = $query->paginate(10)->withQueryString();
        $weekdays = MeetingGroup::getWeekdays();

        return view('meeting-groups-index', compact('meetingGroups', 'weekdays', 'sort', 'direction'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:meeting_groups,name',
            'description' => 'nullable|string|max:1000',
            'weekday' => 'nullable|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'time' => 'nullable|date_format:H:i',
            'is_public' => 'boolean'
        ]);

        $meetingGroup = MeetingGroup::create(array_merge($validated, [
            'is_public' => $request->boolean('is_public'),
        ]));

        if ($request->wantsJson()) {
            return response()->json([
                'meetingGroup' => $meetingGroup,
                'message' => 'Sitzungsgruppe erfolgreich erstellt.',
            ]);
        }

        return redirect()->route('meeting-groups.index')
            ->with('success', 'Sitzungsgruppe erfolgreich erstellt.');
    }

    public function update(Request $request, MeetingGroup $meetingGroup)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:meeting_groups,name,' . $meetingGroup->id,
            'description' => 'nullable|string|max:1000',
            'weekday' => 'nullable|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'time' => 'nullable|date_format:H:i',
            'is_public' => 'boolean'
        ]);

        $meetingGroup->update(array_merge($validated, [
            'is_public' => $request->boolean('is_public'),
        ]));

        if ($request->wantsJson()) {
            return response()->json([
                'meetingGroup' => $meetingGroup,
                'message' => 'Sitzungsgruppe erfolgreich aktualisiert.',
            ]);
        }

        return redirect()->route('meeting-groups.index')
            ->with('success', 'Sitzungsgruppe erfolgreich aktualisiert.');
    }

    public function destroy(Request $request, MeetingGroup $meetingGroup)
    {
        $meetingGroup->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Sitzungsgruppe erfolgreich gelöscht.',
            ]);
        }

        return redirect()->route('meeting-groups.index')
            ->with('success', 'Sitzungsgruppe erfolgreich gelöscht.');
    }
}
