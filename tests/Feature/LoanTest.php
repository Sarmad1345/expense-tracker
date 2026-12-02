<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->loan = $this->user->loans()->create(['type' => 'given', 'person' => 'Ali', 'amount' => 1000, 'date' => '2026-12-01']);
});

it('shows remaining amounts and totals', function () {
    $this->user->loans()->create(['type' => 'taken', 'person' => 'Bilal', 'amount' => 400, 'date' => '2026-12-02']);
    $this->loan->payments()->create(['amount' => 250, 'date' => '2026-12-03']);

    $this->actingAs($this->user)
        ->get(route('loans.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('loans/Index')
            ->has('loans', 2)
            ->where('totals.to_receive', 750)
            ->where('totals.to_pay', 400));
});

it('records payments but never more than remaining', function () {
    $this->actingAs($this->user)
        ->post(route('loans.pay', $this->loan), ['amount' => 1000.01, 'date' => '2026-12-05'])
        ->assertSessionHasErrors('amount');

    $this->actingAs($this->user)
        ->post(route('loans.pay', $this->loan), ['amount' => 1000, 'date' => '2026-12-05'])
        ->assertSessionHasNoErrors();

    expect($this->loan->fresh()->remaining())->toEqual(0);
});

it('blocks other users', function () {
    $payment = $this->loan->payments()->create(['amount' => 10, 'date' => '2026-12-03']);
    $other = User::factory()->create();

    $this->actingAs($other)->post(route('loans.pay', $this->loan), ['amount' => 1, 'date' => '2026-12-05'])->assertForbidden();
    $this->actingAs($other)->delete(route('loans.payments.destroy', [$this->loan, $payment]))->assertForbidden();
    $this->actingAs($other)->delete(route('loans.destroy', $this->loan))->assertForbidden();
});
