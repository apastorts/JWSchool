<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A User has a Role
     *
     * @return void
     */
    public function test_a_user_has_a_role()
    {
        $user = \App\User::factory()->create();

        $this->assertNotNull($user->role);
    }
}
