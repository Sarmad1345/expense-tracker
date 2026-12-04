<?php

namespace App\Http\Controllers;

use App\Models\PlannedItem;
use App\Services\BudgetAlerts;
use App\Services\MonthSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();
        $month = $today->copy()->startOfMonth();
        $range = [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];

        $categoryBreakdown = $user->expenses()
            ->leftJoin('categories', 'categories.id', '=', 'expenses.category_id')
            ->whereBetween('expenses.date', $range)
            ->groupBy('expenses.category_id', 'categories.name', 'categories.color')
            ->orderByDesc('spent')
            ->limit(5)
            ->get([
                DB::raw("COALESCE(categories.name, 'Uncategorized') as name"),
                DB::raw("COALESCE(categories.color, '#64748b') as color"),
                DB::raw('SUM(expenses.amount) as spent'),
            ])
            ->map(fn ($row) => [
                'name' => $row->name,
                'color' => $row->color,
                'spent' => (float) $row->spent,
            ])
            ->values();

        $summary = MonthSummary::for($user, $month, $today);

        return Inertia::render('Dashboard', [
            'summary' => $summary,
            'alerts' => BudgetAlerts::for($user, $summary),
            'categories' => $user->categories()->orderBy('name')->get(),
            'recent_expenses' => $user->expenses()
                ->with(['category', 'tags'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(8)
                ->get(),
            'today_expenses' => $user->expenses()
                ->with(['category', 'tags'])
                ->whereDate('date', $today->toDateString())
                ->orderByDesc('id')
                ->get(),
            'upcoming_planned' => $user->plannedItems()
                ->with('category')
                ->where('status', PlannedItem::STATUS_PENDING)
                ->whereDate('due_date', '>=', $today->toDateString())
                ->orderBy('due_date')
                ->limit(5)
                ->get(),
            'needs_budget' => ! $user->budgets()
                ->where('year', $month->year)
                ->where('month', $month->month)
                ->exists(),
            'category_breakdown' => $categoryBreakdown,
            'trend' => $this->trend($user, $today),
            'quick_added' => $request->session()->get('quick_added'),
        ]);
    }

    /** @return array<int, array{date: string, spent: float}> */
    private function trend($user, Carbon $today): array
    {
        $start = $today->copy()->subDays(6)->toDateString();
        $end = $today->toDateString();

        $spentByDate = $user->expenses()
            ->whereBetween('date', [$start, $end])
            ->groupBy('date')
            ->get([DB::raw('date'), DB::raw('SUM(amount) as spent')])
            ->keyBy(fn ($row) => Carbon::parse($row->date)->toDateString());

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i)->toDateString();
            $days[] = [
                'date' => $date,
                'spent' => (float) ($spentByDate->get($date)->spent ?? 0),
            ];
        }

        return $days;
    }
}
