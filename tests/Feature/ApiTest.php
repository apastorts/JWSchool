<?php

namespace Tests\Feature;

use App\Meeting;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The API is for other programs. It is the only thing that needs the Passport keys. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
    }

    #[Test]
    public function it_is_closed_to_guests()
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->postJson('/api/meeting/create', ['meetingDate' => '2026-11-02'])->assertUnauthorized();
    }

    #[Test]
    public function it_saves_a_meeting_with_the_same_rules()
    {
        $ana = User::factory()->create(['sex' => 'female']);
        Passport::actingAs($ana);
        $data = fn ($type) => ['meetingDate' => '2026-11-02', 'talks' => [$type => [['title' => 'One', 'user' => ['id' => $ana->id]]]]];

        $this->getJson('/api/users')->assertOk()->assertJsonPath('data.0.roles.0.id', $ana->roles[0]->id);
        $this->postJson('/api/meeting/create', $data('treasures'))->assertStatus(422);
        $this->postJson('/api/meeting/create', $data('ministry'))->assertSuccessful();
        $this->assertSame(1, Meeting::count());
    }
}
