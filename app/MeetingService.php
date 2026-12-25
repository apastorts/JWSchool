<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Prepares the weeks for the planner. Nothing here writes to the database: a
 * week becomes a meeting when the planner saves it.
 */
class MeetingService
{
    /** Section of the workbook => type of the talks. */
    const TYPES = [
        'treasures' => 'treasures',
        'teachers' => 'ministry',
        'living' => 'christianLiving',
    ];

    const ROLES = ['open', 'close'];

    /** Every part of these sections is only for men, helpers included. */
    const MEN_ONLY = ['treasures', 'christianLiving'];

    public static function monday($date = null)
    {
        return ($date ? carbon($date) : now())->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * The saved meeting of a week, or a draft made from the imported programme.
     */
    public static function week(Carbon $monday)
    {
        $meeting = Meeting::with(['talks.user', 'talks.partner'])->whereDate('date', $monday)->first();

        if ($meeting) {
            return self::fromMeeting($meeting);
        }

        $schedule = Schedule::whereDate('date', $monday)->first();

        return $schedule ? self::fromSchedule($schedule) : self::blank('empty');
    }

    /**
     * State of several weeks, for the navigation.
     */
    public static function overview(Carbon $from, $count)
    {
        $until = $from->copy()->addWeeks($count);
        $byWeek = function ($row) {
            return carbon($row->date)->toDateString();
        };
        $meetings = Meeting::whereDate('date', '>=', $from)->whereDate('date', '<', $until)->get()->keyBy($byWeek);
        $schedules = Schedule::whereDate('date', '>=', $from)->whereDate('date', '<', $until)->get()->keyBy($byWeek);

        return collect(range(0, $count - 1))->map(function ($i) use ($from, $meetings, $schedules) {
            $date = $from->copy()->addWeeks($i)->toDateString();

            if ($meetings->has($date)) {
                return ['date' => $date] + self::progress($meetings[$date]);
            }

            return ['date' => $date, 'state' => $schedules->has($date) ? 'draft' : 'empty', 'missing' => null, 'total' => null];
        });
    }

    public static function progress(Meeting $meeting)
    {
        $people = $meeting->talks->pluck('user_id');

        foreach (self::ROLES as $role) {
            $people->push($meeting->$role);
        }

        return ['state' => 'saved', 'missing' => $people->reject()->count(), 'total' => $people->count()];
    }

    /**
     * Everyone who can be assigned, with their last assignment before a week.
     */
    public static function people(Carbon $monday): Collection
    {
        $last = [];

        // From the oldest to the newest, so the newest one stays.
        foreach (Meeting::whereDate('date', '<', $monday)->orderBy('date')->get() as $meeting) {
            $date = carbon($meeting->date)->toDateString();

            foreach (self::ROLES as $role) {
                $last[$meeting->$role] = ['date' => $date, 'title' => __('ui.roles.'.$role)];
            }

            foreach ($meeting->talks as $talk) {
                $last[$talk->user_id] = $last[$talk->partner_id] = ['date' => $date, 'title' => $talk->title];
            }
        }

        return User::with('roles')->orderBy('name')->get()->map(function ($user) use ($last) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roles->implode('name', ', '),
                'role_ids' => $user->roles->modelKeys(),
                'sex' => strtolower((string) $user->sex),
                'last' => $last[$user->id] ?? null,
            ];
        });
    }

    /**
     * The people assigned to a part they cannot do, as sentences to show.
     * The planner does not offer them, but it is the server that decides.
     *
     * @param  iterable<Talk>  $talks
     * @param  array<string, int|null>  $prayers  open and close, only for men too
     */
    public static function problems(iterable $talks, array $prayers): array
    {
        $talks = collect($prayers)->only(self::ROLES)->filter()->map(fn ($id, $role) => (new Talk())->forceFill([
            'title' => __('ui.roles.'.$role), 'user_id' => $id, 'only_sex' => 'male',
        ]))->values()->concat($talks);
        $people = User::with('roles')->findMany($talks->flatMap(fn ($talk) => [$talk->user_id, $talk->partner_id])->filter()->unique())->keyBy('id');
        $roles = Role::pluck('name', 'id');
        $problems = [];

        foreach ($talks as $talk) {
            $sex = in_array($talk->type, self::MEN_ONLY) ? 'male' : $talk->only_sex;

            foreach (array_filter([$talk->user_id, $talk->partner_id]) as $id) {
                $person = $people[$id];
                $rules = [];

                if ($sex && strtolower((string) $person->sex) !== $sex) {
                    $rules[] = __('ui.planner.only_'.$sex);
                }
                if ($talk->only_role_id && ! $person->roles->contains($talk->only_role_id)) {
                    $rules[] = __('ui.planner.only_role', ['role' => $roles[$talk->only_role_id] ?? '?']);
                }
                if ($rules) {
                    $problems[] = __('ui.planner.not_allowed', [
                        'name' => $person->name,
                        'part' => trim(preg_replace('/\(\d+\s*min.*$/s', '', (string) $talk->title)) ?: __('ui.planner.untitled'),
                        'rule' => implode(', ', $rules),
                    ]);
                }
            }
        }

        return $problems;
    }

    private static function fromMeeting(Meeting $meeting)
    {
        $week = ['id' => $meeting->id] + self::blank('saved');

        foreach (self::ROLES as $role) {
            $week[$role] = $meeting->$role;
        }

        foreach ($meeting->talks as $talk) {
            $week['talks'][$talk->type][] = [
                'title' => $talk->title,
                'user' => $talk->user_id,
                'partner' => $talk->partner_id,
                'only_role' => $talk->only_role_id,
                'only_sex' => $talk->only_sex,
            ];
        }

        return $week;
    }

    private static function fromSchedule(Schedule $schedule)
    {
        $week = self::blank('draft');

        foreach (json_decode($schedule->metadata, true) as $section => $parts) {
            foreach ($parts as $key => $part) {
                if ($key !== 'title') {
                    $week['talks'][self::TYPES[$section]][] = ['title' => $part[1], 'user' => null, 'partner' => null, 'only_role' => null, 'only_sex' => null];
                }
            }
        }

        return $week;
    }

    private static function blank($state)
    {
        return [
            'id' => null,
            'state' => $state,
            'open' => null,
            'close' => null,
            'talks' => ['treasures' => [], 'ministry' => [], 'christianLiving' => []],
        ];
    }
}
