<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RecurringExpenseGenerator;
use Illuminate\Console\Command;

/**
 * Optional: the app already generates lazily on page load (see the
 * 'recurring' middleware). This is for hosts where a scheduler does run.
 */
class GenerateRecurringExpenses extends Command
{
    protected $signature = 'expenses:generate-recurring';

    protected $description = 'Create due recurring expenses for all users for the current month';

    public function handle(RecurringExpenseGenerator $generator): int
    {
        $total = 0;

        User::query()->whereHas('recurringExpenses')->chunkById(100, function ($users) use ($generator, &$total) {
            foreach ($users as $user) {
                $total += $generator->generateDue($user);
            }
        });

        $this->info("Created {$total} recurring expense(s).");

        return self::SUCCESS;
    }
}
