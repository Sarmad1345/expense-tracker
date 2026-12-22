<?php

namespace App\Services;

use App\Http\Resources\SavingsGoalCollection;
use App\Models\SavingsEntry;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SavingsGoalService
{
    /** @return array<string, mixed> */
    public function getListings(User $actor): array
    {
        $goals = $actor->savingsGoals()
            ->with(['entries' => fn ($q) => $q->orderByDesc('date')->orderByDesc('id')])
            ->orderBy('id')
            ->get();

        return [
            'goals' => (new SavingsGoalCollection($goals))->resolve(),
        ];
    }

    /** @param array<string, mixed> $data */
    public function createItem(array $data, User $actor): SavingsGoal
    {
        return $actor->savingsGoals()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateItem(SavingsGoal $goal, array $data): SavingsGoal
    {
        $goal->update($data);

        return $goal;
    }

    public function deleteItem(SavingsGoal $goal, User $actor): void
    {
        abort_unless((int) $goal->user_id === (int) $actor->id, 403);
        $goal->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function addEntry(SavingsGoal $goal, array $data): SavingsEntry
    {
        $amount = (float) $data['amount'];

        if ($data['direction'] === 'withdraw') {
            if ($amount > $goal->totalSaved()) {
                throw ValidationException::withMessages([
                    'amount' => 'You cannot take out more than you have saved.',
                ]);
            }
            $amount = -$amount;
        }

        return $goal->entries()->create([
            'amount' => $amount,
            'date' => $data['date'],
            'affects_budget' => (bool) ($data['affects_budget'] ?? false),
        ]);
    }

    /** @throws ValidationException */
    public function deleteEntry(SavingsGoal $goal, SavingsEntry $entry, User $actor): void
    {
        abort_unless((int) $goal->user_id === (int) $actor->id, 403);

        if (round($goal->totalSaved() - $entry->amount, 2) < 0) {
            throw ValidationException::withMessages([
                'entry' => 'Delete the withdrawal first, otherwise savings go below zero.',
            ]);
        }

        $entry->delete();
    }
}
