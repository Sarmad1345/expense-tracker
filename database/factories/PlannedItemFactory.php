<?php

namespace Database\Factories;

use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlannedItem>
 */
class PlannedItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'expense_id' => null,
            'title' => fake()->words(2, true),
            'estimated_amount' => fake()->randomFloat(2, 100, 10000),
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => PlannedItem::STATUS_PENDING,
            'note' => null,
        ];
    }

    public function done(): static
    {
        return $this->state(fn () => ['status' => PlannedItem::STATUS_DONE]);
    }
}
