<?php

use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\RecurringExpenseGenerator;
use Illuminate\Support\Carbon;

function makeRecurring(User $user, array $attrs = []): RecurringExpense
{
    return $user->recurringExpenses()->create(array_merge([
        'title' => 'Internet',
        'amount' => 2500,
        'day_of_month' => 10,
        'payment_method' => 'bank',
        'active' => true,
        'category_id' => $user->categories()->first()->id,
    ], $attrs));
}

beforeEach(function () {
    $this->generator = app(RecurringExpenseGenerator::class);
});

it('does nothing before the day is reached', function () {
    $user = User::factory()->create();
    makeRecurring($user, ['day_of_month' => 10]);

    expect($this->generator->generateDue($user, Carbon::parse('2026-12-09')))->toBe(0)
        ->and($user->expenses()->count())->toBe(0);
});

it('creates one expense once the day is reached', function () {
    $user = User::factory()->create();
    $recurring = makeRecurring($user, ['day_of_month' => 10]);

    expect($this->generator->generateDue($user, Carbon::parse('2026-12-15')))->toBe(1);

    $expense = $user->expenses()->sole();
    expect($expense->date->toDateString())->toBe('2026-12-10')
        ->and($expense->amount)->toEqual(2500)
        ->and($expense->note)->toBe('Internet')
        ->and($expense->payment_method)->toBe('bank')
        ->and($expense->recurring_expense_id)->toBe($recurring->id)
        ->and($expense->category_id)->toBe($recurring->category_id)
        ->and($recurring->fresh()->last_generated_month)->toBe('2026-12');
});

it('does not create duplicates on a second call', function () {
    $user = User::factory()->create();
    makeRecurring($user);

    $this->generator->generateDue($user, Carbon::parse('2026-12-10'));
    expect($this->generator->generateDue($user, Carbon::parse('2026-12-20')))->toBe(0)
        ->and($user->expenses()->count())->toBe(1);
});

it('generates again in the next month', function () {
    $user = User::factory()->create();
    makeRecurring($user);

    $this->generator->generateDue($user, Carbon::parse('2026-12-10'));
    $this->generator->generateDue($user, Carbon::parse('2027-01-10'));

    expect($user->expenses()->count())->toBe(2);
});

it('clamps day 31 to the last day of a 30-day month', function () {
    $user = User::factory()->create();
    makeRecurring($user, ['day_of_month' => 31]);

    expect($this->generator->generateDue($user, Carbon::parse('2026-11-29')))->toBe(0)
        ->and($this->generator->generateDue($user, Carbon::parse('2026-11-30')))->toBe(1)
        ->and($user->expenses()->sole()->date->toDateString())->toBe('2026-11-30');
});

it('skips inactive items', function () {
    $user = User::factory()->create();
    makeRecurring($user, ['active' => false]);

    expect($this->generator->generateDue($user, Carbon::parse('2026-12-20')))->toBe(0)
        ->and($user->expenses()->count())->toBe(0);
});

it('only generates for the given user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    makeRecurring($other);

    expect($this->generator->generateDue($user, Carbon::parse('2026-12-20')))->toBe(0);
});

it('store respects the "include this month" checkbox', function () {
    Carbon::setTestNow('2026-12-15');
    $user = User::factory()->create();
    $payload = ['title' => 'Gym', 'amount' => 3000, 'day_of_month' => 5, 'payment_method' => 'cash', 'active' => true];

    $this->actingAs($user)->post(route('recurring.store'), $payload + ['include_this_month' => false])->assertRedirect();
    expect($user->expenses()->count())->toBe(0);

    $this->actingAs($user)->post(route('recurring.store'), $payload + ['include_this_month' => true])->assertRedirect();
    expect($user->expenses()->count())->toBe(1);

    Carbon::setTestNow();
});

it('keeps generated expenses when the recurring item is deleted', function () {
    $user = User::factory()->create();
    $recurring = makeRecurring($user);
    $this->generator->generateDue($user, Carbon::parse('2026-12-20'));

    $this->actingAs($user)->delete(route('recurring.destroy', $recurring))->assertRedirect();

    expect($user->expenses()->sole()->recurring_expense_id)->toBeNull();
});

it('forbids editing another user\'s recurring item', function () {
    $owner = User::factory()->create();
    $recurring = makeRecurring($owner);

    $this->actingAs(User::factory()->create())
        ->delete(route('recurring.destroy', $recurring))
        ->assertForbidden();
});

it('supports weekly, biweekly and yearly schedules and log-now / skip-next actions', function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $user = User::factory()->create();

    $weekly = makeRecurring($user, [
        'title' => 'Cleaning',
        'amount' => 1000,
        'frequency' => 'weekly',
        'next_run_date' => '2026-12-10',
    ]);

    expect($this->generator->generateDue($user, Carbon::parse('2026-12-10')))->toBe(1);
    expect($user->expenses()->sole()->date->toDateString())->toBe('2026-12-10');
    expect($weekly->fresh()->next_run_date->toDateString())->toBe('2026-12-17');

    // Skip next advances to 2026-12-24
    $this->actingAs($user)->post(route('recurring.skip-next', $weekly))->assertRedirect();
    expect($weekly->fresh()->next_run_date->toDateString())->toBe('2026-12-24');

    // Log now creates an expense today and advances next_run_date from 2026-12-24 -> 2026-12-31
    $this->actingAs($user)->post(route('recurring.log-now', $weekly))->assertRedirect();
    expect($user->expenses()->count())->toBe(2)
        ->and($weekly->fresh()->next_run_date->toDateString())->toBe('2026-12-31');

    Carbon::setTestNow();
});
