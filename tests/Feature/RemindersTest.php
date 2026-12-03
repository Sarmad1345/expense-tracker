<?php

use App\Models\Expense;
use App\Models\PlannedItem;
use App\Models\User;
use App\Notifications\DailyReminderNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->user = User::factory()->create()->fresh();
});

it('lets a user view and update reminder preferences', function () {
    $this->actingAs($this->user)
        ->get(route('reminders.edit'))
        ->assertOk();

    $this->actingAs($this->user)
        ->patch(route('reminders.update'), [
            'email_reminders_enabled' => false,
            'push_reminders_enabled' => true,
            'reminder_budget_alerts' => true,
            'reminder_udhaar_due' => false,
            'reminder_planned_due' => true,
            'reminder_recurring_due' => false,
        ])
        ->assertRedirect();

    $this->user->refresh();
    expect($this->user->email_reminders_enabled)->toBeFalse()
        ->and($this->user->push_reminders_enabled)->toBeTrue()
        ->and($this->user->reminder_udhaar_due)->toBeFalse()
        ->and($this->user->reminder_recurring_due)->toBeFalse();
});

it('sends daily reminder email once per day when items are due', function () {
    Notification::fake();

    $this->user->budgets()->create(['year' => 2026, 'month' => 12, 'amount' => 1000]);
    Expense::factory()->for($this->user)->create(['amount' => 850, 'date' => '2026-12-05']);

    $this->user->loans()->create([
        'type' => 'given',
        'person' => 'Ali',
        'amount' => 500,
        'date' => '2026-12-01',
        'due_date' => '2026-12-11',
    ]);

    $this->user->plannedItems()->create([
        'title' => 'Internet bill',
        'estimated_amount' => 2500,
        'due_date' => '2026-12-10',
        'status' => PlannedItem::STATUS_PENDING,
    ]);

    $this->user->recurringExpenses()->create([
        'title' => 'Gym',
        'amount' => 3000,
        'day_of_month' => 11,
        'payment_method' => 'cash',
        'active' => true,
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    Notification::assertSentTo($this->user, DailyReminderNotification::class, function ($notification) {
        $text = implode(' ', $notification->toArray($this->user)['lines']);

        return str_contains($text, 'Monthly budget')
            && str_contains($text, 'Ali')
            && str_contains($text, 'Internet bill')
            && str_contains($text, 'Gym');
    });

    // Running again the same day does not duplicate.
    Notification::fake();
    $this->artisan('reminders:send')->assertSuccessful();
    Notification::assertNothingSent();
});

it('skips email reminders when disabled or when nothing is due', function () {
    Notification::fake();

    $disabledUser = User::factory()->create(['email_reminders_enabled' => false]);
    $disabledUser->loans()->create([
        'type' => 'taken',
        'person' => 'Sara',
        'amount' => 400,
        'date' => '2026-12-01',
        'due_date' => '2026-12-10',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();
    Notification::assertNothingSent();
});

it('returns pending reminders for push notifications only when enabled', function () {
    $this->user->loans()->create([
        'type' => 'given',
        'person' => 'Bilal',
        'amount' => 1200,
        'date' => '2026-12-01',
        'due_date' => '2026-12-10',
    ]);

    $this->actingAs($this->user)
        ->getJson(route('reminders.pending'))
        ->assertOk()
        ->assertJsonPath('enabled', true)
        ->assertJsonPath('count', 1);

    $this->user->update(['push_reminders_enabled' => false]);

    $this->actingAs($this->user)
        ->getJson(route('reminders.pending'))
        ->assertOk()
        ->assertJson(['enabled' => false, 'lines' => [], 'count' => 0]);
});

it('can send a test reminder email from settings', function () {
    Notification::fake();

    $this->actingAs($this->user)
        ->post(route('reminders.test-email'))
        ->assertRedirect();

    Notification::assertSentTo($this->user, DailyReminderNotification::class);
});
