<?php

use App\Models\Budget;
use App\Models\Expense;
use App\Models\Income;
use App\Models\PlannedItem;
use App\Models\User;
use App\Services\MonthSummary;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function summaryFor(User $user, string $month, string $today): array
{
    return MonthSummary::for($user, Carbon::parse($month.'-01'), Carbon::parse($today));
}

it('computes remaining as budget + added - spent', function () {
    Budget::factory()->for($this->user)->forMonth('2026-11')->create(['amount' => 10000]);
    Income::factory()->for($this->user)->create(['amount' => 2500, 'date' => '2026-11-05']);
    Income::factory()->for($this->user)->create(['amount' => 500, 'date' => '2026-11-20']);
    Expense::factory()->for($this->user)->create(['amount' => 1200, 'date' => '2026-11-02']);
    Expense::factory()->for($this->user)->create(['amount' => 300.50, 'date' => '2026-11-15']);

    $s = summaryFor($this->user, '2026-11', '2026-12-02');

    expect($s['budget'])->toEqual(10000)
        ->and($s['added'])->toEqual(3000)
        ->and($s['total_available'])->toEqual(13000)
        ->and($s['spent'])->toEqual(1500.50)
        ->and($s['remaining'])->toEqual(11499.50)
        ->and($s['month'])->toBe('2026-11')
        ->and($s['label'])->toBe('November 2026')
        ->and($s['start'])->toBe('2026-11-01')
        ->and($s['end'])->toBe('2026-11-30');
});

it('includes the first and last day of the month', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-01']);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-30']);
    Income::factory()->for($this->user)->create(['amount' => 50, 'date' => '2026-11-30']);
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 70, 'due_date' => '2026-11-30']);

    $s = summaryFor($this->user, '2026-11', '2026-12-02');

    expect($s['spent'])->toEqual(300)
        ->and($s['added'])->toEqual(50)
        ->and($s['planned_pending'])->toEqual(70);
});

it('includes the 31st in a 31-day month and Feb 28 in February', function () {
    Expense::factory()->for($this->user)->create(['amount' => 31, 'date' => '2026-12-31']);
    Expense::factory()->for($this->user)->create(['amount' => 28, 'date' => '2026-02-28']);

    expect(summaryFor($this->user, '2026-12', '2026-12-02')['spent'])->toEqual(31)
        ->and(summaryFor($this->user, '2026-02', '2026-12-02')['spent'])->toEqual(28);
});

it('excludes other months and other users', function () {
    Budget::factory()->for($this->user)->forMonth('2026-10')->create(['amount' => 999]);
    Expense::factory()->for($this->user)->create(['amount' => 10, 'date' => '2026-10-31']);
    Expense::factory()->for($this->user)->create(['amount' => 20, 'date' => '2026-12-01']);
    Income::factory()->for($this->user)->create(['amount' => 30, 'date' => '2026-12-01']);
    Expense::factory()->create(['amount' => 40, 'date' => '2026-11-15']); // another user
    Budget::factory()->forMonth('2026-11')->create(['amount' => 5000]);   // another user

    $s = summaryFor($this->user, '2026-11', '2026-12-02');

    expect($s['budget'])->toEqual(0)
        ->and($s['spent'])->toEqual(0)
        ->and($s['added'])->toEqual(0)
        ->and($s['remaining'])->toEqual(0);
});

it('computes the daily limit from remaining plus today spent over days left', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 30000]);
    Expense::factory()->for($this->user)->create(['amount' => 1000, 'date' => '2026-12-01']);
    Expense::factory()->for($this->user)->create(['amount' => 600, 'date' => '2026-12-10']);
    Expense::factory()->for($this->user)->create(['amount' => 400, 'date' => '2026-12-10']);

    $s = summaryFor($this->user, '2026-12', '2026-12-10');

    // days left including today: 31 - 10 + 1 = 22
    // remaining = 30000 - 2000 = 28000; + today 1000 = 29000; / 22
    expect($s['days_in_month'])->toBe(31)
        ->and($s['days_left'])->toBe(22)
        ->and($s['today_spent'])->toEqual(1000)
        ->and($s['remaining'])->toEqual(28000)
        ->and($s['daily_limit'])->toEqual(round(29000 / 22, 2))
        ->and($s['over_daily_limit'])->toBeFalse();
});

