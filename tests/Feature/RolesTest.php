<?php

namespace Tests\Feature;

use App\Role;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Anciano'])]);
        $this->actingAs($this->user);
    }

    #[Test]
    public function a_guest_cannot_touch_roles()
    {
        auth()->logout();

        $this->get('/roles')->assertRedirect('/login');
        $this->post('/roles', ['name' => 'Precursor'])->assertRedirect('/login');
        $this->delete('/roles/'.$this->user->role_id)->assertRedirect('/login');
        $this->assertDatabaseCount('roles', 1);
    }

    #[Test]
    public function a_user_can_add_a_role_and_choose_it()
    {
        $this->post('/roles', ['name' => 'Precursor Regular'])->assertRedirect('/roles');

        $this->get('/roles')->assertSee('Precursor Regular')->assertSee('Se ha añadido «Precursor Regular».');
        $this->get('/user/create')->assertSee('Precursor Regular');
    }

    #[Test]
    public function the_same_role_is_not_added_twice()
    {
        $this->post('/roles', ['name' => ' ANCIANO '])->assertSessionHasErrors(['name' => 'Ya existe el privilegio «Anciano».']);
        $this->post('/roles', ['name' => ''])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('roles', 1);
    }

    #[Test]
    public function a_role_can_be_renamed()
    {
        $role = $this->user->role;

        $this->post("/roles/{$role->id}", ['name' => 'anciano'])->assertRedirect('/roles')->assertSessionHasNoErrors();
        $this->assertSame('anciano', $role->fresh()->name);
    }

    #[Test]
    public function only_a_role_that_nobody_has_is_deleted()
    {
        $free = Role::factory()->create();

        $this->delete("/roles/{$free->id}")->assertRedirect('/roles');
        $this->delete("/roles/{$this->user->role_id}")->assertRedirect("/roles/{$this->user->role_id}");
        $this->get("/roles/{$this->user->role_id}")->assertSee('1 publicador tiene este privilegio');

        $this->assertModelMissing($free);
        $this->assertModelExists($this->user->role);
    }

    #[Test]
    public function a_new_role_can_be_written_in_the_publisher_form()
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'sex' => 'female', 'password' => '', 'role' => 'new'];

        $this->post('/register', $data)->assertSessionHasErrors(['new_role' => 'Falta el nombre del privilegio.']);
        $this->post('/register', $data + ['new_role' => 'Publicadora'])->assertSessionHasNoErrors();
        $ana = User::where('email', 'ana@example.com')->first();
        $this->assertSame('Publicadora', $ana->role->name);

        // An existing name is used again, on the edit form too.
        $this->post("/profile/update/{$ana->id}", $data + ['new_role' => 'anciano'])->assertSessionHasNoErrors();
        $this->assertSame($this->user->role_id, (int) $ana->fresh()->role_id);
        $this->assertDatabaseCount('roles', 2);
    }

    #[Test]
    public function a_publisher_cannot_get_a_role_that_does_not_exist()
    {
        $this->post('/register', ['name' => 'Ana', 'email' => 'ana@example.com', 'sex' => 'female', 'role' => 999, 'password' => ''])
            ->assertSessionHasErrors('role');
        $this->assertDatabaseCount('users', 1);
    }
}
