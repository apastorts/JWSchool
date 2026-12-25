<?php

namespace Database\Factories;

use App\Congregation;
use App\Role;
use App\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('secret'),
            'remember_token' => Str::random(10),
            'sex' => fake()->randomElement(['male', 'female']),
            'congregation_id' => Congregation::factory(),
        ];
    }

    /** Everyone has a role, a new one unless the test gives it with hasAttached(). */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->roles()->doesntExist()) {
                $user->roles()->attach(Role::factory()->create());
            }
        });
    }
}
