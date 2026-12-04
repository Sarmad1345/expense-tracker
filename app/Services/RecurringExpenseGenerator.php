<?php

namespace App\Services;

use App\Models\RecurringExpense;
use App\Models\RecurringIncome;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates due Expense rows for a user's active recurring expenses
 * (weekly, biweekly, monthly, yearly) and monthly recurring incomes.
 */
class RecurringExpenseGenerator
{
    /**
     * @return int number of items created
     */
    public function generateDue(User $user, ?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $month = $today->format('Y-m');

        $candidates = $user->recurringExpenses()
            ->where('active', true)
            ->get();

        $created = 0;

        foreach ($candidates as $recurring) {
            $frequency = $recurring->frequency ?? 'monthly';

            if ($frequency === 'monthly') {
                if ($recurring->last_generated_month === $month) {
                    continue;
                }

                $day = min($recurring->day_of_month, $today->daysInMonth);
                if ($day > $today->day) {
                    continue;
                }

                $created += DB::transaction(function () use ($recurring, $user, $today, $day, $month) {
                    $fresh = RecurringExpense::query()->lockForUpdate()->find($recurring->id);
                    if (! $fresh || ! $fresh->active || $fresh->last_generated_month === $month) {
                        return 0;
                    }

                    $user->expenses()->create([
                        'category_id' => $fresh->category_id,
                        'recurring_expense_id' => $fresh->id,
                        'amount' => $fresh->amount,
                        'date' => $today->copy()->setDay($day)->toDateString(),
                        'note' => $fresh->title,
                        'payment_method' => $fresh->payment_method,
                    ]);

                    $fresh->update(['last_generated_month' => $month]);

                    return 1;
                });

                continue;
            }

            if (! $recurring->next_run_date || $recurring->next_run_date->gt($today)) {
                continue;
            }

            $created += DB::transaction(function () use ($recurring, $user, $today) {
                $fresh = RecurringExpense::query()->lockForUpdate()->find($recurring->id);
                if (! $fresh || ! $fresh->active || ! $fresh->next_run_date || $fresh->next_run_date->gt($today)) {
                    return 0;
                }

                $due = $fresh->next_run_date->copy();
                $user->expenses()->create([
                    'category_id' => $fresh->category_id,
                    'recurring_expense_id' => $fresh->id,
                    'amount' => $fresh->amount,
                    'date' => $due->toDateString(),
                    'note' => $fresh->title,
                    'payment_method' => $fresh->payment_method,
                ]);

                $next = $due->copy();
                while ($next->lte($today)) {
                    $next = RecurringExpense::advanceDate($next, $fresh->frequency ?? 'monthly');
                }

                $fresh->update([
                    'next_run_date' => $next->toDateString(),
                    'last_generated_month' => $today->format('Y-m'),
                ]);

                return 1;
            });
        }

        $created += $this->generateDueIncomes($user, $today);

        return $created;
    }

    /**
     * Creates this month's Income rows for a user's active recurring incomes
     * once their day_of_month has arrived.
     */
    public function generateDueIncomes(User $user, ?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $month = $today->format('Y-m');

        $candidates = $user->recurringIncomes()
            ->where('active', true)
            ->where(fn ($q) => $q->whereNull('last_generated_month')->orWhere('last_generated_month', '!=', $month))
            ->get();

        $created = 0;

        foreach ($candidates as $recurring) {
            $day = min($recurring->day_of_month, $today->daysInMonth);
            if ($day > $today->day) {
                continue;
            }

            $created += DB::transaction(function () use ($recurring, $user, $today, $day, $month) {
                $fresh = RecurringIncome::query()->lockForUpdate()->find($recurring->id);
                if (! $fresh || ! $fresh->active || $fresh->last_generated_month === $month) {
                    return 0;
                }

                $user->incomes()->create([
                    'amount' => $fresh->amount,
                    'date' => $today->copy()->setDay($day)->toDateString(),
                    'source' => $fresh->source,
                    'note' => $fresh->note,
                ]);

                $fresh->update(['last_generated_month' => $month]);

                return 1;
            });
        }

        return $created;
    }
}
