<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssigningTalksTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_has_many_talks_test()
    {
        $user = \App\User::factory()->create();

        $talks = \App\Talk::factory()->count(2)->create([
          'user_id' => $user->id
        ]);

        $this->assertEquals(2,$user->talks->count());
    }
}
