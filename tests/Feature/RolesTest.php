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

    private Role $elder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->elder = Role::factory()->create(['name' => 'Anciano']);
        $this->user = User::factory()->hasAttached($this->elder)->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function a_guest_cannot_touch_roles()
    {
        auth()->logout();

        $this->get('/roles')->assertRedirect('/login');
        $this->post('/roles', ['name' => 'Precursor'])->assertRedirect('/login');
        $this->delete('/roles/'.$this->elder->id)->assertRedirect('/login');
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
        $role = $this->elder;

        $this->post("/roles/{$role->id}", ['name' => 'anciano'])->assertRedirect('/roles')->assertSessionHasNoErrors();
        $this->assertSame('anciano', $role->fresh()->name);
    }

    #[Test]
    public function only_a_role_that_nobody_has_is_deleted()
    {
        $free = Role::factory()->create();

        $this->delete("/roles/{$free->id}")->assertRedirect('/roles');
        $this->delete("/roles/{$this->elder->id}")->assertRedirect("/roles/{$this->elder->id}");
        $this->get("/roles/{$this->elder->id}")->assertSee('1 publicador tiene este privilegio');

        $this->assertModelMissing($free);
        $this->assertModelExists($this->elder);
    }

    #[Test]
    public function a_new_role_can_be_written_in_the_publisher_form()
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'sex' => 'female', 'password' => '', 'roles' => ['new']];

        $this->post('/register', $data)->assertSessionHasErrors(['new_role' => 'Falta el nombre del privilegio.']);
        $this->post('/register', $data + ['new_role' => 'Publicadora'])->assertSessionHasNoErrors();
        $ana = User::where('email', 'ana@example.com')->first();
        $this->assertSame(['Publicadora'], $ana->roles->pluck('name')->all());

        // An existing name is used again, on the edit form too.
        $this->post("/profile/update/{$ana->id}", $data + ['new_role' => 'anciano'])->assertSessionHasNoErrors();
        $this->assertSame([$this->elder->id], $ana->fresh()->roles->modelKeys());
        $this->assertDatabaseCount('roles', 2);
    }

    #[Test]
    public function a_publisher_can_have_several_roles()
    {
        $pioneer = Role::factory()->create(['name' => 'Precursor']);
        $data = ['name' => 'Luis', 'email' => 'luis@example.com', 'sex' => 'male', 'password' => ''];

        $this->post('/register', $data + ['roles' => [$this->elder->id, $pioneer->id]])->assertSessionHasNoErrors();
        $luis = User::where('email', 'luis@example.com')->sole();
        $this->assertSame([$this->elder->id, $pioneer->id], $luis->roles->modelKeys());
        $this->get('/profile')->assertSee('Anciano, Precursor');
        $this->assertSame(2, substr_count($this->get("/profile/{$luis->id}")->getContent(), 'checked'));

        // Old roles that are not ticked any more go, and a new one can be added next to the rest.
        $this->post("/profile/update/{$luis->id}", $data + ['roles' => [$pioneer->id, 'new'], 'new_role' => 'Conductor'])->assertSessionHasNoErrors();
        $this->assertSame(['Precursor', 'Conductor'], $luis->fresh()->roles->pluck('name')->all());
    }

    #[Test]
    public function the_role_that_everyone_had_is_kept_when_updating_the_app()
    {
        $migration = require database_path('migrations/2026_12_25_000002_let_people_have_several_roles.php');
        $migration->down();
        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'role_id' => $this->elder->id]);

        $migration->up();
        $this->assertSame([$this->elder->id], $this->user->fresh()->roles->modelKeys());
    }

    #[Test]
    public function a_publisher_cannot_get_a_role_that_does_not_exist()
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'sex' => 'female', 'password' => ''];

        $this->post('/register', $data + ['roles' => [$this->elder->id, 999]])->assertSessionHasErrors('roles.1');
        $this->post('/register', $data)->assertSessionHasErrors(['roles' => 'Falta al menos un privilegio.']);
        $this->assertDatabaseCount('users', 1);
    }
}
