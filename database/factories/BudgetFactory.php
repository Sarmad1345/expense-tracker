<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Budget>
 */
class BudgetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'year' => (int) now()->year,
            'month' => (int) now()->month,
            'amount' => fake()->randomFloat(2, 1000, 100000),
        ];
    }

    public function forMonth(string $yearMonth): static
    {
        [$year, $month] = array_map('intval', explode('-', $yearMonth));

        return $this->state(fn () => ['year' => $year, 'month' => $month]);
    }
}
