<?php

namespace App\Services;

use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates this month's Expense rows for a user's active recurring expenses
 * once their day_of_month has arrived.
 *
 * - day_of_month is clamped to the month length (31 -> 30 in a 30-day month).
 * - last_generated_month ("YYYY-MM") makes it idempotent: at most one expense
 *   per recurring item per month.
 * - Missed earlier months are NOT back-filled; only the current month counts.
 */
class RecurringExpenseGenerator
{
    /**
     * @return int number of expenses created
     */
    public function generateDue(User $user, ?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $month = $today->format('Y-m');

        $candidates = $user->recurringExpenses()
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
                // Re-read inside the transaction so concurrent requests can't double-generate.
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
        }

        return $created;
    }
}
