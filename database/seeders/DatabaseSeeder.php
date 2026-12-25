<?php

namespace Database\Seeders;

use App\Role;
use App\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        Role::factory()->create([
          'name' => 'Anciano'
        ]);

        Role::factory()->create([
          'name' => 'Siervo Ministerial'
        ]);

        Role::factory()->create([
          'name' => 'Precursor'
        ]);

        Role::factory()->create([
          'name' => 'Publicador'
        ]);

        User::factory()->create([
          'name' => 'Abel Pastor',
          'role_id' => 2,
          'email' => 'apastorts@gmail.com',
          'password' => bcrypt('donkey'),
          'sex' => 'Male'
        ]);
    }
}
