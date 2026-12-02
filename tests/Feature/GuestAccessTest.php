<?php

use App\Models\Category;
use App\Models\Expense;
use App\Models\Income;
use App\Models\PlannedItem;
use App\Models\RecurringExpense;

it('redirects guests to login for every app route', function (string $method, Closure $url) {
    $this->{$method}($url())->assertRedirect(route('login'));
})->with([
    'dashboard' => ['get', fn () => route('dashboard')],
    'calendar' => ['get', fn () => route('calendar')],
    'budget index' => ['get', fn () => route('budget.index')],
    'budget update' => ['put', fn () => route('budget.update')],
    'incomes store' => ['post', fn () => route('incomes.store')],
    'incomes update' => ['put', fn () => route('incomes.update', Income::factory()->create())],
    'incomes destroy' => ['delete', fn () => route('incomes.destroy', Income::factory()->create())],
    'expenses index' => ['get', fn () => route('expenses.index')],
    'expenses store' => ['post', fn () => route('expenses.store')],
    'expenses update' => ['put', fn () => route('expenses.update', Expense::factory()->create())],
    'expenses destroy' => ['delete', fn () => route('expenses.destroy', Expense::factory()->create())],
    'categories index' => ['get', fn () => route('categories.index')],
    'categories store' => ['post', fn () => route('categories.store')],
    'categories update' => ['put', fn () => route('categories.update', Category::factory()->create())],
    'categories destroy' => ['delete', fn () => route('categories.destroy', Category::factory()->create())],
    'planner index' => ['get', fn () => route('planner.index')],
    'planned store' => ['post', fn () => route('planned-items.store')],
    'planned update' => ['put', fn () => route('planned-items.update', PlannedItem::factory()->create())],
    'planned destroy' => ['delete', fn () => route('planned-items.destroy', PlannedItem::factory()->create())],
    'planned complete' => ['post', fn () => route('planned-items.complete', PlannedItem::factory()->create())],
    'recurring index' => ['get', fn () => route('recurring.index')],
    'recurring store' => ['post', fn () => route('recurring.store')],
    'recurring update' => ['put', fn () => route('recurring.update', RecurringExpense::factory()->create())],
    'recurring destroy' => ['delete', fn () => route('recurring.destroy', RecurringExpense::factory()->create())],
    'reports' => ['get', fn () => route('reports.index')],
]);

it('lets guests see the welcome page', function () {
    $this->get(route('home'))->assertOk();
});
