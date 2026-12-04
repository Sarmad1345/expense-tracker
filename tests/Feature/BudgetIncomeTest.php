<?php

use App\Models\Budget;
use App\Models\Income;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ---- Budget -------------------------------------------------------------

it('creates the budget for a month and then updates the same row', function () {
    $this->actingAs($this->user)
        ->put(route('budget.update'), ['month' => '2026-12', 'amount' => 50000])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->put(route('budget.update'), ['month' => '2026-12', 'amount' => 65000])
        ->assertSessionHasNoErrors();

    $budget = $this->user->budgets()->sole();
    expect($budget->year)->toBe(2026)
        ->and($budget->month)->toBe(12)
        ->and($budget->amount)->toEqual(65000);
});

it('keeps budgets for different months separate', function () {
    $this->actingAs($this->user)->put(route('budget.update'), ['month' => '2026-11', 'amount' => 1000]);
    $this->actingAs($this->user)->put(route('budget.update'), ['month' => '2026-12', 'amount' => 2000]);

    expect($this->user->budgets()->count())->toBe(2)
        ->and($this->user->budgets()->where('month', 11)->value('amount'))->toEqual(1000);
});

it('does not touch another user\'s budget for the same month', function () {
    $other = Budget::factory()->forMonth('2026-12')->create(['amount' => 777]);

    $this->actingAs($this->user)->put(route('budget.update'), ['month' => '2026-12', 'amount' => 2000]);

    expect($other->fresh()->amount)->toEqual(777)
        ->and(Budget::count())->toBe(2);
});

it('validates the budget', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->put(route('budget.update'), $payload)
        ->assertSessionHasErrors($field);

    expect(Budget::count())->toBe(0);
})->with([
    'missing month' => [['amount' => 100], 'month'],
    'bad month format' => [['month' => '12-2026', 'amount' => 100], 'month'],
    'negative amount' => [['month' => '2026-12', 'amount' => -1], 'amount'],
    'missing amount' => [['month' => '2026-12'], 'amount'],
]);

it('allows a zero budget', function () {
    $this->actingAs($this->user)
        ->put(route('budget.update'), ['month' => '2026-12', 'amount' => 0])
        ->assertSessionHasNoErrors();

    expect($this->user->budgets()->sole()->amount)->toEqual(0);
});

it('shows the budget page with previous_budget and the month incomes', function () {
    Budget::factory()->for($this->user)->forMonth('2026-11')->create(['amount' => 40000]);
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 45000]);
    Income::factory()->for($this->user)->create(['amount' => 1000, 'date' => '2026-12-01']);
    Income::factory()->for($this->user)->create(['amount' => 2000, 'date' => '2026-12-31']);
    Income::factory()->for($this->user)->create(['amount' => 9999, 'date' => '2026-11-30']);

    $this->actingAs($this->user)
        ->get(route('budget.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('budget/Index')
            ->where('month', '2026-12')
            ->where('budget', 45000)
            ->where('previous_budget', 40000)
            ->has('incomes', 2)
            ->where('incomes.0.date', '2026-12-31')
            ->where('summary.added', 3000)
            ->where('summary.total_available', 48000));
});

it('uses the year boundary for previous_budget', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 123]);

    $this->actingAs($this->user)
        ->get(route('budget.index', ['month' => '2027-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('budget', 0)
            ->where('previous_budget', 123));
});

it('sets previous_budget to null when missing or zero', function () {
    $this->actingAs($this->user)
        ->get(route('budget.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page->where('previous_budget', null));

    Budget::factory()->for($this->user)->forMonth('2026-11')->create(['amount' => 0]);

    $this->actingAs($this->user)
        ->get(route('budget.index', ['month' => '2026-12']))
        ->assertInertia(fn (Assert $page) => $page->where('previous_budget', null));
});

// ---- Incomes ------------------------------------------------------------

it('stores an income', function () {
    $this->actingAs($this->user)
        ->post(route('incomes.store'), ['amount' => 15000, 'date' => '2026-12-31', 'source' => 'Salary', 'note' => 'Dec'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $income = $this->user->incomes()->sole();
    expect($income->amount)->toEqual(15000)
        ->and($income->getRawOriginal('date'))->toBe('2026-12-31')
        ->and($income->source)->toBe('Salary')
        ->and($income->note)->toBe('Dec');
});

it('validates incomes', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->post(route('incomes.store'), array_merge(['amount' => 100, 'date' => '2026-12-01'], $payload))
        ->assertSessionHasErrors($field);

    expect(Income::count())->toBe(0);
})->with([
    'zero amount' => [['amount' => 0], 'amount'],
    'negative amount' => [['amount' => -10], 'amount'],
    'missing date' => [['date' => null], 'date'],
    'source too long' => [['source' => str_repeat('x', 101)], 'source'],
]);

it('updates an income and clears omitted optional fields', function () {
    $income = Income::factory()->for($this->user)->create(['amount' => 10, 'date' => '2026-12-01', 'source' => 'Gift', 'note' => 'n']);

    $this->actingAs($this->user)
        ->put(route('incomes.update', $income), ['amount' => 20, 'date' => '2026-12-05'])
        ->assertSessionHasNoErrors();

    expect($income->fresh())
        ->amount->toEqual(20)
        ->source->toBeNull()
        ->note->toBeNull()
        ->and($income->fresh()->date->toDateString())->toBe('2026-12-05');
});

it('deletes an income', function () {
    $income = Income::factory()->for($this->user)->create();

    $this->actingAs($this->user)->delete(route('incomes.destroy', $income))->assertRedirect();

    expect(Income::count())->toBe(0);
});

it('forbids updating or deleting another user\'s income', function () {
    $income = Income::factory()->create(['amount' => 10]);

    $this->actingAs($this->user)
        ->put(route('incomes.update', $income), ['amount' => 20, 'date' => '2026-12-05'])
        ->assertForbidden();
    $this->actingAs($this->user)
        ->delete(route('incomes.destroy', $income))
        ->assertForbidden();

    expect($income->fresh()->amount)->toEqual(10);
});

it('exposes previous_remaining for carry-forward and generates recurring incomes', function () {
    \Illuminate\Support\Carbon::setTestNow('2026-12-10 09:00:00');
    Budget::factory()->for($this->user)->forMonth('2026-11')->create(['amount' => 10000]);
    \App\Models\Expense::factory()->for($this->user)->create(['amount' => 3500, 'date' => '2026-11-15']);

    $this->actingAs($this->user)
        ->post(route('recurring-incomes.store'), [
            'source' => 'Salary',
            'amount' => 50000,
            'day_of_month' => 5,
            'active' => true,
            'include_this_month' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->user->incomes()->where('source', 'Salary')->sole()->amount)->toEqual(50000);

    $this->actingAs($this->user)
        ->get(route('budget.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('previous_remaining', 6500)
            ->has('recurring_incomes', 1));

    \Illuminate\Support\Carbon::setTestNow();
});
