<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\BudgetAlerts;
use App\Services\MonthSummary;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->user = User::factory()->create();
    $this->user->budgets()->create(['year' => 2026, 'month' => 12, 'amount' => 10000]);
});

it('moves the monthly balance with udhaar by date', function () {
    $given = $this->user->loans()->create(['type' => 'given', 'person' => 'Ali', 'amount' => 3000, 'date' => '2026-12-01']);
    $taken = $this->user->loans()->create(['type' => 'taken', 'person' => 'Bilal', 'amount' => 5000, 'date' => '2026-12-31']);
    $given->payments()->create(['amount' => 1000, 'date' => '2026-12-05']);
    $taken->payments()->create(['amount' => 500, 'date' => '2027-01-02']);

    $other = User::factory()->create();
    $other->loans()->create(['type' => 'taken', 'person' => 'X', 'amount' => 999, 'date' => '2026-12-01']);

    $december = MonthSummary::for($this->user, Carbon::parse('2026-12-01'));
    expect($december['udhaar'])->toEqual(3000) // -3000 + 5000 + 1000
        ->and($december['total_available'])->toEqual(13000)
        ->and($december['remaining'])->toEqual(13000)
        ->and($december['spent'])->toEqual(0);

    expect(MonthSummary::for($this->user, Carbon::parse('2027-01-01'))['udhaar'])->toEqual(-500);
});

it('warns at 80 percent and flags 100 percent', function () {
    $food = $this->user->categories()->where('name', 'Food')->first();
    $food->update(['monthly_limit' => 1000]);
    Expense::factory()->for($this->user)->create(['amount' => 1000, 'date' => '2026-12-31', 'category_id' => $food->id]);
    Expense::factory()->for($this->user)->create(['amount' => 7000, 'date' => '2026-12-02', 'category_id' => null]);

    $alerts = BudgetAlerts::for($this->user, MonthSummary::for($this->user, Carbon::parse('2026-12-01')));

    expect($alerts)->toHaveCount(2)
        ->and($alerts[0])->toMatchArray(['name' => 'Food', 'level' => 'danger', 'percent' => 100])
        ->and($alerts[1])->toMatchArray(['name' => 'Monthly budget', 'level' => 'warning', 'percent' => 80]);
});

it('stays quiet below 80 percent', function () {
    Expense::factory()->for($this->user)->create(['amount' => 7999, 'date' => '2026-12-02']);

    expect(BudgetAlerts::for($this->user, MonthSummary::for($this->user, Carbon::parse('2026-12-01'))))->toBe([]);
});

it('downloads the monthly report as a pdf', function () {
    Expense::factory()->for($this->user)->create(['amount' => 250, 'date' => '2026-12-02', 'note' => 'milk']);
    $this->user->loans()->create(['type' => 'given', 'person' => 'Ali', 'amount' => 100, 'date' => '2026-12-01']);

    $response = $this->actingAs($this->user)->get(route('reports.pdf', ['month' => '2026-12']))
        ->assertOk()
        ->assertDownload('expense-report-2026-12.pdf');

    expect($response->getContent())->toStartWith('%PDF');
});

it('requires login for the pdf', function () {
    $this->get(route('reports.pdf'))->assertRedirect(route('login'));
});
