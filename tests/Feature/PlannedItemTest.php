<?php

use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;

function makePlan(User $user, array $attrs = []): PlannedItem
{
    return $user->plannedItems()->create(array_merge([
        'title' => 'Electricity bill',
        'estimated_amount' => 5000,
        'due_date' => '2026-12-20',
        'status' => PlannedItem::STATUS_PENDING,
        'category_id' => $user->categories()->first()->id,
    ], $attrs));
}

it('stores a planned item', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('planned-items.store'), [
        'title' => 'Car service',
        'estimated_amount' => 8000,
        'due_date' => '2026-12-18',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($user->plannedItems()->sole())
        ->title->toBe('Car service')
        ->status->toBe(PlannedItem::STATUS_PENDING);
});

it('rejects a category owned by another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post(route('planned-items.store'), [
        'title' => 'X',
        'estimated_amount' => 100,
        'due_date' => '2026-12-18',
        'category_id' => $other->categories()->first()->id,
    ])->assertSessionHasErrors('category_id');
});

it('completes a planned item by creating an expense', function () {
    $user = User::factory()->create();
    $plan = makePlan($user);

    $this->actingAs($user)->post(route('planned-items.complete', $plan), [
        'amount' => 5400,
        'date' => '2026-12-19',
        'payment_method' => 'jazzcash',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $expense = $user->expenses()->sole();
    $plan->refresh();

    expect($plan->status)->toBe(PlannedItem::STATUS_DONE)
        ->and($plan->expense_id)->toBe($expense->id)
        ->and($expense->amount)->toEqual(5400)
        ->and($expense->date->toDateString())->toBe('2026-12-19')
        ->and($expense->payment_method)->toBe('jazzcash')
        ->and($expense->note)->toBe('Electricity bill')
        ->and($expense->category_id)->toBe($plan->category_id);
});

it('defaults to the estimated amount and today when completing', function () {
    Carbon::setTestNow('2026-12-02');
    $user = User::factory()->create();
    $plan = makePlan($user);

    $this->actingAs($user)->post(route('planned-items.complete', $plan))->assertSessionHasNoErrors();

    expect($user->expenses()->sole())
        ->amount->toEqual(5000)
        ->date->toDateString()->toBe('2026-12-02');
    Carbon::setTestNow();
});

it('does not complete the same item twice', function () {
    $user = User::factory()->create();
    $plan = makePlan($user);

    $this->actingAs($user)->post(route('planned-items.complete', $plan));
    $this->actingAs($user)->post(route('planned-items.complete', $plan));

    expect($user->expenses()->count())->toBe(1);
});

it('validates the payment method', function () {
    $user = User::factory()->create();
    $plan = makePlan($user);

    $this->actingAs($user)->post(route('planned-items.complete', $plan), ['payment_method' => 'bitcoin'])
        ->assertSessionHasErrors('payment_method');
    expect($plan->fresh()->status)->toBe(PlannedItem::STATUS_PENDING);
});

it('forbids completing another user\'s item', function () {
    $plan = makePlan(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->post(route('planned-items.complete', $plan))
        ->assertForbidden();
});

it('keeps the expense when a done item is deleted', function () {
    $user = User::factory()->create();
    $plan = makePlan($user);
    $this->actingAs($user)->post(route('planned-items.complete', $plan));

    $this->actingAs($user)->delete(route('planned-items.destroy', $plan))->assertRedirect();

    expect(PlannedItem::count())->toBe(0)->and($user->expenses()->count())->toBe(1);
});

it('undo sets the item back to pending and removes its expense', function () {
    $user = User::factory()->create();
    $plan = makePlan($user);
    $this->actingAs($user)->post(route('planned-items.complete', $plan));

    $this->actingAs($user)->put(route('planned-items.update', $plan), ['status' => 'pending'])
        ->assertSessionHasNoErrors();

    $plan->refresh();
    expect($plan->status)->toBe(PlannedItem::STATUS_PENDING)
        ->and($plan->expense_id)->toBeNull()
        ->and($user->expenses()->count())->toBe(0);
});

it('includes pending plans in the projected balance', function () {
    Carbon::setTestNow('2026-12-02');
    $user = User::factory()->create();
    makePlan($user, ['estimated_amount' => 3000]);

    $this->actingAs($user)->get(route('planner.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('planner/Index')
            ->where('summary.planned_pending', 3000)
            ->has('pending', 1));
    Carbon::setTestNow();
});

it('moves overdue pending items of the user to today in the current month', function () {
    Carbon::setTestNow('2026-12-10');
    $user = User::factory()->create();
    $other = User::factory()->create();

    $overdue = makePlan($user, ['due_date' => '2026-11-25']);
    $doneOverdue = makePlan($user, ['due_date' => '2026-11-20', 'status' => PlannedItem::STATUS_DONE]);
    $otherOverdue = makePlan($other, ['due_date' => '2026-11-15']);

    $this->actingAs($user)
        ->post(route('planned-items.move-overdue'), ['month' => '2026-12'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($overdue->fresh()->due_date->toDateString())->toBe('2026-12-10')
        ->and($doneOverdue->fresh()->due_date->toDateString())->toBe('2026-11-20')
        ->and($otherOverdue->fresh()->due_date->toDateString())->toBe('2026-11-15');
    Carbon::setTestNow();
});
