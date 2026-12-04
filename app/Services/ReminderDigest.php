<?php

namespace App\Services;

use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Collects actionable reminders for a user: budget warnings, due/overdue udhaar,
 * upcoming planned items, and due recurring bills.
 */
class ReminderDigest
{
    private const LOOKAHEAD_DAYS = 2;

    /**
     * @return array{
     *     budget_alerts: array<int, array{level: string, name: string, spent: float, limit: float, percent: int}>,
     *     udhaar_due: array<int, array{id: int, person: string, type: string, remaining: float, due_date: string, overdue: bool}>,
     *     planned_due: array<int, array{id: int, title: string, estimated_amount: float, due_date: string, overdue: bool}>,
     *     recurring_due: array<int, array{id: int, title: string, amount: float, day_of_month: int}>,
     * }
     */
    public static function for(User $user, ?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $todayStr = $today->toDateString();
        $cutoffStr = $today->copy()->addDays(self::LOOKAHEAD_DAYS)->toDateString();
        $monthKey = $today->format('Y-m');

        $budgetAlerts = $user->reminder_budget_alerts
            ? BudgetAlerts::for($user, MonthSummary::for($user, $today))
            : [];

        $udhaarDue = $user->reminder_udhaar_due
            ? $user->loans()
                ->with('payments')
                ->whereNotNull('due_date')
                ->where('due_date', '<=', $cutoffStr)
                ->orderBy('due_date')
                ->get()
                ->filter(fn ($loan) => $loan->remaining() > 0)
                ->map(fn ($loan) => [
                    'id' => $loan->id,
                    'person' => $loan->person,
                    'type' => $loan->type,
                    'remaining' => $loan->remaining(),
                    'due_date' => $loan->due_date->toDateString(),
                    'overdue' => $loan->due_date->toDateString() < $todayStr,
                ])
                ->values()
                ->all()
            : [];

        $plannedDue = $user->reminder_planned_due
            ? $user->plannedItems()
                ->where('status', PlannedItem::STATUS_PENDING)
                ->whereNotNull('due_date')
                ->where('due_date', '<=', $cutoffStr)
                ->orderBy('due_date')
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'estimated_amount' => $item->estimated_amount,
                    'due_date' => $item->due_date->toDateString(),
                    'overdue' => $item->due_date->toDateString() < $todayStr,
                ])
                ->values()
                ->all()
            : [];

        $maxDay = min($today->daysInMonth, $today->day + self::LOOKAHEAD_DAYS);

        $recurringDue = $user->reminder_recurring_due
            ? $user->recurringExpenses()
                ->where('active', true)
                ->where(function ($q) use ($monthKey, $maxDay, $cutoffStr) {
                    $q->where(function ($mq) use ($monthKey, $maxDay) {
                        $mq->where(fn ($fq) => $fq->whereNull('frequency')->orWhere('frequency', 'monthly'))
                            ->where(fn ($lq) => $lq->whereNull('last_generated_month')->orWhere('last_generated_month', '!=', $monthKey))
                            ->where('day_of_month', '<=', $maxDay);
                    })->orWhere(function ($oq) use ($cutoffStr) {
                        $oq->whereIn('frequency', ['weekly', 'biweekly', 'yearly'])
                            ->whereNotNull('next_run_date')
                            ->where('next_run_date', '<=', $cutoffStr);
                    });
                })
                ->orderBy('day_of_month')
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'amount' => $item->amount,
                    'day_of_month' => $item->day_of_month,
                    'frequency' => $item->frequency ?? 'monthly',
                    'next_run_date' => $item->next_run_date?->toDateString(),
                ])
                ->values()
                ->all()
            : [];

        return [
            'budget_alerts' => $budgetAlerts,
            'udhaar_due' => $udhaarDue,
            'planned_due' => $plannedDue,
            'recurring_due' => $recurringDue,
        ];
    }

    /** @param array<string, mixed> $digest */
    public static function hasItems(array $digest): bool
    {
        return count($digest['budget_alerts'] ?? []) > 0
            || count($digest['udhaar_due'] ?? []) > 0
            || count($digest['planned_due'] ?? []) > 0
            || count($digest['recurring_due'] ?? []) > 0;
    }

    /**
     * @param  array<string, mixed>  $digest
     * @return array<int, string>
     */
    public static function toLines(array $digest): array
    {
        $lines = [];

        foreach ($digest['budget_alerts'] ?? [] as $alert) {
            $lines[] = sprintf(
                'Budget alert: %s is at %d%% (Rs %s / Rs %s).',
                $alert['name'],
                $alert['percent'],
                number_format($alert['spent'], 0),
                number_format($alert['limit'], 0)
            );
        }

        foreach ($digest['udhaar_due'] ?? [] as $loan) {
            $direction = $loan['type'] === 'given' ? 'to receive from' : 'to pay to';
            $status = $loan['overdue'] ? 'Overdue' : 'Due '.$loan['due_date'];
            $lines[] = sprintf(
                'Udhaar (%s): Rs %s %s %s.',
                $status,
                number_format($loan['remaining'], 0),
                $direction,
                $loan['person']
            );
        }

        foreach ($digest['planned_due'] ?? [] as $item) {
            $status = $item['overdue'] ? 'Overdue' : 'Due '.$item['due_date'];
            $lines[] = sprintf(
                'Planned (%s): %s (Rs %s).',
                $status,
                $item['title'],
                number_format($item['estimated_amount'], 0)
            );
        }

        foreach ($digest['recurring_due'] ?? [] as $item) {
            $lines[] = sprintf(
                'Recurring bill: %s (Rs %s) on day %d.',
                $item['title'],
                number_format($item['amount'], 0),
                $item['day_of_month']
            );
        }

        return $lines;
    }
}
