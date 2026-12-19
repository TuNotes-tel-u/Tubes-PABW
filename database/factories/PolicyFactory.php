<?php

namespace Database\Factories;

use App\Models\Policy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Policy>
 */
class PolicyFactory extends Factory
{
    protected $model = Policy::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => $title,
            'slug' => Str::slug($title) . '-' . fake()->unique()->numberBetween(1, 99999),
            'category' => fake()->randomElement(['Panduan', 'Kebijakan', 'FAQ', 'Panduan Fitur']),
            'version' => 'v1.0',
            'description' => fake()->sentence(12),
            'content' => fake()->paragraphs(3, true),
            'status' => 'active',
            'reads_count' => fake()->numberBetween(0, 5000),
            'show_on_first_use' => false,
            'published_at' => now(),
        ];
    }
}
