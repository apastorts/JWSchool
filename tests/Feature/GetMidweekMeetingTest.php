<?php

namespace Tests\Feature;

use App\MeetingService;
use App\Schedule;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

class GetMidweekMeetingTest extends TestCase
{
    use RefreshDatabase;

    private $requests = [];

    #[Test]
    public function it_saves_the_week_of_the_given_date_in_english()
    {
        $this->fakeWorkbook('E', ['NOVEMBER 2-8', 'NOVEMBER 9-15']);

        $this->artisan('get:midweek', ['date' => '2026-11-12', 'language' => 'en'])->assertExitCode(0);

        $schedule = Schedule::first();
        $this->assertEquals(1, Schedule::count());
        $this->assertEquals('2026-11-09', carbon($schedule->date)->toDateString());

        $meeting = json_decode($schedule->metadata, true);
        $this->assertEquals('1. First Talk of NOVEMBER 9-15 (10 min.)', $meeting['treasures']['part1'][1]);
        $this->assertEquals('2. Conversación (3 min.) HOUSE TO HOUSE.', $meeting['teachers']['part2'][1]);
        $this->assertEquals('3. Local Needs', $meeting['living']['part3'][1]);
        $this->assertCount(2, $meeting['living']);

        $this->assertQuery(['issue' => '202611', 'langwritten' => 'E', 'pub' => 'mwb']);
    }

    #[Test]
    public function it_uses_the_language_of_the_app_and_the_current_week_by_default()
    {
        config(['app.locale' => 'es']);
        Carbon::setTestNow('2026-12-30 20:00:00');
        $this->fakeWorkbook('S', ['21-27 DE DICIEMBRE', '28 DE DICIEMBRE DE 2026 A 3 DE ENERO DE 2027']);

        $this->artisan('get:midweek')->assertExitCode(0);

        $this->assertEquals('2026-12-28', carbon(Schedule::first()->date)->toDateString());
        $this->assertQuery(['issue' => '202611', 'langwritten' => 'S']);
    }

    #[Test]
    public function it_replaces_the_week_when_it_runs_again()
    {
        $this->fakeWorkbook('E', ['NOVEMBER 2-8']);
        $this->artisan('get:midweek', ['date' => '2026-11-02', 'language' => 'en'])->assertExitCode(0);

        $this->fakeWorkbook('S', ['2-8 DE NOVIEMBRE']);
        $this->artisan('get:midweek', ['date' => '2026-11-08', 'language' => 'es'])->assertExitCode(0);

        $this->assertEquals(1, Schedule::count());
        $this->assertStringContainsString('DE NOVIEMBRE', Schedule::first()->metadata);
    }

    #[Test]
    public function it_fails_when_the_week_has_no_midweek_meeting()
    {
        // The week of March 22 is missing, and the one after it keeps its date.
        $this->fakeWorkbook('E', ['MARCH 15-21', 'MARCH 29–APRIL 4']);
        $this->artisan('get:midweek', ['date' => '2027-03-24', 'language' => 'en'])
            ->expectsOutput('The workbook has no midweek meeting for the week of 2027-03-22.')
            ->assertExitCode(1);
        $this->assertEquals(0, Schedule::count());

        $this->fakeWorkbook('E', ['MARCH 15-21', 'MARCH 29–APRIL 4']);
        $this->artisan('get:midweek', ['date' => '2027-04-01', 'language' => 'en'])->assertExitCode(0);
        $this->assertStringContainsString('MARCH 29', Schedule::first()->metadata);
    }

    #[Test]
    public function it_fails_when_the_workbook_is_not_published_yet()
    {
        $this->fakeResponses([new Response(404)]);

        $this->artisan('get:midweek', ['date' => '2030-01-10', 'language' => 'en'])
            ->expectsOutput('The 2030-01 workbook is not available on jw.org in this language.')
            ->assertExitCode(1);
    }

