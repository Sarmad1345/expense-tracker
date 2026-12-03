<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\DailyReminderNotification;
use App\Services\ReminderDigest;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendReminders extends Command
{
    protected $signature = 'reminders:send {--force : Send even if already reminded today}';

    protected $description = 'Send daily email reminders for budget alerts, udhaar due dates, planned items, and recurring bills';

    public function handle(): int
    {
        $today = Carbon::today();
        $todayStr = $today->toDateString();
        $sent = 0;

        $query = User::query()->where('email_reminders_enabled', true);

        if (! $this->option('force')) {
            $query->where(function ($q) use ($todayStr) {
                $q->whereNull('last_reminded_on')
                    ->orWhere('last_reminded_on', '<', $todayStr);
            });
        }

        $query->chunkById(100, function ($users) use ($today, $todayStr, &$sent) {
            foreach ($users as $user) {
                $digest = ReminderDigest::for($user, $today);

                if (! ReminderDigest::hasItems($digest)) {
                    continue;
                }

                $user->notify(new DailyReminderNotification($digest));
                $user->forceFill(['last_reminded_on' => $todayStr])->save();
                $sent++;
            }
        });

        $this->info("Sent {$sent} reminder email(s).");

        return self::SUCCESS;
    }
}
