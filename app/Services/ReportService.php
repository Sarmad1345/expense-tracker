<?php

namespace App\Services;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    private const UNCATEGORIZED_COLOR = '#64748b';

    /** @return array<string, mixed> */
    public function getReportData(?string $monthParam, User $actor): array
    {
        $today = Carbon::today();
        $month = MonthSummary::parseMonth($monthParam);
        $previous = $month->copy()->subMonthNoOverflow()->startOfMonth();

        $summary = MonthSummary::for($actor, $month, $today);
        $previousSummary = MonthSummary::for($actor, $previous, $today);

        $byCategory = $this->byCategory($actor, $month);
        $previousByCategory = $this->categoryTotals($actor, $previous);
        $daily = $this->daily($actor, $month);

        return [
            'month' => $summary['month'],
            'summary' => $summary,
            'by_category' => $byCategory,
            'daily' => $daily,
            'comparison' => $this->comparison($actor, $summary, $previousSummary, $byCategory, $previousByCategory),
            'insights' => $this->insights($actor, $month, $today, $summary, $byCategory, $daily),
        ];
    }

    public function buildPdf(?string $monthParam, User $actor): HttpResponse
    {
        $month = MonthSummary::parseMonth($monthParam);

        return Pdf::loadView('pdf.report', [
            'name' => $actor->name,
            'summary' => MonthSummary::for($actor, $month),
            'categories' => $this->byCategory($actor, $month),
            'expenses' => $this->monthExpenses($actor, $month)->with('category')->orderBy('date')->orderBy('id')->get(),
            'loans' => $actor->loans()->with('payments')->orderBy('date')->get()->filter(fn ($loan) => $loan->remaining() > 0),
        ])->download('expense-report-'.$month->format('Y-m').'.pdf');
    }

    /**
     * Half-open month range works on both DATE and SQLite DATETIME values.
     */
    private function monthExpenses(User $user, Carbon $month, string $column = 'date')
    {
        $start = $month->copy()->startOfMonth();

        return $user->expenses()
            ->where($column, '>=', $start->toDateString())
            ->where($column, '<', $start->copy()->addMonthNoOverflow()->toDateString());
    }

    /** @return array<int, array<string, mixed>> */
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

    /** @return Collection<string, float> */
    private function categoryTotals(User $user, Carbon $month): Collection
    {
        return $this->monthExpenses($user, $month)
            ->groupBy('category_id')
            ->get(['category_id', DB::raw('SUM(amount) as spent')])
            ->mapWithKeys(fn ($row) => [(string) ($row->category_id ?? '') => round((float) $row->spent, 2)]);
    }

    /** @return array<int, array<string, mixed>> */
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

    /** @return array<string, mixed> */
    private function comparison(User $user, array $summary, array $previousSummary, array $byCategory, Collection $previousTotals): array
    {
        $rows = collect($byCategory)->keyBy(fn ($c) => (string) ($c['category_id'] ?? ''));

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

    /** @return array<string, mixed> */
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
