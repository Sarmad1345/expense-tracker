<?php

namespace App\Http\Controllers;

use App\Services\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));
        $previous = $month->copy()->subMonthNoOverflow();
        $previousSummary = MonthSummary::for($user, $previous);

        $budget = (float) ($user->budgets()
            ->where('year', $month->year)
            ->where('month', $month->month)
            ->value('amount') ?? 0);

        $previousBudget = $user->budgets()
            ->where('year', $previous->year)
            ->where('month', $previous->month)
            ->value('amount');

        return Inertia::render('budget/Index', [
            'month' => $month->format('Y-m'),
            'budget' => $budget,
            'previous_budget' => $previousBudget !== null && (float) $previousBudget > 0 ? (float) $previousBudget : null,
            'previous_remaining' => round((float) $previousSummary['remaining'], 2),
            'current_month' => Carbon::today()->format('Y-m'),
            'incomes' => $user->incomes()
                ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(),
            'recurring_incomes' => $user->recurringIncomes()
                ->orderByDesc('active')
                ->orderBy('day_of_month')
                ->orderBy('source')
                ->get(),
            'summary' => MonthSummary::for($user, $month),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        $month = MonthSummary::parseMonth($data['month']);

        $request->user()->budgets()->updateOrCreate(
            ['year' => $month->year, 'month' => $month->month],
            ['amount' => $data['amount']],
        );

        return back();
    }
}
