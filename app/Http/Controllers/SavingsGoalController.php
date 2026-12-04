<?php

namespace App\Http\Controllers;

use App\Models\SavingsEntry;
use App\Models\SavingsGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SavingsGoalController extends Controller
{
    public function index(Request $request): Response
    {
        $goals = $request->user()->savingsGoals()
            ->with(['entries' => fn ($q) => $q->orderByDesc('date')->orderByDesc('id')])
            ->orderBy('id')
            ->get()
            ->map(fn (SavingsGoal $goal) => $goal->toArray() + [
                'saved' => $goal->totalSaved(),
                'monthly_needed' => $goal->monthlyNeeded(),
            ]);

        return Inertia::render('savings/Index', ['goals' => $goals]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->savingsGoals()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->ensureOwner($goal);
        $goal->update($this->validated($request));

        return back();
    }

    public function destroy(SavingsGoal $goal): RedirectResponse
    {
        $this->ensureOwner($goal);
        $goal->delete();

        return back();
    }

    public function addEntry(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->ensureOwner($goal);

        $data = $request->validate([
            'direction' => ['required', Rule::in(['add', 'withdraw'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'affects_budget' => ['sometimes', 'boolean'],
        ]);

        $amount = (float) $data['amount'];

        if ($data['direction'] === 'withdraw') {
            if ($amount > $goal->totalSaved()) {
                throw ValidationException::withMessages(['amount' => 'You cannot take out more than you have saved.']);
            }
            $amount = -$amount;
        }

        $goal->entries()->create([
            'amount' => $amount,
            'date' => $data['date'],
            'affects_budget' => $request->boolean('affects_budget'),
        ]);

        return back();
    }

    public function destroyEntry(SavingsGoal $goal, SavingsEntry $entry): RedirectResponse
    {
        $this->ensureOwner($goal);

        if (round($goal->totalSaved() - $entry->amount, 2) < 0) {
            throw ValidationException::withMessages(['entry' => 'Delete the withdrawal first, otherwise savings go below zero.']);
        }

        $entry->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return array_merge(['target_date' => null], $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'target_date' => ['nullable', 'date'],
        ]));
    }
}
