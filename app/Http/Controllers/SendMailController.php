<?php

namespace App\Http\Controllers;

use App\Meeting;
use App\MeetingService;
use App\Notifications\TalkAssignment;
use Illuminate\Validation\ValidationException;

class SendMailController extends Controller
{
    /**
     * Emails each person their assignments of a meeting.
     */
    public function __invoke(Meeting $meeting)
    {
        if ($problems = MeetingService::problems($meeting->talks, $meeting->only(MeetingService::ROLES))) {
            throw ValidationException::withMessages(['talks' => $problems]);
        }

        foreach ($meeting->talks as $talk) {
            if ($talk->user) {
                $talk->user->notify(new TalkAssignment($talk, $talk->user));
            }

            if ($talk->partner) {
                $talk->partner->notify(new TalkAssignment($talk, $talk->partner));
            }
        }

        return response()->noContent();
    }
}
