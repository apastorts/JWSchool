<?php

namespace Database\Factories;

use App\Meeting;
use App\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TalkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'type' => fake()->name(),
            'user_id' => User::factory(),
            'meeting_id' => Meeting::factory(),
        ];
    }
}
