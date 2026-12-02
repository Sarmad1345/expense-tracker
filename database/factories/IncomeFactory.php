<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Income>
 */
class IncomeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 100, 50000),
            'date' => now()->toDateString(),
            'source' => fake()->randomElement(['Salary', 'Bonus', 'Gift', null]),
            'note' => null,
        ];
    }
}
