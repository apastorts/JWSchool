<?php

namespace Tests\Feature;

use App\Meeting;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateMeetingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_a_meeting_if_all_fields_are_correct()
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->postJson('/api/meeting/create', [
            'meetingDate' => '2026-11-04T10:00:00.000Z',
            'open' => ['id' => $user->id],
            'talks' => [
                'treasures' => [
                    ['title' => 'One', 'user' => ['id' => $user->id]],
                    ['title' => 'Two', 'user' => null],
                ],
                'ministry' => [
                    ['title' => 'Three', 'user' => ['id' => $user->id], 'partner' => ['id' => $user->id]],
                ],
                'christianLiving' => [
                    ['title' => 'Four'],
                    ['title' => 'Five', 'user' => ['id' => null]],
                ],
            ],
        ])->assertSuccessful();

        $meeting = Meeting::first();
        $this->assertEquals('2026-11-02', carbon($meeting->date)->toDateString());
        $this->assertEquals($user->id, $meeting->open);
        $this->assertCount(5, $meeting->talks);
        $this->assertNull($meeting->talks[1]->user_id);
        $this->assertEquals($user->id, $meeting->talks[2]->partner_id);
    }
}
