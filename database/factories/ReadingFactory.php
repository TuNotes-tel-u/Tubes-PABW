<?php

namespace Database\Factories;

use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReadingFactory extends Factory
{
    protected $model = Reading::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(),
            'author' => fake()->name(),
            'description' => fake()->paragraph(),
            'status' => 'to_read',
            'rating' => fake()->numberBetween(1, 5),
            'started_at' => now(),
            'finished_at' => null,
        ];
    }
}
