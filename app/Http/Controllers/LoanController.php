<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $loans = $request->user()->loans()
            ->with(['payments' => fn ($q) => $q->orderBy('date')->orderBy('id')])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Loan $loan) => $loan->toArray() + ['remaining' => $loan->remaining()]);

        $today = Carbon::today()->toDateString();

        $byPerson = $loans
            ->where('remaining', '>', 0)
            ->groupBy(fn (array $loan) => mb_strtolower(trim($loan['person'])))
            ->map(function ($group) use ($today) {
                $toReceive = round($group->where('type', 'given')->sum('remaining'), 2);
                $toPay = round($group->where('type', 'taken')->sum('remaining'), 2);
                $earliestDue = $group->pluck('due_date')->filter()->sort()->first();
                $overdueCount = $group->filter(fn (array $loan) => ! empty($loan['due_date']) && $loan['due_date'] < $today)->count();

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

        return Inertia::render('loans/Index', [
            'loans' => $loans,
            'by_person' => $byPerson,
            'totals' => [
                'to_receive' => round($loans->where('type', 'given')->sum('remaining'), 2),
                'to_pay' => round($loans->where('type', 'taken')->sum('remaining'), 2),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->loans()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Loan $loan): RedirectResponse
    {
        $this->ensureOwner($loan);
        $data = $this->validated($request);

        if (round($data['amount'] - $loan->payments->sum('amount'), 2) < 0) {
            throw ValidationException::withMessages(['amount' => 'Amount cannot be less than what is already paid back.']);
        }

        $loan->update($data);

        return back();
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        $this->ensureOwner($loan);
        $loan->delete();

        return back();
    }

    public function pay(Request $request, Loan $loan): RedirectResponse
    {
        $this->ensureOwner($loan);

        $loan->payments()->create($request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.$loan->remaining()],
            'date' => ['required', 'date'],
        ], ['amount.max' => 'This is more than the remaining amount.']));

        return back();
    }

    public function destroyPayment(Loan $loan, LoanPayment $payment): RedirectResponse
    {
        $this->ensureOwner($loan);
        $payment->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return array_merge(['due_date' => null, 'note' => null], $request->validate([
            'type' => ['required', Rule::in(Loan::TYPES)],
            'person' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]));
    }
}
