<?php

namespace App\Services;

use App\Http\Resources\ExpenseCollection;
use App\Http\Resources\PlannedItemCollection;
use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** @return array<string, mixed> */
    public function getDashboardData(User $actor, mixed $quickAdded = null): array
    {
        $today = Carbon::today();
        $month = $today->copy()->startOfMonth();
        $range = [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];

        $categoryBreakdown = $actor->expenses()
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

        $summary = MonthSummary::for($actor, $month, $today);

        $recentExpenses = $actor->expenses()
            ->with(['category', 'tags'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $todayExpenses = $actor->expenses()
            ->with(['category', 'tags'])
            ->whereDate('date', $today->toDateString())
            ->orderByDesc('id')
            ->get();

        $upcomingPlanned = $actor->plannedItems()
            ->with('category')
            ->where('status', PlannedItem::STATUS_PENDING)
            ->whereDate('due_date', '>=', $today->toDateString())
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        return [
            'summary' => $summary,
            'alerts' => BudgetAlerts::for($actor, $summary),
            'categories' => $actor->categories()->orderBy('name')->get(),
            'recent_expenses' => (new ExpenseCollection($recentExpenses))->resolve(),
            'today_expenses' => (new ExpenseCollection($todayExpenses))->resolve(),
            'upcoming_planned' => (new PlannedItemCollection($upcomingPlanned))->resolve(),
            'needs_budget' => ! $actor->budgets()
                ->where('year', $month->year)
                ->where('month', $month->month)
                ->exists(),
            'category_breakdown' => $categoryBreakdown,
            'trend' => $this->trend($actor, $today),
            'quick_added' => $quickAdded,
        ];
    }

    /** @return array<int, array{date: string, spent: float}> */
    private function trend(User $actor, Carbon $today): array
    {
        $start = $today->copy()->subDays(6)->toDateString();
        $end = $today->toDateString();

        $spentByDate = $actor->expenses()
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
