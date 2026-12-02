<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->word().' '.fake()->unique()->numberBetween(1, 999999),
            'icon' => null,
            'color' => fake()->hexColor(),
            'monthly_limit' => null,
        ];
    }
}
