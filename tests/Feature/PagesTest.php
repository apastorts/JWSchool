<?php

namespace Tests\Feature;

use App\Meeting;
use App\Notifications\TalkAssignment;
use App\Talk;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_guest_is_sent_to_the_login()
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/password/reset')->assertOk();
        $this->postJson('/meeting/save')->assertUnauthorized();
    }

    #[Test]
    public function a_user_can_log_in()
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/login')->assertRedirect('/');
    }

    #[Test]
    public function every_page_opens()
    {
        $user = User::factory()->create();
        User::factory()->count(24)->create();
        $meeting = $this->meeting($user);

        $this->actingAs($user);

        $pages = ['/', '/week/2030-01-07', '/weeks', '/user/create', '/profile', '/profile/import', '/roles', "/roles/{$user->roles[0]->id}",
            '/profile?page=2', "/profile/{$user->id}", "/congregation/{$user->id}"];

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->get('/meeting/new')->assertRedirect('/');
        $this->get("/meeting/show/{$meeting->id}")->assertRedirect('/week/'.carbon($meeting->date)->toDateString());

        $pdf = $this->get("/meeting/pdf/{$meeting->id}")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    #[Test]
    public function a_publisher_can_be_added_and_edited()
    {
        $user = User::factory()->create();
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'roles' => [$user->roles[0]->id], 'sex' => 'female', 'password' => ''];

        $this->actingAs($user)->post('/register', $data)->assertRedirect('/profile');
        $ana = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertNull($ana->password);

        // Keeping the same email is fine, but taking the one of another user is not.
        $this->post("/profile/update/{$ana->id}", ['name' => 'Ana María'] + $data)->assertRedirect('/profile');
        $this->assertEquals('Ana María', $ana->fresh()->name);
        $this->post("/profile/update/{$ana->id}", ['email' => $user->email] + $data)->assertSessionHasErrors('email');
    }

    #[Test]
    public function the_planner_opens_on_the_current_week_in_both_languages()
    {
        $user = User::factory()->create();
        $this->meeting($user);
        $this->actingAs($user);

        $this->withCookie('locale', 'es')->get('/')->assertOk()->assertSee('Faltan 2')->assertSee('"state":"saved"', false);
        $this->withCookie('locale', 'en')->get('/')->assertOk()->assertSee('2 missing');
        $this->get('/week/2026-11-04')->assertOk()->assertSee('"date":"2026-11-02"', false);
    }

    #[Test]
    public function a_wrong_address_shows_a_helpful_page()
    {
        $this->get('/nothing-here')->assertNotFound()->assertSee('Esta página no existe');
    }

    #[Test]
    public function the_saved_weeks_can_be_filtered()
    {
        [$ana, $luis] = User::factory()->count(2)->create()->all();
        $complete = Meeting::factory()->create(['date' => '2026-03-02', 'open' => $ana->id, 'close' => $ana->id]);
        $missing = Meeting::factory()->create(['date' => '2026-05-04', 'open' => $ana->id, 'close' => $ana->id]);
        Talk::factory()->create(['meeting_id' => $complete->id, 'user_id' => $ana->id, 'partner_id' => $luis->id]);
        Talk::factory()->create(['meeting_id' => $missing->id, 'user_id' => null, 'partner_id' => null]);
        $this->actingAs($ana);

        $weeks = [
            '' => [$missing->id, $complete->id],
            '?state=missing' => [$missing->id],
            '?state=complete' => [$complete->id],
            "?person={$ana->id}" => [$missing->id, $complete->id],
            "?person={$luis->id}" => [$complete->id],
            "?person={$luis->id}&state=missing" => [],
            '?from=2026-03-05&to=2026-03-31' => [$complete->id],
            '?from=2026-04-01' => [$missing->id],
            '?person=x&state=y&from=z' => [$missing->id, $complete->id],
        ];

        foreach ($weeks as $query => $expected) {
            $found = $this->get("/weeks{$query}")->assertOk()->viewData('meetings');
            $this->assertEquals($expected, $found->pluck('id')->all(), $query);
        }
    }

    #[Test]
    public function many_weeks_go_into_one_pdf()
    {
        $user = User::factory()->create();
        foreach (['2026-03-02', '2026-03-09', '2026-05-04'] as $date) {
            Meeting::factory()->create(['date' => $date, 'open' => $user->id]);
        }
        $this->actingAs($user);
        $pages = fn ($pdf) => preg_match_all('/\/Type \/Page\b(?!s)/', $pdf);

        $this->get('/weeks')->assertSee('/weeks/pdf');
        $all = $this->get('/weeks/pdf')->assertOk()->assertHeader('content-type', 'application/pdf')->getContent();
        $this->assertEquals(3, $pages($all));
        $this->assertEquals(2, $pages($this->get('/weeks/pdf?to=2026-03-31')->getContent()));
        $this->get('/weeks/pdf?from=2027-01-01')->assertNotFound();

        Meeting::factory()->count(60)->create(['date' => '2026-06-01', 'user_id' => $user->id]);
        $this->get('/weeks/pdf')->assertRedirect('/weeks')->assertSessionHas('status');
        $this->get('/weeks')->assertDontSee('/weeks/pdf')->assertSee('data-notice', false);
    }

    #[Test]
    public function screens_pdf_and_emails_follow_the_chosen_language()
    {
        Notification::fake();
        $user = User::factory()->create(['sex' => 'male']);
        $meeting = $this->meeting($user);
        $this->actingAs($user);

        $this->from('/weeks')->post('/language/en')->assertRedirect('/weeks')->assertCookie('locale', 'en');

        foreach (['es' => ['Semanas planificadas', 'TESOROS DE LA BIBLIA'], 'en' => ['Planned weeks', 'TREASURES']] as $locale => [$title, $section]) {
            $this->withCookie('locale', $locale)->get('/weeks')->assertSee($title)->assertSee('lang="'.$locale.'"', false);
            $pdf = view('pdf.midweek', ['meeting' => $meeting, 'sections' => $meeting->talks->groupBy('type')])->render();
            $this->assertStringContainsString($section, $pdf);

            $this->post("/meeting/send/{$meeting->id}")->assertNoContent();
            $subject = __('ui.mail.subject', [], $locale);
            Notification::assertSentTo($user, TalkAssignment::class, function ($notification) use ($user, $subject) {
                return str_contains($notification->toMail($user)->subject, explode(':', $subject)[0]);
            });
        }
    }

    private function meeting(User $user)
    {
        $meeting = Meeting::factory()->create([
            'date' => now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString(),
            'user_id' => $user->id,
        ]);

        foreach (['treasures', 'ministry', 'christianLiving'] as $type) {
            Talk::factory()->create([
                'type' => $type,
                'title' => 'Bible Reading',
                'user_id' => $user->id,
                'meeting_id' => $meeting->id,
            ]);
        }

        return $meeting;
    }
}
