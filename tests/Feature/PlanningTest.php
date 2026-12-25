<?php

namespace Tests\Feature;

use App\Meeting;
use App\MeetingService;
use App\Notifications\TalkAssignment;
use App\Schedule;
use App\Talk;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlanningTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_week_is_empty_then_a_draft_then_a_saved_meeting()
    {
        $monday = MeetingService::monday('2026-11-04');
        $this->assertEquals('2026-11-02', $monday->toDateString());
        $this->assertEquals('empty', MeetingService::week($monday)['state']);

        $schedule = new Schedule();
        $schedule->date = $monday;
        $schedule->metadata = json_encode([
            'treasures' => ['title' => ['T'], 'part1' => ['Part 1', '1. One']],
            'teachers' => ['title' => ['M'], 'part2' => ['Part 2', '2. Two']],
            'living' => ['title' => ['L'], 'part3' => ['Part 3', '3. Three']],
        ]);
        $schedule->save();

        $draft = MeetingService::week($monday);
        $this->assertEquals('draft', $draft['state']);
        $this->assertEquals('2. Two', $draft['talks']['ministry'][0]['title']);
        $this->assertEquals(0, Meeting::count(), 'Looking at a week must not save it.');

        $user = User::factory()->create(['sex' => 'male']);
        $this->actingAs($user);
        $data = ['meetingDate' => '2026-11-02', 'open' => ['id' => $user->id], 'talks' => ['ministry' => [['title' => '2. Two']]]];
        $this->postJson('/meeting/save', $data)->assertSuccessful();
        $this->postJson('/meeting/save', $data)->assertSuccessful();
        $this->assertEquals(1, Meeting::count(), 'A week has one meeting.');
        $this->assertEquals(1, Talk::count());

        $overview = MeetingService::overview($monday, 2);
        $this->assertEquals(['state' => 'saved', 'missing' => 2, 'total' => 3], array_slice($overview[0], 1));
        $this->assertEquals('empty', $overview[1]['state']);
    }

    #[Test]
    public function people_show_their_last_assignment_before_the_week()
    {
        [$ana, $luis, $eva] = User::factory()->count(3)->create();

        foreach (['2026-10-05' => 'Old', '2026-10-19' => 'New', '2026-11-02' => 'Same week'] as $date => $title) {
            $meeting = Meeting::factory()->create(['date' => $date, 'user_id' => $ana->id]);
            Talk::factory()->create(['title' => $title, 'user_id' => $ana->id, 'partner_id' => $luis->id, 'meeting_id' => $meeting->id]);
        }

        $people = MeetingService::people(MeetingService::monday('2026-11-02'))->keyBy('id');
        $this->assertEquals(['date' => '2026-10-19', 'title' => 'New'], $people[$ana->id]['last']);
        $this->assertEquals('New', $people[$luis->id]['last']['title']);
        $this->assertNull($people[$eva->id]['last']);
    }

    #[Test]
    public function emails_and_pdf_use_the_chosen_language()
    {
        $user = User::factory()->create();
        $partner = User::factory()->create();
        $meeting = Meeting::factory()->create(['date' => '2026-11-02', 'user_id' => $user->id]);
        Talk::factory()->create(['type' => 'ministry', 'title' => 'Alone', 'user_id' => null, 'partner_id' => $partner->id, 'meeting_id' => $meeting->id]);
        $talk = Talk::factory()->create(['type' => 'ministry', 'title' => 'Both', 'user_id' => $user->id, 'partner_id' => $partner->id, 'meeting_id' => $meeting->id]);

        foreach (['es' => ['Tiene una asignación', '2 de noviembre de 2026', 'SEAMOS MEJORES MAESTROS'], 'en' => ['You have an assignment', 'November 2, 2026', 'APPLY YOURSELF']] as $locale => [$subject, $date, $section]) {
            app()->setLocale($locale);
            $mail = (new TalkAssignment($talk, $user))->toMail($user);
            $this->assertEquals($subject, $mail->subject);
            $this->assertStringContainsString($date, (string) $mail->render());
            $this->assertStringContainsString($partner->name, html_entity_decode(strip_tags((string) $mail->render()), ENT_QUOTES));

            $html = view('pdf.midweek', ['meeting' => $meeting, 'sections' => $meeting->talks->groupBy('type')])->render();
            $this->assertStringContainsString($section, $html);
            $this->assertStringContainsString($date, $html);
        }

        // Somebody can be a partner in a part that nobody has yet.
        $alone = $meeting->talks->firstWhere('title', 'Alone');
        $this->assertStringContainsString('Alone', (string) (new TalkAssignment($alone, $partner))->toMail($partner)->render());
    }

    #[Test]
    public function sending_and_deleting_need_more_than_a_link()
    {
        Notification::fake();
        $user = User::factory()->create(['sex' => 'female']);
        $meeting = Meeting::factory()->create(['date' => '2026-11-02', 'user_id' => $user->id]);
        Talk::factory()->create(['type' => 'ministry', 'user_id' => $user->id, 'meeting_id' => $meeting->id]);
        $this->post("/meeting/send/{$meeting->id}")->assertRedirect('/login');

        $this->actingAs($user);
        $this->get("/meeting/send/{$meeting->id}")->assertStatus(405);
        $this->get("/meeting/delete/{$meeting->id}")->assertStatus(405);
        Notification::assertNothingSent();

        $this->post("/meeting/send/{$meeting->id}")->assertNoContent();
        Notification::assertSentTo($user, TalkAssignment::class);
        $this->delete("/meeting/delete/{$meeting->id}")->assertRedirect('/weeks');
        $this->assertEquals(0, Meeting::count() + Talk::count());
    }

    #[Test]
    public function the_language_can_be_changed()
    {
        $this->from('/login')->post('/language/en')->assertRedirect('/login')->assertCookie('locale', 'en');
        $this->post('/language/fr')->assertNotFound();
        $this->withCookie('locale', 'en')->get('/login')->assertSee('lang="en"', false);
        $this->withCookie('locale', 'es')->get('/login')->assertSee('lang="es"', false);
    }
}
