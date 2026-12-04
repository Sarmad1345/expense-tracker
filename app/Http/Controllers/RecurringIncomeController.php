<?php

namespace App\Http\Controllers;

use App\Models\RecurringIncome;
use App\Services\RecurringExpenseGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RecurringIncomeController extends Controller
{
    public function __construct(private RecurringExpenseGenerator $generator) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $includeThisMonth = $request->boolean('include_this_month', true);

        $request->user()->recurringIncomes()->create($data + [
            'last_generated_month' => $includeThisMonth ? null : Carbon::today()->format('Y-m'),
        ]);

        $this->generator->generateDueIncomes($request->user());

        return back();
    }

    public function update(Request $request, RecurringIncome $recurringIncome): RedirectResponse
    {
        $this->ensureOwner($recurringIncome);
        $recurringIncome->update($this->validated($request));

        $this->generator->generateDueIncomes($request->user());

        return back();
    }

    public function destroy(RecurringIncome $recurringIncome): RedirectResponse
    {
        $this->ensureOwner($recurringIncome);
        $recurringIncome->delete();

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'source' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'note' => ['nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $data['active'] = $request->boolean('active', true);

        return $data;
    }
}
