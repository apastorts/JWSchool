<?php

namespace App\Http\Controllers;

use App\Http\Resources\Meeting as MeetingResource;
use App\Meeting;
use App\MeetingService;
use App\Talk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeetingController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'meetingDate' => 'required|date',
            'talks' => 'array',
            'talks.*.*.title' => 'nullable|string|max:255',
            'talks.*.*.user.id' => 'nullable|exists:users,id',
            'talks.*.*.partner.id' => 'nullable|exists:users,id',
            'talks.*.*.only_role' => 'nullable|exists:roles,id',
            'talks.*.*.only_sex' => 'nullable|in:male,female',
            'open.id' => 'nullable|exists:users,id',
            'close.id' => 'nullable|exists:users,id',
        ]);

        $talks = $this->talks();

        if ($problems = MeetingService::problems($talks, ['open' => request('open.id'), 'close' => request('close.id')])) {
            throw ValidationException::withMessages(['talks' => $problems]);
        }

        $monday = MeetingService::monday(str_replace(['T', 'Z'], ' ', request('meetingDate')));

        $meeting = DB::transaction(function () use ($monday, $talks) {
            // One meeting per week, even if it was opened twice before saving.
            $meeting = Meeting::find(request('meeting_id')) ?? Meeting::whereDate('date', $monday)->first() ?? new Meeting();
            $meeting->date = $monday;
            $meeting->user_id = auth()->id();

            foreach (MeetingService::ROLES as $role) {
                $meeting->$role = request("$role.id");
            }

            $meeting->save();
            $meeting->talks()->delete();

            $meeting->talks()->saveMany($talks);

            return $meeting;
        });

        return new MeetingResource($meeting->fresh());
    }

    /** The parts of the request, not saved yet. */
    private function talks(): array
    {
        $talks = [];

        foreach (MeetingService::TYPES as $type) {
            foreach (request("talks.$type") ?? [] as $talk) {
                $newTalk = new Talk();
                $newTalk->type = $type;
                $newTalk->title = $talk['title'] ?? '';
                $newTalk->user_id = $talk['user']['id'] ?? null;
                $newTalk->partner_id = $talk['partner']['id'] ?? null;
                $newTalk->only_role_id = $talk['only_role'] ?? null;
                $newTalk->only_sex = $talk['only_sex'] ?? null;
                $talks[] = $newTalk;
            }
        }

        return $talks;
    }

    public function show(Meeting $meeting)
    {
        return redirect('/week/'.carbon($meeting->date)->toDateString());
    }

    public function delete(Meeting $meeting)
    {
        $meeting->talks()->delete();
        $meeting->delete();

        return redirect('/weeks')->with('status', __('ui.weeks.deleted'));
    }

    public function toPDF(Meeting $meeting)
    {
        $sections = $meeting->talks->groupBy('type');
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pdf.midweek', compact('meeting', 'sections'));

        return $pdf->stream(carbon($meeting->date)->toDateString().'.pdf');
    }
}
