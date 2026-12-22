<?php

namespace App\Services;

use App\Http\Resources\LoanCollection;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class LoanService
{
    /** @return array<string, mixed> */
    public function getListings(User $actor): array
    {
        $models = $actor->loans()
            ->with(['payments' => fn ($q) => $q->orderBy('date')->orderBy('id')])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $loans = collect((new LoanCollection($models))->resolve());
        $today = Carbon::today()->toDateString();

        $byPerson = $loans
            ->where('remaining', '>', 0)
            ->groupBy(fn (array $loan) => mb_strtolower(trim($loan['person'])))
            ->map(function ($group) use ($today) {
                $toReceive = round($group->where('type', 'given')->sum('remaining'), 2);
                $toPay = round($group->where('type', 'taken')->sum('remaining'), 2);
                $earliestDue = $group->pluck('due_date')->filter()->sort()->first();
                $overdueCount = $group->filter(
                    fn (array $loan) => ! empty($loan['due_date']) && $loan['due_date'] < $today,
                )->count();

                return [
                    'person' => $group->first()['person'],
                    'to_receive' => $toReceive,
                    'to_pay' => $toPay,
                    'net' => round($toReceive - $toPay, 2),
                    'entries_count' => $group->count(),
                    'overdue_count' => $overdueCount,
                    'earliest_due' => $earliestDue,
                ];
            })
            ->sortByDesc(fn (array $row) => abs($row['net']) ?: ($row['to_receive'] + $row['to_pay']))
            ->values();

        return [
            'loans' => $loans->values()->all(),
            'by_person' => $byPerson->all(),
            'totals' => [
                'to_receive' => round($loans->where('type', 'given')->sum('remaining'), 2),
                'to_pay' => round($loans->where('type', 'taken')->sum('remaining'), 2),
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    public function createItem(array $data, User $actor): Loan
    {
        return $actor->loans()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateItem(Loan $loan, array $data): Loan
    {
        if (round($data['amount'] - $loan->payments->sum('amount'), 2) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Amount cannot be less than what is already paid back.',
            ]);
        }

        $loan->update($data);

        return $loan;
    }

    public function deleteItem(Loan $loan, User $actor): void
    {
        abort_unless((int) $loan->user_id === (int) $actor->id, 403);
        $loan->delete();
    }

    /** @param array<string, mixed> $data */
    public function payLoan(Loan $loan, array $data): LoanPayment
    {
        return $loan->payments()->create($data);
    }

    public function deletePayment(Loan $loan, LoanPayment $payment, User $actor): void
    {
        abort_unless((int) $loan->user_id === (int) $actor->id, 403);
        $payment->delete();
    }
}
