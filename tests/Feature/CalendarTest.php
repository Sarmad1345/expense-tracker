<?php

use App\Models\Expense;
use App\Models\Income;
use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('has one entry per day of the month', function (string $month, int $days, string $last) {
    $this->actingAs($this->user)
        ->get(route('calendar', ['month' => $month]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/Index')
            ->where('month', $month)
            ->has('days', $days)
            ->has("days.{$month}-01")
            ->has("days.{$last}")
            ->where("days.{$last}.date", $last));
})->with([
    'december' => ['2026-12', 31, '2026-12-31'],
    'november' => ['2026-11', 30, '2026-11-30'],
    'february' => ['2026-02', 28, '2026-02-28'],
    'leap february' => ['2028-02', 29, '2028-02-29'],
]);

it('totals spending, income and plans per day', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-01']);
    Expense::factory()->for($this->user)->create(['amount' => 250.5, 'date' => '2026-11-01']);
    Expense::factory()->for($this->user)->create(['amount' => 40, 'date' => '2026-11-30']);
    Expense::factory()->for($this->user)->create(['amount' => 999, 'date' => '2026-12-01']); // next month
    Expense::factory()->create(['amount' => 777, 'date' => '2026-11-01']);                   // other user
    Income::factory()->for($this->user)->create(['amount' => 5000, 'date' => '2026-11-30']);
    PlannedItem::factory()->for($this->user)->create(['due_date' => '2026-11-15']);
    PlannedItem::factory()->for($this->user)->done()->create(['due_date' => '2026-11-15']);

    $this->actingAs($this->user)
        ->get(route('calendar', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.2026-11-01.total_spent', 350.5)
            ->where('days.2026-11-01.count', 2)
            ->where('days.2026-11-01.total_added', 0)
            ->where('days.2026-11-30.total_spent', 40)
            ->where('days.2026-11-30.count', 1)
            ->where('days.2026-11-30.total_added', 5000)
            ->where('days.2026-11-15.planned_count', 2)
            ->where('days.2026-11-15.total_spent', 0)
            ->where('days.2026-11-02.count', 0)
            ->has('expenses', 3)
            ->has('incomes', 1)
            ->has('planned_items', 2)
            ->where('summary.spent', 390.5)
            ->has('categories', 8));
});

it('falls back to the current month for an invalid month', function (?string $month) {
    Carbon::setTestNow('2026-12-02 10:00:00');

    $this->actingAs($this->user)
        ->get(route('calendar', array_filter(['month' => $month])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2026-12')
            ->has('days', 31)
            ->where('summary.month', '2026-12'));
})->with([
    'missing' => [null],
    'garbage' => ['abc'],
    'month 13' => ['2026-13'],
    'month 00' => ['2026-00'],
    'full date' => ['2026-11-05'],
]);
