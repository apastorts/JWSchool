<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A User can have several Roles
     *
     * @return void
     */
    public function test_a_user_has_several_roles()
    {
        $roles = \App\Role::factory()->count(2)->create();
        $user = \App\User::factory()->hasAttached($roles)->create();

        $this->assertEquals($roles->modelKeys(), $user->roles->modelKeys());
        $this->assertCount(1, \App\User::factory()->create()->roles);
    }
}
