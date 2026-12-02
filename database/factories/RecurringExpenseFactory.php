<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\RecurringExpense>
 */
class RecurringExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'title' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'day_of_month' => fake()->numberBetween(1, 28),
            'payment_method' => fake()->randomElement(Expense::PAYMENT_METHODS),
            'active' => true,
            'last_generated_month' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
