<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MonthSummary;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    private const UNCATEGORIZED_COLOR = '#64748b';

    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();
        $month = MonthSummary::parseMonth($request->query('month'));
        $previous = $month->copy()->subMonthNoOverflow()->startOfMonth();

        $summary = MonthSummary::for($user, $month, $today);
        $previousSummary = MonthSummary::for($user, $previous, $today);

        $byCategory = $this->byCategory($user, $month);
        $previousByCategory = $this->categoryTotals($user, $previous);
        $daily = $this->daily($user, $month);

        return Inertia::render('reports/Index', [
            'month' => $summary['month'],
            'summary' => $summary,
            'by_category' => $byCategory,
            'daily' => $daily,
            'comparison' => $this->comparison($user, $summary, $previousSummary, $byCategory, $previousByCategory),
            'insights' => $this->insights($user, $month, $today, $summary, $byCategory, $daily),
        ]);
    }

    public function pdf(Request $request): HttpResponse
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));

        return Pdf::loadView('pdf.report', [
            'name' => $user->name,
            'summary' => MonthSummary::for($user, $month),
            'categories' => $this->byCategory($user, $month),
            'expenses' => $this->monthExpenses($user, $month)->with('category')->orderBy('date')->orderBy('id')->get(),
            'loans' => $user->loans()->with('payments')->orderBy('date')->get()->filter(fn ($loan) => $loan->remaining() > 0),
        ])->download('expense-report-'.$month->format('Y-m').'.pdf');
    }

    /**
     * Base expense query limited to the given month. Uses a half-open range
     * (>= first day, < first day of next month) so it works whether the DATE
     * column holds "Y-m-d" or "Y-m-d H:i:s" (SQLite) values.
     */
    private function monthExpenses(User $user, Carbon $month, string $column = 'date')
    {
        $start = $month->copy()->startOfMonth();

        return $user->expenses()
            ->where($column, '>=', $start->toDateString())
            ->where($column, '<', $start->copy()->addMonthNoOverflow()->toDateString());
    }

    /**
     * Spending per category for the month, joined with category details.
     */
    private function byCategory(User $user, Carbon $month): array
    {
        return $this->monthExpenses($user, $month, 'expenses.date')
            ->leftJoin('categories', 'categories.id', '=', 'expenses.category_id')
            ->groupBy('expenses.category_id', 'categories.name', 'categories.color', 'categories.monthly_limit')
            ->get([
                'expenses.category_id',
                'categories.name',
                'categories.color',
                'categories.monthly_limit',
                DB::raw('SUM(expenses.amount) as spent'),
            ])
            ->map(function ($row) {
                $spent = round((float) $row->spent, 2);
                $limit = $row->monthly_limit !== null ? (float) $row->monthly_limit : null;
                $percent = $limit && $limit > 0 ? round($spent / $limit * 100, 1) : null;

                return [
                    'category_id' => $row->category_id !== null ? (int) $row->category_id : null,
                    'name' => $row->category_id !== null ? $row->name : 'Uncategorized',
                    'color' => $row->color ?? self::UNCATEGORIZED_COLOR,
                    'spent' => $spent,
                    'limit' => $limit,
                    'percent_of_limit' => $percent,
                    'over_limit' => $limit !== null && $spent > $limit,
                ];
            })
            ->sortByDesc('spent')
            ->values()
            ->all();
    }

    /**
     * Total spent per category id (null key => '' for uncategorized).
     *
     * @return Collection<string, float>
     */
    private function categoryTotals(User $user, Carbon $month): Collection
    {
        return $this->monthExpenses($user, $month)
            ->groupBy('category_id')
            ->get(['category_id', DB::raw('SUM(amount) as spent')])
            ->mapWithKeys(fn ($row) => [(string) ($row->category_id ?? '') => round((float) $row->spent, 2)]);
    }

    /**
     * One entry per day of the month, zero-filled.
     */
    private function daily(User $user, Carbon $month): array
    {
        $totals = [];
        $rows = $this->monthExpenses($user, $month)
            ->groupBy('date')
            ->toBase()
            ->get(['date', DB::raw('SUM(amount) as spent')]);
        foreach ($rows as $row) {
            $key = Carbon::parse($row->date)->toDateString();
            $totals[$key] = ($totals[$key] ?? 0) + (float) $row->spent;
        }

        $days = [];
        $cursor = $month->copy()->startOfMonth();
        $daysInMonth = $cursor->daysInMonth;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = $cursor->toDateString();
            $days[] = [
                'date' => $date,
                'day' => $d,
                'spent' => round($totals[$date] ?? 0, 2),
            ];
            $cursor->addDay();
        }

        return $days;
    }

    private function comparison(User $user, array $summary, array $previousSummary, array $byCategory, Collection $previousTotals): array
    {
        $rows = collect($byCategory)->keyBy(fn ($c) => (string) ($c['category_id'] ?? ''));

        // Include categories that had spending last month but none this month.
        $missing = $previousTotals->keys()->diff($rows->keys())->filter(fn ($k) => $k !== '');
        $missingCategories = $missing->isEmpty()
            ? collect()
            : $user->categories()->whereIn('id', $missing->all())->get(['id', 'name', 'color'])->keyBy('id');

        $categories = $rows->map(fn ($c, $key) => [
            'category_id' => $c['category_id'],
            'name' => $c['name'],
            'color' => $c['color'],
            'current' => $c['spent'],
            'previous' => (float) ($previousTotals[$key] ?? 0),
        ]);

        foreach ($previousTotals as $key => $spent) {
            if ($categories->has($key)) {
                continue;
            }
            $cat = $key === '' ? null : $missingCategories->get((int) $key);
            $categories->put($key, [
                'category_id' => $key === '' ? null : (int) $key,
                'name' => $cat->name ?? 'Uncategorized',
                'color' => $cat->color ?? self::UNCATEGORIZED_COLOR,
                'current' => 0.0,
                'previous' => (float) $spent,
            ]);
        }

        $categories = $categories->map(function ($c) {
            $diff = round($c['current'] - $c['previous'], 2);

            return $c + [
                'diff' => $diff,
                'diff_percent' => $c['previous'] > 0 ? round($diff / $c['previous'] * 100, 1) : null,
            ];
        })->sortByDesc(fn ($c) => max($c['current'], $c['previous']))->values()->all();

        $spentDiff = round($summary['spent'] - $previousSummary['spent'], 2);

        return [
            'previous' => [
                'month' => $previousSummary['month'],
                'spent' => $previousSummary['spent'],
                'added' => $previousSummary['added'],
                'budget' => $previousSummary['budget'],
            ],
            'current' => [
                'month' => $summary['month'],
                'spent' => $summary['spent'],
                'added' => $summary['added'],
                'budget' => $summary['budget'],
            ],
            'spent_diff' => $spentDiff,
            'spent_diff_percent' => $previousSummary['spent'] > 0
                ? round($spentDiff / $previousSummary['spent'] * 100, 1)
                : null,
            'categories' => $categories,
        ];
    }

    private function insights(User $user, Carbon $month, Carbon $today, array $summary, array $byCategory, array $daily): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth()->startOfDay();

        if ($today->lt($start)) {
            $daysElapsed = 0;
        } elseif ($today->gt($end)) {
            $daysElapsed = $summary['days_in_month'];
        } else {
            $daysElapsed = $today->day;
        }

        $highest = collect($daily)->sortByDesc('spent')->first();
        $highestDay = $highest && $highest['spent'] > 0
            ? ['date' => $highest['date'], 'spent' => $highest['spent']]
            : null;

        $top = $byCategory[0] ?? null;

        $byPaymentMethod = $this->monthExpenses($user, $month)
            ->groupBy('payment_method')
            ->get(['payment_method', DB::raw('SUM(amount) as spent')])
            ->map(fn ($row) => ['method' => $row->payment_method, 'spent' => round((float) $row->spent, 2)])
            ->sortByDesc('spent')
            ->values()
            ->all();

        return [
            'highest_day' => $highestDay,
            'top_category' => $top ? ['name' => $top['name'], 'color' => $top['color'], 'spent' => $top['spent']] : null,
            'days_elapsed' => $daysElapsed,
            'average_per_day' => $daysElapsed > 0 ? round($summary['spent'] / $daysElapsed, 2) : null,
            'expense_count' => $this->monthExpenses($user, $month)->count(),
            'by_payment_method' => $byPaymentMethod,
        ];
    }
}
