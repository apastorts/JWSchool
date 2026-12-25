<?php

namespace App\Console\Commands;

use App\Meeting;
use App\Schedule;
use App\Workbook\WorkbookClient;
use App\Workbook\WorkbookException;
use App\Workbook\WorkbookParser;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

class GetMidweekMeeting extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'get:midweek
                            {date? : Any day of the week of the meeting, like 2026-11-04 (default: today)}
                            {language? : en or es (default: the language of the app)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Saves the assignments of a midweek meeting, in English or Spanish';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkbookClient $client, WorkbookParser $parser)
    {
        $language = strtolower($this->argument('language') ?: config('app.locale'));

        if (!isset(WorkbookClient::LANGUAGES[$language])) {
            $this->error("Language \"$language\" is not available. Use en or es.");

            return 1;
        }

        try {
            $date = $this->argument('date') ? Carbon::parse($this->argument('date')) : Carbon::now();
        } catch (Exception $e) {
            $this->error('"'.$this->argument('date').'" is not a valid date. Use a date like 2026-11-04.');

            return 1;
        }

        $monday = $date->startOfWeek(Carbon::MONDAY);
        $week = $monday->toDateString();

        try {
            $meetings = $this->meetings($client, $parser, $monday, $language);
        } catch (WorkbookException $e) {
            $this->error($e->getMessage());

            return 1;
        }

        if (!isset($meetings[$week])) {
            $this->error("The workbook has no midweek meeting for the week of $week.");

            return 1;
        }

        Schedule::updateOrCreate(['date' => $monday], ['metadata' => json_encode($meetings[$week])]);

        $this->show($meetings[$week], $week);

        if (Meeting::where('date', $monday)->exists()) {
            $this->comment('You already created the meeting for this week, so its assignments were not changed.');
        }

        return 0;
    }

    private function meetings(WorkbookClient $client, WorkbookParser $parser, Carbon $monday, $language)
    {
        $issue = WorkbookClient::issueMonth($monday);
        $path = $client->download($issue, $language);

        try {
            return $parser->parse($path, $issue);
        } finally {
            @unlink($path);
        }
    }

    private function show(array $meeting, $week)
    {
        $this->info("Saved the meeting for the week of $week");

        foreach ($meeting as $section) {
            $this->line('');
            $this->line($section['title'][1]);

            foreach (Arr::except($section, 'title') as $part) {
                $this->line('  '.$part[1]);
            }
        }
    }
}
