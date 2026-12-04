<?php

namespace App\Http\Controllers;

use App\Services\MonthSummary;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth()->startOfDay();
        $range = [$start->toDateString(), $end->toDateString()];

        $expenses = $user->expenses()
            ->with(['category', 'tags'])
            ->whereBetween('date', $range)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $incomes = $user->incomes()
            ->whereBetween('date', $range)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $planned = $user->plannedItems()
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

        return Inertia::render('calendar/Index', [
            'month' => $start->format('Y-m'),
            'summary' => MonthSummary::for($user, $start),
            'days' => $days,
            'expenses' => $expenses,
            'incomes' => $incomes,
            'planned_items' => $planned,
            'categories' => $user->categories()->orderBy('name')->get(),
        ]);
    }
}
