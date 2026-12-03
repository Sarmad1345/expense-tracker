<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Notifications\DailyReminderNotification;
use App\Services\ReminderDigest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RemindersController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $digest = ReminderDigest::for($user);

        return Inertia::render('settings/Reminders', [
            'preferences' => [
                'email_reminders_enabled' => (bool) $user->email_reminders_enabled,
                'push_reminders_enabled' => (bool) $user->push_reminders_enabled,
                'reminder_budget_alerts' => (bool) $user->reminder_budget_alerts,
                'reminder_udhaar_due' => (bool) $user->reminder_udhaar_due,
                'reminder_planned_due' => (bool) $user->reminder_planned_due,
                'reminder_recurring_due' => (bool) $user->reminder_recurring_due,
            ],
            'previewLines' => ReminderDigest::toLines($digest),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email_reminders_enabled' => ['required', 'boolean'],
            'push_reminders_enabled' => ['required', 'boolean'],
            'reminder_budget_alerts' => ['required', 'boolean'],
            'reminder_udhaar_due' => ['required', 'boolean'],
            'reminder_planned_due' => ['required', 'boolean'],
            'reminder_recurring_due' => ['required', 'boolean'],
        ]);

        $request->user()->update($data);

        return back()->with('status', 'reminders-updated');
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $digest = ReminderDigest::for($user);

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

        $user->notify(new DailyReminderNotification($digest));

        return back()->with('status', 'test-email-sent');
    }

    public function pending(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->push_reminders_enabled) {
            return response()->json(['enabled' => false, 'lines' => [], 'count' => 0]);
        }

        $lines = ReminderDigest::toLines(ReminderDigest::for($user));

        return response()->json([
            'enabled' => true,
            'lines' => $lines,
            'count' => count($lines),
        ]);
    }
}