    #[Test]
    public function it_rejects_a_wrong_language_or_date()
    {
        $this->fakeResponses([]);

        $this->artisan('get:midweek', ['date' => '2026-11-02', 'language' => 'fr'])->assertExitCode(1);
        $this->artisan('get:midweek', ['date' => 'nonsense', 'language' => 'en'])->assertExitCode(1);
        $this->assertEmpty($this->requests);
    }

    #[Test]
    public function the_saved_week_is_ready_to_plan_in_the_app()
    {
        $this->fakeWorkbook('E', ['NOVEMBER 2-8']);
        $this->artisan('get:midweek', ['date' => '2026-11-02', 'language' => 'en'])->assertExitCode(0);

        $week = MeetingService::week(MeetingService::monday('2026-11-02'));
        $this->assertEquals('draft', $week['state']);
        $this->assertEquals(['treasures', 'ministry', 'christianLiving'], array_keys($week['talks']));
        $this->assertEquals('3. Local Needs', $week['talks']['christianLiving'][0]['title']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function every_monday_it_downloads_the_weeks_that_are_not_saved_yet()
    {
        Carbon::setTestNow('2026-11-02 04:00:00');
        config(['app.locale' => 'es']);
        foreach (['2026-11-02', '2026-11-09', '2026-11-23'] as $date) {
            Schedule::create(['date' => $date, 'metadata' => '{}']);
        }
        $this->fakeWorkbook('S', ['16-22 DE NOVIEMBRE']);

        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->firstWhere('description', 'midweek-programme');
        $this->assertTrue($event->isDue($this->app));
        $event->run($this->app);

        $this->assertEquals(4, Schedule::count());
        $this->assertEquals(3, Schedule::where('metadata', '{}')->count());
        $this->assertStringContainsString('NOVIEMBRE', Schedule::whereDate('date', '2026-11-16')->first()->metadata);

        Carbon::setTestNow('2026-11-03 04:00:00');
        $this->assertFalse($event->isDue($this->app));
    }

    private function fakeWorkbook($code, array $weeks)
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('OEBPS/100.xhtml', $this->page('<h1>Cover</h1>'));

        foreach ($weeks as $i => $week) {
            $zip->addFromString('OEBPS/'.(101 + $i).'.xhtml', $this->page("
                <header><h1>$week</h1><h2>JEREMIAH 1</h2></header>
                <h3>Song 1 and Prayer (1 min.)</h3>
                <h2>FIRST SECTION</h2>
                <h3><strong>1. First Talk of $week</strong></h3><div><p>(10 min.)</p></div>
                <h2>SECOND SECTION</h2>
                <h3><strong>2. Conversación</strong></h3><p>(3 min.) HOUSE\n TO HOUSE.</p>
                <h2>THIRD SECTION</h2>
                <h3>Song 2</h3>
                <h3><strong>3. <em>Local Needs</em></strong></h3><p>No length here.</p>
                <h3>Concluding Comments (3 min.)</h3>"));
        }

        $zip->close();
        $epub = file_get_contents($path);
        unlink($path);

        $links = ['files' => [$code => ['EPUB' => [['file' => ['url' => 'https://example.test/mwb.epub']]]]]];
        $this->fakeResponses([new Response(200, [], json_encode($links)), new Response(200, [], $epub)]);
    }

    private function page($body)
    {
        return '<?xml version="1.0" encoding="utf-8" ?>'
            .'<html xmlns="http://www.w3.org/1999/xhtml"><body>'.$body.'</body></html>';
    }

    private function fakeResponses(array $responses)
    {
        $this->requests = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->requests));
        $this->app->instance(Client::class, new Client(['handler' => $stack]));
    }

    private function assertQuery(array $expected)
    {
        parse_str($this->requests[0]['request']->getUri()->getQuery(), $query);

        $this->assertEquals($expected, array_intersect_key($query, $expected));
    }
}
