<?php

namespace App\Services;

use App\Http\Resources\RecurringExpenseCollection;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringExpenseService
{
    public function __construct(private readonly RecurringExpenseGenerator $generator) {}

    /** @return array<string, mixed> */
    public function getListings(User $actor): array
    {
        $items = $actor->recurringExpenses()
            ->with('category')
            ->orderByDesc('active')
            ->orderBy('day_of_month')
            ->orderBy('title')
            ->get();

        $monthlyTotal = round(
            $items->where('active', true)->sum(fn (RecurringExpense $item) => $item->monthlyEquivalent()),
            2,
        );

        return [
            'items' => (new RecurringExpenseCollection($items))->resolve(),
            'categories' => $actor->categories()->orderBy('name')->get(),
            'monthly_total' => $monthlyTotal,
            'current_month' => Carbon::today()->format('Y-m'),
        ];
    }

    /** @param array<string, mixed> $data */
    public function createItem(array $data, bool $includeThisMonth, User $actor): RecurringExpense
    {
        $lastGeneratedMonth = ($data['frequency'] === 'monthly' && ! $includeThisMonth)
            ? Carbon::today()->format('Y-m')
            : null;

        $item = $actor->recurringExpenses()->create($data + [
            'last_generated_month' => $lastGeneratedMonth,
        ]);

        $this->generator->generateDue($actor);

        return $item;
    }

    /** @param array<string, mixed> $data */
    public function updateItem(RecurringExpense $recurringExpense, array $data, User $actor): RecurringExpense
    {
        $recurringExpense->update($data);
        $this->generator->generateDue($actor);

        return $recurringExpense;
    }

    public function deleteItem(RecurringExpense $recurringExpense, User $actor): void
    {
        abort_unless((int) $recurringExpense->user_id === (int) $actor->id, 403);
        $recurringExpense->delete();
    }

    public function logNow(RecurringExpense $recurringExpense, User $actor): void
    {
        abort_unless((int) $recurringExpense->user_id === (int) $actor->id, 403);
        $today = Carbon::today();

        DB::transaction(function () use ($actor, $recurringExpense, $today): void {
            $actor->expenses()->create([
                'category_id' => $recurringExpense->category_id,
                'recurring_expense_id' => $recurringExpense->id,
                'amount' => $recurringExpense->amount,
                'date' => $today->toDateString(),
                'note' => $recurringExpense->title,
                'payment_method' => $recurringExpense->payment_method,
            ]);

            if (($recurringExpense->frequency ?? 'monthly') === 'monthly') {
                $recurringExpense->update(['last_generated_month' => $today->format('Y-m')]);
            } else {
                $base = $recurringExpense->next_run_date && $recurringExpense->next_run_date->gt($today)
                    ? $recurringExpense->next_run_date
                    : $today;
                $recurringExpense->update([
                    'next_run_date' => RecurringExpense::advanceDate($base, $recurringExpense->frequency)->toDateString(),
                    'last_generated_month' => $today->format('Y-m'),
                ]);
            }
        });
    }

    public function skipNext(RecurringExpense $recurringExpense, User $actor): void
    {
        abort_unless((int) $recurringExpense->user_id === (int) $actor->id, 403);
        $today = Carbon::today();

        if (($recurringExpense->frequency ?? 'monthly') === 'monthly') {
            $currentMonth = $today->format('Y-m');
            $target = $recurringExpense->last_generated_month === $currentMonth
                ? $today->copy()->addMonthNoOverflow()->format('Y-m')
                : $currentMonth;
            $recurringExpense->update(['last_generated_month' => $target]);
        } else {
            $base = $recurringExpense->next_run_date ?? $today;
            $recurringExpense->update([
                'next_run_date' => RecurringExpense::advanceDate($base, $recurringExpense->frequency)->toDateString(),
            ]);
        }
    }
}
