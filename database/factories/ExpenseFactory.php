<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'recurring_expense_id' => null,
            'amount' => fake()->randomFloat(2, 10, 5000),
            'date' => now()->toDateString(),
            'note' => fake()->words(3, true),
            'payment_method' => fake()->randomElement(Expense::PAYMENT_METHODS),
        ];
    }
}
