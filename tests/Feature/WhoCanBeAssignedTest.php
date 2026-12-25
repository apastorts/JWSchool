<?php

namespace Tests\Feature;

use App\Meeting;
use App\MeetingService;
use App\Notifications\TalkAssignment;
use App\Role;
use App\Talk;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WhoCanBeAssignedTest extends TestCase
{
    use RefreshDatabase;

    private User $luis;

    private User $ana;

    private Role $elder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->elder = Role::factory()->create(['name' => 'Anciano']);
        $publisher = Role::factory()->create(['name' => 'Publicador']);
        $this->luis = User::factory()->hasAttached($this->elder)->create(['name' => 'Luis', 'sex' => 'male']);
        $this->ana = User::factory()->hasAttached($publisher)->create(['name' => 'Ana', 'sex' => 'female']);
        $this->actingAs($this->luis);
    }

    /** With the normal login and no API keys, as the planner does it. */
    #[Test]
    public function a_week_is_saved_with_the_normal_login()
    {
        config(['passport.private_key' => null, 'passport.public_key' => null]);
        \Laravel\Passport\Passport::loadKeysFrom('/nowhere');

        $this->save('treasures', ['user' => $this->luis])->assertSuccessful();
        $this->assertSame(1, Meeting::count());

        auth()->logout();
        $this->save('treasures', [])->assertUnauthorized();
    }

    public static function menOnly(): array
    {
        return [['treasures', 'user'], ['treasures', 'partner'], ['christianLiving', 'user'], ['christianLiving', 'partner']];
    }

    #[Test]
    #[DataProvider('menOnly')]
    public function women_are_not_assigned_to_treasures_nor_christian_living($type, $place)
    {
        $this->save($type, ['user' => $this->luis, $place => $this->ana])
            ->assertJsonValidationErrors(['talks' => 'Ana no puede hacer «1. Parte»: Solo hombres.']);
        $this->assertSame(0, Meeting::count() + Talk::count());

        // Not even by asking for a part "for women" in those sections.
        $this->save($type, [$place => $this->ana, 'only_sex' => 'female'])->assertStatus(422);
        $this->save($type, [$place => $this->luis])->assertSuccessful();
    }

    #[Test]
    public function anyone_can_do_the_ministry_parts_unless_the_part_says_so()
    {
        $this->save('ministry', ['user' => $this->ana, 'partner' => $this->luis])->assertSuccessful();
        $this->save('ministry', ['user' => $this->ana, 'only_sex' => 'male'])->assertStatus(422);
        $this->save('ministry', ['user' => $this->luis, 'only_sex' => 'female'])->assertStatus(422);
        $this->save('ministry', ['user' => $this->ana, 'only_role' => $this->elder->id])
            ->assertJsonValidationErrors(['talks' => 'Solo Anciano']);
        $this->save('ministry', ['user' => $this->luis, 'only_role' => $this->elder->id, 'only_sex' => 'male'])->assertSuccessful();

        $part = MeetingService::week(MeetingService::monday('2026-11-02'))['talks']['ministry'][0];
        $this->assertEquals([$this->elder->id, 'male'], [$part['only_role'], $part['only_sex']]);
    }

    #[Test]
    public function any_of_the_roles_of_a_person_is_enough()
    {
        $pioneer = Role::factory()->create(['name' => 'Precursor']);
        $this->save('ministry', ['user' => $this->ana, 'only_role' => $pioneer->id])->assertStatus(422);

        $this->ana->roles()->attach($pioneer);
        $this->save('ministry', ['user' => $this->ana, 'only_role' => $pioneer->id])->assertSuccessful();

        $ana = MeetingService::people(MeetingService::monday('2026-11-02'))->firstWhere('id', $this->ana->id);
        $this->assertSame('Publicador, Precursor', $ana['role']);
        $this->assertContains($pioneer->id, $ana['role_ids']);
    }

    #[Test]
    public function women_are_not_assigned_to_the_prayers()
    {
        foreach (['open' => 'Oración de apertura', 'close' => 'Oración de conclusión'] as $prayer => $title) {
            $data = fn ($person) => ['meetingDate' => '2026-11-02', $prayer => ['id' => $person->id]];
            $this->postJson('/meeting/save', $data($this->ana))
                ->assertJsonValidationErrors(['talks' => "Ana no puede hacer «{$title}»: Solo hombres."]);
            $this->postJson('/meeting/save', $data($this->luis))->assertSuccessful();
        }

        Notification::fake();
        Meeting::sole()->forceFill(['open' => $this->ana->id])->save();
        $this->postJson('/meeting/send/'.Meeting::sole()->id)->assertStatus(422);
        Notification::assertNothingSent();
    }

    #[Test]
    public function a_refused_change_leaves_the_saved_week_as_it_was()
    {
        $this->save('treasures', ['user' => $this->luis])->assertSuccessful();
        $this->save('treasures', ['user' => $this->ana])->assertStatus(422);

        $this->assertSame($this->luis->id, (int) Talk::sole()->user_id);
    }

    #[Test]
    public function what_does_not_exist_is_refused()
    {
        $this->save('ministry', ['only_role' => 999])->assertStatus(422);
        $this->save('ministry', ['only_sex' => 'other'])->assertStatus(422);
        $this->postJson('/meeting/save', ['meetingDate' => '2026-11-02', 'open' => ['id' => 999]])->assertStatus(422);
    }

    #[Test]
    public function emails_are_not_sent_while_someone_cannot_do_their_part()
    {
        Notification::fake();
        $meeting = Meeting::factory()->create(['date' => '2026-11-02']);
        Talk::factory()->create(['type' => 'treasures', 'title' => 'Old', 'user_id' => $this->ana->id, 'meeting_id' => $meeting->id]);

        $this->postJson("/meeting/send/{$meeting->id}")->assertStatus(422);
        Notification::assertNothingSent();

        $this->ana->forceFill(['sex' => 'Male'])->save();
        $this->postJson("/meeting/send/{$meeting->id}")->assertNoContent();
        Notification::assertSentTo($this->ana, TalkAssignment::class);
    }

    #[Test]
    public function deleting_a_role_opens_the_parts_kept_for_it()
    {
        $role = Role::factory()->create();
        $this->save('ministry', ['only_role' => $role->id])->assertSuccessful();

        $this->delete("/roles/{$role->id}")->assertRedirect('/roles');
        $this->assertNull(Talk::sole()->only_role_id);
    }

    private function save(string $type, array $part)
    {
        foreach (['user', 'partner'] as $place) {
            $part[$place] = isset($part[$place]) ? ['id' => $part[$place]->id] : null;
        }

        return $this->postJson('/meeting/save', ['meetingDate' => '2026-11-02', 'talks' => [$type => [$part + ['title' => '1. Parte (10 mins.)']]]]);
    }
}
