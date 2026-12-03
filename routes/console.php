<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Best effort only: recurring expenses are also generated lazily on page load.
Schedule::command('expenses:generate-recurring')->dailyAt('00:10');
Schedule::command('reminders:send')->dailyAt('09:00');
