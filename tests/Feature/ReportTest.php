<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function reportAddExpense(User $user, ?int $categoryId, float $amount, string $date, string $method = 'cash'): void
{
    $user->expenses()->create([
        'category_id' => $categoryId,
        'amount' => $amount,
        'date' => $date,
        'payment_method' => $method,
    ]);
}

test('guests are redirected from reports', function () {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});

test('reports page renders with an empty month', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('reports.index', ['month' => '2026-02']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Index')
            ->where('month', '2026-02')
            ->has('by_category', 0)
            ->has('daily', 28)
            ->where('insights.expense_count', 0)
            ->where('insights.highest_day', null)
        );
});

test('by_category sums spending per category sorted by spent desc', function () {
    $user = User::factory()->create();
    $grocery = $user->categories()->where('name', 'Grocery')->first();
    $food = $user->categories()->where('name', 'Food')->first();

    reportAddExpense($user, $grocery->id, 1000, '2026-11-03');
    reportAddExpense($user, $grocery->id, 500, '2026-11-30');
    reportAddExpense($user, $food->id, 2000, '2026-11-10', 'card');
    reportAddExpense($user, null, 250, '2026-11-15');
    reportAddExpense($user, $grocery->id, 9999, '2026-12-01'); // next month
    reportAddExpense($user, $food->id, 800, '2026-10-20');     // previous month

    $this->actingAs($user)
        ->get(route('reports.index', ['month' => '2026-11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Index')
            ->has('by_category', 3)
            ->where('by_category.0.name', 'Food')
            ->where('by_category.0.spent', 2000)
            ->where('by_category.1.name', 'Grocery')
            ->where('by_category.1.spent', 1500)
            ->where('by_category.2.name', 'Uncategorized')
            ->where('by_category.2.category_id', null)
            ->where('by_category.2.spent', 250)
            ->where('insights.expense_count', 4)
            ->where('insights.highest_day.date', '2026-11-10')
            ->where('insights.top_category.name', 'Food')
            ->where('insights.by_payment_method.0.method', 'card')
            ->where('comparison.previous.spent', 800)
            ->where('comparison.categories.0.name', 'Food')
            ->where('comparison.categories.0.previous', 800)
            ->where('comparison.categories.0.diff', 1200)
        );
});

test('daily array is zero-filled for every day of the month', function () {
    $user = User::factory()->create();
    reportAddExpense($user, null, 300, '2026-11-05');
    reportAddExpense($user, null, 200, '2026-11-05');

    $this->actingAs($user)
        ->get(route('reports.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('daily', 30)
            ->where('daily.0.date', '2026-11-01')
            ->where('daily.0.spent', 0)
            ->where('daily.4.day', 5)
            ->where('daily.4.spent', 500)
            ->where('daily.29.date', '2026-11-30')
        );
});

test('over_limit flag is set when spending exceeds the category limit', function () {
    $user = User::factory()->create();
    $petrol = $user->categories()->where('name', 'Petrol')->first();
    $bills = $user->categories()->where('name', 'Bills')->first();
    $petrol->update(['monthly_limit' => 1000]);
    $bills->update(['monthly_limit' => 5000]);

    reportAddExpense($user, $petrol->id, 1500, '2026-11-02');
    reportAddExpense($user, $bills->id, 4000, '2026-11-02');

    $this->actingAs($user)
        ->get(route('reports.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('by_category.0.name', 'Bills')
            ->where('by_category.0.over_limit', false)
            ->where('by_category.0.percent_of_limit', 80)
            ->where('by_category.1.name', 'Petrol')
            ->where('by_category.1.over_limit', true)
            ->where('by_category.1.limit', 1000)
            ->where('by_category.1.percent_of_limit', 150)
        );
});
