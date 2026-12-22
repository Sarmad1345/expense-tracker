<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

class BudgetService
{
    /**
     * Get budget overview, incomes, and recurring incomes for the selected month.
     *
     * @return array<string, mixed>
     */
    public function getListings(?string $monthParam, User $actor): array
    {
        $month = MonthSummary::parseMonth($monthParam);
        $previous = $month->copy()->subMonthNoOverflow();
        $previousSummary = MonthSummary::for($actor, $previous);

        $budget = (float) ($actor->budgets()
            ->where('year', $month->year)
            ->where('month', $month->month)
            ->value('amount') ?? 0);

        $previousBudget = $actor->budgets()
            ->where('year', $previous->year)
            ->where('month', $previous->month)
            ->value('amount');

        $range = [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ];

        return [
            'month' => $month->format('Y-m'),
            'budget' => $budget,
            'previous_budget' => $previousBudget !== null && (float) $previousBudget > 0 ? (float) $previousBudget : null,
            'previous_remaining' => round((float) $previousSummary['remaining'], 2),
            'current_month' => Carbon::today()->format('Y-m'),
            'incomes' => $actor->incomes()
                ->whereBetween('date', $range)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(),
            'recurring_incomes' => $actor->recurringIncomes()
                ->orderByDesc('active')
                ->orderBy('day_of_month')
                ->orderBy('source')
                ->get(),
            'summary' => MonthSummary::for($actor, $month),
        ];
    }

    /** @param array<string, mixed> $data */
    public function updateItem(array $data, User $actor): void
    {
        $month = MonthSummary::parseMonth($data['month']);

        $actor->budgets()->updateOrCreate(
            ['year' => $month->year, 'month' => $month->month],
            ['amount' => $data['amount']],
        );
    }
}
