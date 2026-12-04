<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Services\RecurringExpenseGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

        $monthlyTotal = round($items->where('active', true)->sum(fn (RecurringExpense $item) => $item->monthlyEquivalent()), 2);

        return Inertia::render('recurring/Index', [
            'items' => $items,
            'categories' => $user->categories()->orderBy('name')->get(),
            'monthly_total' => $monthlyTotal,
            'current_month' => Carbon::today()->format('Y-m'),
        ]);
    }

    /**
     * New items: for monthly bills, if "include_this_month" is ticked (default) and
     * the day has already passed, this month's expense is created right away.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $includeThisMonth = $request->boolean('include_this_month', true);

        $lastGeneratedMonth = ($data['frequency'] === 'monthly' && ! $includeThisMonth)
            ? Carbon::today()->format('Y-m')
            : null;

        $request->user()->recurringExpenses()->create($data + [
            'last_generated_month' => $lastGeneratedMonth,
        ]);

        $this->generator->generateDue($request->user());

        return back();
    }

    public function update(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->ensureOwner($recurringExpense);
        $recurringExpense->update($this->validated($request));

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

    public function logNow(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->ensureOwner($recurringExpense);
        $today = Carbon::today();

        DB::transaction(function () use ($request, $recurringExpense, $today) {
            $request->user()->expenses()->create([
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

        return back();
    }

    public function skipNext(RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->ensureOwner($recurringExpense);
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

        return back();
    }

    private function validated(Request $request): array
    {
        $frequency = (string) $request->input('frequency', 'monthly');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'frequency' => ['sometimes', Rule::in(RecurringExpense::FREQUENCIES)],
            'day_of_month' => [$frequency === 'monthly' ? 'required' : 'nullable', 'integer', 'between:1,31'],
            'next_run_date' => [$frequency === 'monthly' ? 'nullable' : 'required', 'date'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'active' => ['sometimes', 'boolean'],
        ]);

        $data['frequency'] = $data['frequency'] ?? 'monthly';
        $data['active'] = $request->boolean('active', true);

        if ($data['frequency'] !== 'monthly') {
            $data['day_of_month'] = Carbon::parse($data['next_run_date'])->day;
        } else {
            $data['next_run_date'] = null;
        }

        return $data;
    }
}
