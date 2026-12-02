<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Tag;
use App\Services\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));

        $query = $this->filteredQuery($request, $user, $month);
        $expenses = $query->with(['category', 'tags'])->orderByDesc('date')->orderByDesc('id')->get();

        return Inertia::render('expenses/Index', [
            'expenses' => $expenses,
            'categories' => $user->categories()->orderBy('name')->get(),
            'tags' => $user->tags()->orderBy('name')->get(),
            'filters' => $this->filterValues($request),
            'month' => $month->format('Y-m'),
            'summary' => MonthSummary::for($user, $month),
            'total' => (float) $expenses->sum('amount'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));

        $expenses = $this->filteredQuery($request, $user, $month)
            ->with(['category', 'tags'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $filename = 'expenses-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($expenses) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Category', 'Amount', 'Payment Method', 'Tags', 'Note']);

            foreach ($expenses as $expense) {
                fputcsv($handle, [
                    $expense->date,
                    $expense->category?->name ?? '',
                    $expense->amount,
                    $expense->payment_method,
                    $expense->tags->pluck('name')->implode(', '),
                    $expense->note ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** @return array<string, mixed> */
    private function filterValues(Request $request): array
    {
        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('search', ''));
        $tagId = $request->query('tag_id');

        return [
            'category_id' => $categoryId !== null && $categoryId !== '' ? (string) $categoryId : null,
            'search' => $search !== '' ? $search : null,
            'tag_id' => is_numeric($tagId) ? (string) $tagId : null,
            'min_amount' => $request->query('min_amount') !== null && $request->query('min_amount') !== '' ? (string) $request->query('min_amount') : null,
            'max_amount' => $request->query('max_amount') !== null && $request->query('max_amount') !== '' ? (string) $request->query('max_amount') : null,
            'from' => $request->query('from') ?: null,
            'to' => $request->query('to') ?: null,
            'payment_method' => $request->query('payment_method') ?: null,
        ];
    }

    private function filteredQuery(Request $request, \App\Models\User $user, \Carbon\Carbon $month)
    {
        $range = [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()];
        $filters = $this->filterValues($request);

        $query = $user->expenses()->whereBetween('date', $range);

        if ($filters['from']) {
            $query->whereDate('date', '>=', $filters['from']);
        }

        if ($filters['to']) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        if ($filters['category_id'] === 'none') {
            $query->whereNull('category_id');
        } elseif (is_numeric($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if ($filters['tag_id'] !== null) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', (int) $filters['tag_id']));
        }

        if ($filters['payment_method'] && in_array($filters['payment_method'], Expense::PAYMENT_METHODS, true)) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if ($filters['min_amount'] !== null && is_numeric($filters['min_amount'])) {
            $query->where('amount', '>=', (float) $filters['min_amount']);
        }

        if ($filters['max_amount'] !== null && is_numeric($filters['max_amount'])) {
            $query->where('amount', '<=', (float) $filters['max_amount']);
        }

        if ($filters['search']) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['search']);
            $query->whereRaw("note LIKE ? ESCAPE '\\'", ['%'.$escaped.'%']);
        }

        return $query;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $tags = $data['tags'];
        unset($data['tags']);

        $expense = $request->user()->expenses()->create($data);
        $expense->tags()->sync($this->tagIds($request->user(), $tags));

        return back();
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);

        $data = $this->validated($request);
        $tags = $data['tags'];
        unset($data['tags']);

        $expense->update($data);
        $expense->tags()->sync($this->tagIds($request->user(), $tags));

        return back();
    }

    /**
     * @param  array<int, string>  $names
     * @return array<int>
     */
    private function tagIds(\App\Models\User $user, array $names): array
    {
        $names = collect($names)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->take(10);

        return $names->map(fn (string $name) => Tag::firstOrCreate(
            ['user_id' => $user->id, 'name' => $name],
        )->id)->all();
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
        return array_merge(['category_id' => null, 'note' => null, 'tags' => []], $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
        ]));
    }
}
