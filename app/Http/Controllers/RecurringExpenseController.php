<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Services\RecurringExpenseGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecurringExpenseController extends Controller
{
    public function __construct(private RecurringExpenseGenerator $generator) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $items = $user->recurringExpenses()
            ->with('category')
            ->orderByDesc('active')
            ->orderBy('day_of_month')
            ->orderBy('title')
            ->get();

        return Inertia::render('recurring/Index', [
            'items' => $items,
            'categories' => $user->categories()->orderBy('name')->get(),
            'monthly_total' => (float) $items->where('active', true)->sum('amount'),
            'current_month' => Carbon::today()->format('Y-m'),
        ]);
    }

    /**
     * New items: if "include_this_month" is ticked (default) and the day has
     * already passed, this month's expense is created right away. If unticked,
     * this month is marked as done and the first expense comes next month.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $includeThisMonth = $request->boolean('include_this_month', true);

        $request->user()->recurringExpenses()->create($data + [
            'last_generated_month' => $includeThisMonth ? null : Carbon::today()->format('Y-m'),
        ]);

        $this->generator->generateDue($request->user());

        return back();
    }

    public function update(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->ensureOwner($recurringExpense);
        $recurringExpense->update($this->validated($request));

        // e.g. re-activated or day moved earlier: generate this month's entry if it's due.
        $this->generator->generateDue($request->user());

        return back();
    }

    /** Expenses already generated from this item are kept (recurring_expense_id is nulled). */
    public function destroy(RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->ensureOwner($recurringExpense);
        $recurringExpense->delete();

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'active' => ['sometimes', 'boolean'],
        ]);

        $data['active'] = $request->boolean('active', true);

        return $data;
    }
}
