<?php

use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 10:00:00');
    $this->user = User::factory()->create();
});

it('generates a due recurring expense when the dashboard is visited', function () {
    $recurring = RecurringExpense::factory()->for($this->user)->create(['day_of_month' => 10, 'amount' => 2500]);

    $this->actingAs($this->user)->get('/dashboard')->assertOk()->assertSessionHas('recurring_checked_on', '2026-12-15');

    $expense = $this->user->expenses()->sole();
    expect($expense->recurring_expense_id)->toBe($recurring->id)
        ->and($expense->date->toDateString())->toBe('2026-12-10')
        ->and($recurring->fresh()->last_generated_month)->toBe('2026-12');
});

it('does not generate items that are not yet due or inactive', function () {
    RecurringExpense::factory()->for($this->user)->create(['day_of_month' => 20]);
    RecurringExpense::factory()->for($this->user)->inactive()->create(['day_of_month' => 1]);

    $this->actingAs($this->user)->get('/dashboard')->assertOk();

    expect($this->user->expenses()->count())->toBe(0);
});

it('only checks once per session per day', function () {
    $this->actingAs($this->user)->get('/dashboard')->assertSessionHas('recurring_checked_on', '2026-12-15');

    // Created after today's check: the same session won't pick it up again today.
    RecurringExpense::factory()->for($this->user)->create(['day_of_month' => 1]);
    $this->get('/dashboard')->assertOk();
    $this->get('/expenses')->assertOk();
    expect($this->user->expenses()->count())->toBe(0);

    // Next day the check runs again.
    Carbon::setTestNow('2026-12-16 10:00:00');
    $this->get('/dashboard')->assertOk()->assertSessionHas('recurring_checked_on', '2026-12-16');
    expect($this->user->expenses()->count())->toBe(1);
});

it('never creates duplicates across repeated visits', function () {
    RecurringExpense::factory()->for($this->user)->create(['day_of_month' => 1]);

    $this->actingAs($this->user)->get('/dashboard');
    $this->flushSession();
    $this->get('/dashboard');
    Carbon::setTestNow('2026-12-20 10:00:00');
    $this->get('/calendar');

    expect($this->user->expenses()->count())->toBe(1);
});

it('does not generate on non-GET requests', function () {
    RecurringExpense::factory()->for($this->user)->create(['day_of_month' => 1]);

    $this->actingAs($this->user)
        ->put(route('budget.update'), ['month' => '2026-12', 'amount' => 100])
        ->assertSessionMissing('recurring_checked_on');

    expect($this->user->expenses()->count())->toBe(0);
});

it('only generates for the logged-in user', function () {
    $other = User::factory()->create();
    RecurringExpense::factory()->for($other)->create(['day_of_month' => 1]);

    $this->actingAs($this->user)->get('/dashboard');

    expect($other->expenses()->count())->toBe(0);
});
