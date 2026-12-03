<?php

namespace App\Notifications;

use App\Services\ReminderDigest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyReminderNotification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $digest */
    public function __construct(public readonly array $digest) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Expense Tracker: Daily Reminders')
            ->greeting('Hi '.$notifiable->name.',')
            ->line('Here is your daily summary of due items and budget alerts:');

        foreach (ReminderDigest::toLines($this->digest) as $line) {
            $mail->line('• '.$line);
        }

        return $mail
            ->action('Open Dashboard', url('/dashboard'))
            ->line('You can adjust your reminder preferences anytime in Settings.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'lines' => ReminderDigest::toLines($this->digest),
            'digest' => $this->digest,
        ];
    }
}
