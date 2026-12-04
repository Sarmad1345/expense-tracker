<?php

use App\Models\Budget;
use App\Models\User;
use App\Services\MonthSummary;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->user = User::factory()->create();
    $this->goal = $this->user->savingsGoals()->create(['name' => 'Bike', 'target_amount' => 1000, 'target_date' => '2027-03-31']);
});

it('adds and withdraws money and works out the monthly amount', function () {
    $url = route('savings.entries.store', $this->goal);

    $this->actingAs($this->user)->post($url, ['direction' => 'add', 'amount' => 300, 'date' => '2026-12-10'])->assertSessionHasNoErrors();
    $this->actingAs($this->user)->post($url, ['direction' => 'withdraw', 'amount' => 100, 'date' => '2026-12-10'])->assertSessionHasNoErrors();
    $this->actingAs($this->user)->post($url, ['direction' => 'withdraw', 'amount' => 201, 'date' => '2026-12-10'])->assertSessionHasErrors('amount');

    $this->actingAs($this->user)
        ->get(route('savings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('savings/Index')
            ->where('goals.0.saved', 200)
            ->where('goals.0.monthly_needed', 200)); // 800 over Dec..Mar
});

it('blocks other users', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('savings.entries.store', $this->goal), ['direction' => 'add', 'amount' => 1, 'date' => '2026-12-10'])
        ->assertForbidden();
});

it('adjusts the monthly balance only when affects_budget is enabled', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 10000]);
    $url = route('savings.entries.store', $this->goal);

    // Without affects_budget: monthly balance stays 10000
    $this->actingAs($this->user)->post($url, [
        'direction' => 'add',
        'amount' => 1500,
        'date' => '2026-12-10',
    ])->assertSessionHasNoErrors();

    $summary = MonthSummary::for($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-10'));
    expect($summary['savings_adjustment'])->toEqual(0)
        ->and($summary['remaining'])->toEqual(10000);

    // With affects_budget: depositing lowers balance, withdrawing restores it
    $this->actingAs($this->user)->post($url, [
        'direction' => 'add',
        'amount' => 2000,
        'date' => '2026-12-10',
        'affects_budget' => true,
    ])->assertSessionHasNoErrors();

    $summary = MonthSummary::for($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-10'));
    expect($summary['savings_adjustment'])->toEqual(-2000)
        ->and($summary['remaining'])->toEqual(8000);

    $this->actingAs($this->user)->post($url, [
        'direction' => 'withdraw',
        'amount' => 500,
        'date' => '2026-12-10',
        'affects_budget' => true,
    ])->assertSessionHasNoErrors();

    $summary = MonthSummary::for($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-10'));
    expect($summary['savings_adjustment'])->toEqual(-1500)
        ->and($summary['remaining'])->toEqual(8500);
});
