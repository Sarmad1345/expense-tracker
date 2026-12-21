<?php

namespace App\Services;

use App\Models\Income;
use App\Models\User;

class IncomeService
{
    /** @param array<string, mixed> $data */
    public function createItem(array $data, User $actor): Income
    {
        return $actor->incomes()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateItem(Income $income, array $data): Income
    {
        $income->update($data);

        return $income;
    }

    public function deleteItem(Income $income, User $actor): void
    {
        abort_unless((int) $income->user_id === (int) $actor->id, 403);
        $income->delete();
    }
}
