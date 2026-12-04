<?php

namespace App\Services;

use App\Models\LoanPayment;
use App\Models\PlannedItem;
use App\Models\SavingsEntry;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Shared money maths for one user and one month.
 * Used by the dashboard, calendar, planner and reports.
 */
class MonthSummary
{
    /**
     * Turn a "YYYY-MM" query string into the first day of that month.
     * Falls back to the current month when missing or invalid.
     */
    public static function parseMonth(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return Carbon::today()->startOfMonth();
    }

    /**
     * @return array{
     *     month: string, label: string, start: string, end: string,
     *     budget: float, added: float, udhaar: float, savings_adjustment: float, total_available: float,
     *     spent: float, remaining: float,
     *     days_in_month: int, days_left: int,
     *     daily_limit: float|null, today_spent: float|null, over_daily_limit: bool,
     *     planned_pending: float, projected_balance: float
     * }
     */
    public static function for(User $user, Carbon $month, ?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth()->startOfDay();
        $range = [$start->toDateString(), $end->toDateString()];
        // Half-open range: SQLite stores date casts as 'Y-m-d H:i:s', so a
        // BETWEEN on the last day's date string would miss that day.
        $nextMonth = $start->copy()->addMonth()->toDateString();
        $inMonth = fn (string $column) => fn ($q) => $q->where($column, '>=', $range[0])->where($column, '<', $nextMonth);

        $budget = (float) ($user->budgets()
            ->where('year', $start->year)
            ->where('month', $start->month)
            ->value('amount') ?? 0);

        $added = (float) $user->incomes()->where($inMonth('date'))->sum('amount');
        $spent = (float) $user->expenses()->where($inMonth('date'))->sum('amount');

        // Udhaar moves cash without being income or an expense: borrowing and
        // getting money back add to the balance, lending and repaying reduce it.
        $lent = fn (string $type) => (float) $user->loans()->where('type', $type)->where($inMonth('date'))->sum('amount');
        $repaid = fn (string $type) => (float) LoanPayment::query()
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->where('type', $type))
            ->where($inMonth('date'))
            ->sum('amount');
        $udhaar = round($lent('taken') - $lent('given') + $repaid('given') - $repaid('taken'), 2);

        $savingsNet = (float) SavingsEntry::query()
            ->whereHas('goal', fn ($q) => $q->where('user_id', $user->id))
            ->where('affects_budget', true)
            ->where($inMonth('date'))
            ->sum('amount');
        $savingsAdjustment = round(-$savingsNet, 2);

        $totalAvailable = $budget + $added + $udhaar + $savingsAdjustment;
        $remaining = $totalAvailable - $spent;

        $daysInMonth = $start->daysInMonth;
        if ($today->lt($start)) {
            $daysLeft = $daysInMonth;           // future month: whole month left
        } elseif ($today->gt($end)) {
            $daysLeft = 0;                      // past month: nothing left
        } else {
            $daysLeft = $daysInMonth - $today->day + 1; // includes today
        }

        $isCurrentMonth = $today->between($start, $end);
        $todaySpent = $isCurrentMonth
            ? (float) $user->expenses()->whereDate('date', $today->toDateString())->sum('amount')
            : null;

        // Daily allowance as it stood at the start of today, so spending
        // today doesn't shrink today's own limit.
        $dailyLimit = null;
        if ($daysLeft > 0) {
            $dailyLimit = round(($remaining + ($todaySpent ?? 0)) / $daysLeft, 2);
        }

        $plannedPending = (float) $user->plannedItems()
            ->where('status', PlannedItem::STATUS_PENDING)
            ->where($inMonth('due_date'))
            ->sum('estimated_amount');

        return [
            'month' => $start->format('Y-m'),
            'label' => $start->format('F Y'),
            'start' => $range[0],
            'end' => $range[1],
            'budget' => $budget,
            'added' => $added,
            'udhaar' => $udhaar,
            'savings_adjustment' => $savingsAdjustment,
            'total_available' => $totalAvailable,
            'spent' => $spent,
            'remaining' => $remaining,
            'days_in_month' => $daysInMonth,
            'days_left' => $daysLeft,
            'daily_limit' => $dailyLimit,
            'today_spent' => $todaySpent,
            'over_daily_limit' => $todaySpent !== null && $dailyLimit !== null && $todaySpent > $dailyLimit,
            'planned_pending' => $plannedPending,
            'projected_balance' => $remaining - $plannedPending,
        ];
    }
}
