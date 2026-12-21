<?php

namespace App\Services;

use App\Http\Resources\ExpenseCollection;
use App\Http\Resources\PlannedItemCollection;
use App\Models\User;

class CalendarService
{
    /** @return array<string, mixed> */
    public function getListings(?string $monthParam, User $actor): array
    {
        $month = MonthSummary::parseMonth($monthParam);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth()->startOfDay();
        $range = [$start->toDateString(), $end->toDateString()];

        $expenses = $actor->expenses()
            ->with(['category', 'tags'])
            ->whereBetween('date', $range)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $incomes = $actor->incomes()
            ->whereBetween('date', $range)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $planned = $actor->plannedItems()
            ->with('category')
            ->whereBetween('due_date', $range)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $days = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $days[$key] = [
                'date' => $key,
                'total_spent' => 0.0,
                'total_added' => 0.0,
                'count' => 0,
                'planned_count' => 0,
            ];
        }

        foreach ($expenses as $expense) {
            $key = $expense->date->toDateString();
            if (isset($days[$key])) {
                $days[$key]['total_spent'] += (float) $expense->amount;
                $days[$key]['count']++;
            }
        }

        foreach ($incomes as $income) {
            $key = $income->date->toDateString();
            if (isset($days[$key])) {
                $days[$key]['total_added'] += (float) $income->amount;
            }
        }

        foreach ($planned as $item) {
            $key = $item->due_date->toDateString();
            if (isset($days[$key])) {
                $days[$key]['planned_count']++;
            }
        }

        return [
            'month' => $start->format('Y-m'),
            'summary' => MonthSummary::for($actor, $start),
            'days' => $days,
            'expenses' => (new ExpenseCollection($expenses))->resolve(),
            'incomes' => $incomes,
            'planned_items' => (new PlannedItemCollection($planned))->resolve(),
            'categories' => $actor->categories()->orderBy('name')->get(),
        ];
    }
}
