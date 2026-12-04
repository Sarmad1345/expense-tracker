<?php

use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->user = User::factory()->create();
});

it('creates an expense from one line', function (string $text, float $amount, ?string $category, ?string $note, string $date, string $method) {
    $this->actingAs($this->user)
        ->post(route('expenses.quick'), ['text' => $text])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('quick_added');

    $expense = $this->user->expenses()->sole();
    expect($expense->amount)->toEqual($amount)
        ->and($expense->category?->name)->toBe($category)
        ->and($expense->note)->toBe($note)
        ->and($expense->date->toDateString())->toBe($date)
        ->and($expense->payment_method)->toBe($method);
})->with([
    'amount first' => ['500 grocery milk', 500, 'Grocery', 'milk', '2026-12-10', 'cash'],
    'amount last, yesterday, wallet' => ['petrol kal jazzcash 1,200', 1200, 'Petrol', null, '2026-12-09', 'jazzcash'],
    'thousands shorthand' => ['2.5k Food', 2500, 'Food', null, '2026-12-10', 'cash'],
    'number inside note' => ['300 sugar 2 kg', 300, null, 'sugar 2 kg', '2026-12-10', 'cash'],
]);

it('attaches hashtags parsed from quick add text', function () {
    $this->actingAs($this->user)
        ->post(route('expenses.quick'), ['text' => '450 grocery milk #home #urgent'])
        ->assertSessionHasNoErrors();

    $expense = $this->user->expenses()->sole();
    expect($expense->note)->toBe('milk')
        ->and($expense->category?->name)->toBe('Grocery')
        ->and($expense->tags->pluck('name')->sort()->values()->all())->toBe(['home', 'urgent']);
});

it('rejects a line without a usable amount', function (string $text) {
    $this->actingAs($this->user)
        ->post(route('expenses.quick'), ['text' => $text])
        ->assertSessionHasErrors('text');

    expect($this->user->expenses()->count())->toBe(0);
})->with(['grocery milk', '0 grocery', 'bought 2 eggs today please']);
