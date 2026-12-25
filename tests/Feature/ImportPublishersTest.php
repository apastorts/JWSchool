<?php

namespace Tests\Feature;

use App\Role;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImportPublishersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['email' => 'admin@example.com']);
        Role::factory()->create(['name' => 'Anciano']);
        Role::factory()->create(['name' => 'Siervo Ministerial']);
        $this->actingAs($this->admin);
    }

    #[Test]
    public function a_guest_cannot_import()
    {
        auth()->logout();

        $this->get('/profile/import')->assertRedirect('/login');
        $this->import("name,email,role,sex\nAna,ana@example.com,Anciano,female")->assertRedirect('/login');
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public static function files(): array
    {
        $spanish = "Nombre;Correo electrónico;Privilegio;Sexo\r\nMaría Núñez;maria@example.com;siervo ministerial;Mujer\r\n;;;\r\n";

        return [
            'English, commas' => ["name,email,role,sex\n\"María Núñez\",maria@example.com,Siervo Ministerial,female"],
            'Spanish Excel' => [mb_convert_encoding($spanish, 'Windows-1252', 'UTF-8')],
            'UTF-8 with mark' => ["\u{FEFF}".$spanish],
            'Unicode text' => ["\xFF\xFE".mb_convert_encoding(str_replace(';', "\t", $spanish), 'UTF-16LE', 'UTF-8')],
            'other order, extra column' => ["Sexo,Teléfono,Rol,Correo,Nombre\rmujer,600,SIERVO MINISTERIAL, maria@example.com ,María Núñez\r"],
        ];
    }

    #[Test]
    #[DataProvider('files')]
    public function it_reads_the_files_that_spreadsheets_save(string $contents)
    {
        $this->import($contents)->assertRedirect('/profile')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', [
            'name' => 'María Núñez',
            'email' => 'maria@example.com',
            'sex' => 'female',
            'congregation_id' => $this->admin->congregation_id,
            'password' => null,
        ]);
        $this->assertSame(['Siervo Ministerial'], $this->rolesOf('maria@example.com'));
    }

    #[Test]
    public function several_roles_are_separated_by_commas()
    {
        Role::factory()->create(['name' => 'Precursor, auxiliar']);

        $this->import("name;email;role;sex\nLuis;luis@example.com;anciano, Siervo Ministerial, anciano;h\nJuan;juan@example.com;Precursor, auxiliar;h")
            ->assertSessionHasNoErrors();
        $this->assertSame(['Anciano', 'Siervo Ministerial'], $this->rolesOf('luis@example.com'));
        $this->assertSame(['Precursor, auxiliar'], $this->rolesOf('juan@example.com'));

        $this->import("name;email;role;sex\nEva;eva@example.com;Anciano, Rey;f")->assertSessionHasErrors('rows');
        $this->assertDatabaseMissing('users', ['email' => 'eva@example.com']);
    }

    private function rolesOf(string $email): array
    {
        return User::where('email', $email)->sole()->roles->pluck('name')->all();
    }

    #[Test]
    public function people_already_in_the_app_are_left_as_they_are()
    {
        $this->import("name,email,role,sex\nOther,ADMIN@example.com,Anciano,male\nAna,ana@example.com,Anciano,mujer")
            ->assertSessionHas('status', 'Se ha añadido 1 publicador. 1 ya estaba en la lista.');

        $this->assertDatabaseCount('users', 2);
        $this->assertSame($this->admin->name, $this->admin->fresh()->name);
    }

    #[Test]
    public function a_wrong_row_stops_the_import_and_is_named()
    {
        $this->from('/profile/import')->import("name,email,role,sex\nAna,ana@example.com,Anciano,f\n,bad,King,m\n\nEva,ANA@example.com,Anciano,f")
            ->assertRedirect('/profile/import');

        $this->assertDatabaseCount('users', 1);
        $this->get('/profile/import')->assertOk()
            ->assertSee('Fila 3: Falta el nombre. Escriba un correo válido')
            ->assertSee('El privilegio «King» no existe')
            ->assertSee('Escriba Hombre o Mujer en vez de «m»')
            ->assertSee('Fila 5: El correo ANA@example.com está repetido')
            ->assertDontSee('Fila 2:');
    }

    #[Test]
    public function files_it_cannot_use_are_explained()
    {
        $many = "name,email,role,sex\n".implode("\n", array_map(fn ($n) => "P,p$n@example.com,Anciano,f", range(1, 501)));

        foreach ([
            "PK\x03\x04\0\0" => 'no es un CSV',
            "name,email\nAna,ana@example.com" => 'Privilegio, Sexo',
            "name,email,role,sex\n" => 'no tiene publicadores',
            '' => 'Faltan estas columnas',
            $many => 'como máximo 500',
        ] as $contents => $message) {
            $this->import($contents)->assertSessionHasErrors('file');
            $this->assertStringContainsString($message, session('errors')->first('file'));
        }

        $this->post('/profile/import')->assertSessionHasErrors(['file' => 'Elija un archivo CSV.']);
        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function the_template_can_be_filled_in_and_imported()
    {
        foreach (['es' => ';', 'en' => ','] as $locale => $separator) {
            $template = $this->withCookie('locale', $locale)->get('/profile/import/template')->assertOk()->getContent();
            $row = implode($separator, ['Ana', "$locale@example.com", 'Anciano', 'mujer']);

            $this->import($template.$row)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['email' => "$locale@example.com"]);
        }
    }

    private function import(string $contents)
    {
        return $this->post('/profile/import', ['file' => UploadedFile::fake()->createWithContent('people.csv', $contents)]);
    }
}
