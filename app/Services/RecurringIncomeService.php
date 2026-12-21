<?php

namespace App\Services;

use App\Models\RecurringIncome;
use App\Models\User;
use Illuminate\Support\Carbon;

class RecurringIncomeService
{
    public function __construct(private readonly RecurringExpenseGenerator $generator) {}

    /** @param array<string, mixed> $data */
    public function createItem(array $data, bool $includeThisMonth, User $actor): RecurringIncome
    {
        $item = $actor->recurringIncomes()->create($data + [
            'last_generated_month' => $includeThisMonth ? null : Carbon::today()->format('Y-m'),
        ]);

        $this->generator->generateDueIncomes($actor);

        return $item;
    }

    /** @param array<string, mixed> $data */
    public function updateItem(RecurringIncome $recurringIncome, array $data, User $actor): RecurringIncome
    {
        $recurringIncome->update($data);
        $this->generator->generateDueIncomes($actor);

        return $recurringIncome;
    }

    public function deleteItem(RecurringIncome $recurringIncome, User $actor): void
    {
        abort_unless((int) $recurringIncome->user_id === (int) $actor->id, 403);
        $recurringIncome->delete();
    }
}
