<?php

use App\MeetingService;
use App\Schedule as Programme;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

/*
 * Every Monday: the programme of this week and the next three. Weeks that are
 * already saved stay as they are, also when they are in the other language.
 */
Schedule::call(function () {
    foreach (range(0, 3) as $ahead) {
        $date = MeetingService::monday()->addWeeks($ahead);

        if (Programme::whereDate('date', $date)->exists()) {
            continue;
        }

        if (Artisan::call('get:midweek', ['date' => $date->toDateString()]) !== 0) {
            Log::warning('The midweek programme was not downloaded: '.trim(Artisan::output()));
        }
    }
})->name('midweek-programme')->weeklyOn(1, '4:00');
