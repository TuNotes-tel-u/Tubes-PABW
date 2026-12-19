<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bio' => fake()->sentence(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'avatar' => null,
            'birth_date' => fake()->date(),
        ];
    }
}
