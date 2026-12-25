<?php

namespace App\Http\Controllers;

use App\Meeting;
use App\MeetingService;
use App\Role;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class WeekController extends Controller
{
    /** Weeks in one PDF: a year and some more, so it is ready in a few seconds. */
    const PDF_LIMIT = 60;

    /**
     * The planner, on the current week unless another one is given.
     */
    public function show($date = null)
    {
        $monday = MeetingService::monday($date);
        $today = MeetingService::monday();

        return view('week', [
            'text' => Arr::only(trans('ui'), ['planner', 'roles', 'sections']),
            'planner' => [
                'date' => $monday->toDateString(),
                'today' => $today->toDateString(),
                'week' => MeetingService::week($monday),
                'weeks' => MeetingService::overview($monday->lt($today) ? $monday : $today, 8),
                'people' => MeetingService::people($monday),
                'roles' => Role::orderBy('name')->get(['id', 'name']),
                'men_only' => MeetingService::MEN_ONLY,
            ],
        ]);
    }

    /**
     * The saved meetings, filtered by person, state and dates.
     */
    public function index(Request $request)
    {
        $filters = $this->filters($request);

        return view('weeks', [
            'meetings' => Meeting::with('talks')->filter($filters)->orderByDesc('date')->paginate(20)->appends($filters),
            'people' => User::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'limit' => self::PDF_LIMIT,
        ]);
    }

    /**
     * The meetings that match the filters in one PDF, each on its own page.
     */
    public function pdf(Request $request)
    {
        $filters = $this->filters($request);
        $meetings = Meeting::filter($filters)->with(['openPray', 'closePray', 'talks.user', 'talks.partner'])
            ->orderBy('date')->limit(self::PDF_LIMIT + 1)->get();

        abort_if($meetings->isEmpty(), 404);

        if ($meetings->count() > self::PDF_LIMIT) {
            return redirect()->route('weeks', $filters)->with('status', __('ui.filters.too_many', ['count' => self::PDF_LIMIT]));
        }

        $dates = $meetings->map(fn ($meeting) => carbon($meeting->date)->toDateString());

        return app('dompdf.wrapper')->loadView('pdf.weeks', compact('meetings'))
            ->stream($dates->first().'_'.$dates->last().'.pdf');
    }

    /** A filter that makes no sense is left out instead of showing an error. */
    private function filters(Request $request)
    {
        return array_filter(Validator::make($request->only('person', 'state', 'from', 'to'), [
            'person' => 'nullable|integer',
            'state' => 'nullable|in:missing,complete',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ])->valid());
    }
}
