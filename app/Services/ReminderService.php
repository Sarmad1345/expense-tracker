<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\DailyReminderNotification;

class ReminderService
{
    /** @return array<string, mixed> */
    public function getSettings(User $actor): array
    {
        $digest = ReminderDigest::for($actor);

        return [
            'preferences' => [
                'email_reminders_enabled' => (bool) $actor->email_reminders_enabled,
                'push_reminders_enabled' => (bool) $actor->push_reminders_enabled,
                'reminder_budget_alerts' => (bool) $actor->reminder_budget_alerts,
                'reminder_udhaar_due' => (bool) $actor->reminder_udhaar_due,
                'reminder_planned_due' => (bool) $actor->reminder_planned_due,
                'reminder_recurring_due' => (bool) $actor->reminder_recurring_due,
            ],
            'previewLines' => ReminderDigest::toLines($digest),
        ];
    }

    /** @param array<string, bool> $data */
    public function updatePreferences(array $data, User $actor): void
    {
        $actor->update($data);
    }

    public function sendTestEmail(User $actor): void
    {
        $digest = ReminderDigest::for($actor);

        if (! ReminderDigest::hasItems($digest)) {
            $digest = [
                'budget_alerts' => [[
                    'level' => 'warning',
                    'name' => 'Sample Budget',
                    'spent' => 8000,
                    'limit' => 10000,
                    'percent' => 80,
                ]],
                'udhaar_due' => [],
                'planned_due' => [],
                'recurring_due' => [],
            ];
        }

        $actor->notify(new DailyReminderNotification($digest));
    }

    /** @return array<string, mixed> */
    public function getPending(User $actor): array
    {
        if (! $actor->push_reminders_enabled) {
            return ['enabled' => false, 'lines' => [], 'count' => 0];
        }

        $lines = ReminderDigest::toLines(ReminderDigest::for($actor));

        return [
            'enabled' => true,
            'lines' => $lines,
            'count' => count($lines),
        ];
    }
}
