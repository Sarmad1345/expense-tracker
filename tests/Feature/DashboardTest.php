<?php

use App\Models\Budget;
use App\Models\Expense;
use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('summary')
            ->has('categories', 8)
            ->has('recent_expenses', 0)
            ->has('today_expenses', 0)
            ->has('upcoming_planned', 0)
            ->has('category_breakdown', 0)
            ->where('needs_budget', true));
});

test('dashboard summary reflects the current month', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();
    Budget::factory()->for($user)->forMonth('2026-12')->create(['amount' => 22000]);
    Expense::factory()->for($user)->create(['amount' => 1000, 'date' => '2026-12-01']);
    Expense::factory()->for($user)->create(['amount' => 500, 'date' => '2026-12-10']);
    Expense::factory()->for($user)->create(['amount' => 9999, 'date' => '2026-11-30']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('needs_budget', false)
            ->where('summary.month', '2026-12')
            ->where('summary.budget', 22000)
            ->where('summary.spent', 1500)
            ->where('summary.remaining', 20500)
            ->where('summary.days_left', 22)
            ->where('summary.today_spent', 500)
            ->where('summary.daily_limit', 954.55) // (20500 + 500) / 22
            ->has('today_expenses', 1)
            ->where('today_expenses.0.amount', 500)
            ->has('recent_expenses', 3)
            ->where('recent_expenses.0.date', '2026-12-10'));
});

test('needs_budget ignores budgets for other months', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();
    Budget::factory()->for($user)->forMonth('2026-11')->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('needs_budget', true));
});

test('upcoming_planned lists the next five pending items from today', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();
    $other = User::factory()->create();

    PlannedItem::factory()->for($user)->create(['title' => 'yesterday', 'due_date' => '2026-12-09']);
    PlannedItem::factory()->for($user)->done()->create(['title' => 'done', 'due_date' => '2026-12-11']);
    PlannedItem::factory()->for($other)->create(['title' => 'other user', 'due_date' => '2026-12-11']);
    foreach (['2026-12-20', '2026-12-10', '2027-01-05', '2026-12-15', '2026-12-31', '2027-02-01'] as $i => $date) {
        PlannedItem::factory()->for($user)->create(['title' => "p{$i}", 'due_date' => $date]);
    }

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->has('upcoming_planned', 5)
            ->where('upcoming_planned.0.due_date', '2026-12-10') // today included
            ->where('upcoming_planned.1.due_date', '2026-12-15')
            ->where('upcoming_planned.2.due_date', '2026-12-20')
            ->where('upcoming_planned.3.due_date', '2026-12-31')
            ->where('upcoming_planned.4.due_date', '2027-01-05')
            ->where('upcoming_planned.0.status', PlannedItem::STATUS_PENDING));
});

test('trend returns the last 7 days including days with no spending', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();
    Expense::factory()->for($user)->create(['amount' => 100, 'date' => '2026-12-10']);
    Expense::factory()->for($user)->create(['amount' => 50, 'date' => '2026-12-10']);
    Expense::factory()->for($user)->create(['amount' => 200, 'date' => '2026-12-04']);
    Expense::factory()->for($user)->create(['amount' => 999, 'date' => '2026-12-03']); // outside the 7-day window

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->has('trend', 7)
            ->where('trend.0.date', '2026-12-04')
            ->where('trend.0.spent', 200)
            ->where('trend.1.date', '2026-12-05')
            ->where('trend.1.spent', 0)
            ->where('trend.6.date', '2026-12-10')
            ->where('trend.6.spent', 150));
});

test('category_breakdown groups this month by category', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();
    $food = $user->categories()->where('name', 'Food')->first();
    Expense::factory()->for($user)->create(['amount' => 300, 'date' => '2026-12-01', 'category_id' => $food->id]);
    Expense::factory()->for($user)->create(['amount' => 200, 'date' => '2026-12-31', 'category_id' => $food->id]);
    Expense::factory()->for($user)->create(['amount' => 100, 'date' => '2026-12-05', 'category_id' => null]);
    Expense::factory()->for($user)->create(['amount' => 5000, 'date' => '2026-11-05', 'category_id' => $food->id]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->has('category_breakdown', 2)
            ->where('category_breakdown.0.name', 'Food')
            ->where('category_breakdown.0.spent', 500)
            ->where('category_breakdown.1.name', 'Uncategorized')
            ->where('category_breakdown.1.spent', 100));
});