it('flags spending over the daily limit', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 3100]);
    Expense::factory()->for($this->user)->create(['amount' => 500, 'date' => '2026-12-01']);

    $s = summaryFor($this->user, '2026-12', '2026-12-01');

    expect($s['days_left'])->toBe(31)
        ->and($s['daily_limit'])->toEqual(100)
        ->and($s['today_spent'])->toEqual(500)
        ->and($s['over_daily_limit'])->toBeTrue();
});

it('has one day left on the last day of the month', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 1000]);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-12-31']);

    $s = summaryFor($this->user, '2026-12', '2026-12-31');

    expect($s['days_left'])->toBe(1)
        ->and($s['today_spent'])->toEqual(200)
        ->and($s['daily_limit'])->toEqual(1000);
});

it('has no days left and no daily limit for a past month', function () {
    Budget::factory()->for($this->user)->forMonth('2026-11')->create(['amount' => 1000]);

    $s = summaryFor($this->user, '2026-11', '2026-12-02');

    expect($s['days_left'])->toBe(0)
        ->and($s['daily_limit'])->toBeNull()
        ->and($s['today_spent'])->toBeNull()
        ->and($s['over_daily_limit'])->toBeFalse();
});

it('treats a future month as fully remaining', function () {
    Budget::factory()->for($this->user)->forMonth('2027-01')->create(['amount' => 3100]);

    $s = summaryFor($this->user, '2027-01', '2026-12-02');

    expect($s['days_left'])->toBe(31)
        ->and($s['today_spent'])->toBeNull()
        ->and($s['daily_limit'])->toEqual(100);
});

it('only counts pending planned items in that month', function () {
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 1000, 'due_date' => '2026-12-05']);
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 250, 'due_date' => '2026-12-31']);
    PlannedItem::factory()->for($this->user)->done()->create(['estimated_amount' => 4000, 'due_date' => '2026-12-06']);
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 8000, 'due_date' => '2027-01-01']);
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 9000, 'due_date' => '2026-11-30']);
    PlannedItem::factory()->create(['estimated_amount' => 7000, 'due_date' => '2026-12-05']); // other user

    expect(summaryFor($this->user, '2026-12', '2026-12-02')['planned_pending'])->toEqual(1250);
});

it('computes the projected balance as remaining minus pending plans', function () {
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 20000]);
    Income::factory()->for($this->user)->create(['amount' => 5000, 'date' => '2026-12-01']);
    Expense::factory()->for($this->user)->create(['amount' => 3000, 'date' => '2026-12-02']);
    PlannedItem::factory()->for($this->user)->create(['estimated_amount' => 4500, 'due_date' => '2026-12-20']);

    $s = summaryFor($this->user, '2026-12', '2026-12-02');

    expect($s['remaining'])->toEqual(22000)
        ->and($s['planned_pending'])->toEqual(4500)
        ->and($s['projected_balance'])->toEqual(17500);
});

it('uses the current date when no today is passed', function () {
    Carbon::setTestNow('2026-12-10 15:30:00');
    Budget::factory()->for($this->user)->forMonth('2026-12')->create(['amount' => 2200]);

    $s = MonthSummary::for($this->user, Carbon::parse('2026-12-01'));

    expect($s['days_left'])->toBe(22)
        ->and($s['daily_limit'])->toEqual(100);
});

it('parses valid months and falls back for invalid ones', function () {
    Carbon::setTestNow('2026-12-10 15:30:00');

    expect(MonthSummary::parseMonth('2026-03')->toDateTimeString())->toBe('2026-03-01 00:00:00')
        ->and(MonthSummary::parseMonth('2026-13')->toDateString())->toBe('2026-12-01')
        ->and(MonthSummary::parseMonth('garbage')->toDateString())->toBe('2026-12-01')
        ->and(MonthSummary::parseMonth(null)->toDateString())->toBe('2026-12-01');
});
