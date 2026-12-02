<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));
        $range = [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()];

        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('search', ''));

        $query = $user->expenses()
            ->with('category')
            ->whereBetween('date', $range);

        if ($categoryId === 'none') {
            $query->whereNull('category_id');
        } elseif (is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->whereRaw("note LIKE ? ESCAPE '\\'", ['%'.$escaped.'%']);
        }

        $expenses = $query->orderByDesc('date')->orderByDesc('id')->get();

        return Inertia::render('expenses/Index', [
            'expenses' => $expenses,
            'categories' => $user->categories()->orderBy('name')->get(),
            'filters' => [
                'category_id' => $categoryId !== null && $categoryId !== '' ? (string) $categoryId : null,
                'search' => $search !== '' ? $search : null,
            ],
            'month' => $month->format('Y-m'),
            'summary' => MonthSummary::for($user, $month),
            'total' => (float) $expenses->sum('amount'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->expenses()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);
        $expense->update($this->validated($request));

        return back();
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);
        $expense->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        // Missing optional fields mean "clear it" (PUT replaces the record).
        return array_merge(['category_id' => null, 'note' => null], $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
        ]));
    }
}
