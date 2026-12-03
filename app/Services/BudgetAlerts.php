<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

/** In-app warnings when a month's money or a category limit is nearly or fully used. */
class BudgetAlerts
{
    private const WARNING_AT = 80;

    /**
     * @param  array<string, mixed>  $summary  from MonthSummary::for()
     * @return array<int, array{level: string, name: string, spent: float, limit: float, percent: int}>
     */
    public static function for(User $user, array $summary): array
    {
        $alerts = [self::check('Monthly budget', $summary['spent'], $summary['total_available'])];

        $nextMonth = Carbon::parse($summary['start'])->addMonth()->toDateString();

        $spent = $user->expenses()
            ->where('date', '>=', $summary['start'])
            ->where('date', '<', $nextMonth)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) as spent')
            ->toBase()
            ->pluck('spent', 'category_id');

        foreach ($user->categories()->where('monthly_limit', '>', 0)->orderBy('name')->get() as $category) {
            $alerts[] = self::check($category->name, (float) ($spent[$category->id] ?? 0), (float) $category->monthly_limit);
        }

        return collect($alerts)->filter()->sortByDesc('percent')->values()->all();
    }

    private static function check(string $name, float $spent, float $limit): ?array
    {
        if ($limit <= 0 || $spent <= 0) {
            return null;
        }

        $percent = (int) floor(round($spent / $limit * 100, 4));

        if ($percent < self::WARNING_AT) {
            return null;
        }

        return [
            'level' => $percent >= 100 ? 'danger' : 'warning',
            'name' => $name,
            'spent' => $spent,
            'limit' => $limit,
            'percent' => $percent,
        ];
    }
}
