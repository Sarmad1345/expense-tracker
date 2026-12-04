<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\MonthSummary;
use App\Services\QuickExpenseParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    private const SORT_OPTIONS = ['date_desc', 'date_asc', 'amount_desc', 'amount_asc'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));

        $query = $this->filteredQuery($request, $user, $month);
        $this->applySort($query, $this->sortOption($request));
        $expenses = $query->with(['category', 'tags'])->get();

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

        $query = $this->filteredQuery($request, $user, $month)->with(['category', 'tags']);
        $this->applySort($query, $request->query('sort') ? $this->sortOption($request) : 'date_asc');
        $expenses = $query->get();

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
            'sort' => $this->sortOption($request),
        ];
    }

    private function sortOption(Request $request): string
    {
        $sort = (string) $request->query('sort', 'date_desc');

        return in_array($sort, self::SORT_OPTIONS, true) ? $sort : 'date_desc';
    }

    private function applySort($query, string $sort): void
    {
        match ($sort) {
            'date_asc' => $query->orderBy('date')->orderBy('id'),
            'amount_desc' => $query->orderByDesc('amount')->orderByDesc('date')->orderByDesc('id'),
            'amount_asc' => $query->orderBy('amount')->orderByDesc('date')->orderByDesc('id'),
            default => $query->orderByDesc('date')->orderByDesc('id'),
        };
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
            $pattern = '%'.$escaped.'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw("note LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereHas('category', fn ($cq) => $cq->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern]))
                    ->orWhereHas('tags', fn ($tq) => $tq->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern]));
            });
        }

        return $query;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $tags = $data['tags'];
        unset($data['tags']);

        $expense = $request->user()->expenses()->create($data);
        $expense->tags()->sync(QuickExpenseParser::syncTagIds($request->user(), $tags));

        return back();
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);

        $data = $this->validated($request);
        $tags = $data['tags'];
        unset($data['tags']);

        $expense->update($data);
        $expense->tags()->sync(QuickExpenseParser::syncTagIds($request->user(), $tags));

        return back();
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);
        $expense->delete();

        return back();
    }

    public function duplicate(Request $request, Expense $expense): RedirectResponse
    {
        $this->ensureOwner($expense);

        $data = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $copy = $request->user()->expenses()->create([
            'category_id' => $expense->category_id,
            'amount' => $expense->amount,
            'date' => $data['date'] ?? Carbon::today()->toDateString(),
            'note' => $expense->note,
            'payment_method' => $expense->payment_method,
        ]);

        $tagIds = $expense->tags()->pluck('tags.id')->all();
        if ($tagIds !== []) {
            $copy->tags()->sync($tagIds);
        }

        return back();
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        $request->user()->expenses()->whereIn('id', $data['ids'])->delete();

        return back();
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'set_category' => ['sometimes', 'boolean'],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $user->id),
            ],
            'payment_method' => ['nullable', Rule::in(Expense::PAYMENT_METHODS)],
            'add_tags' => ['nullable', 'array', 'max:10'],
            'add_tags.*' => ['string', 'max:50'],
        ]);

        $expenses = $user->expenses()->whereIn('id', $data['ids'])->get();
        if ($expenses->isEmpty()) {
            return back();
        }

        $updates = [];
        if ($request->boolean('set_category')) {
            $updates['category_id'] = $data['category_id'] ?? null;
        }
        if (! empty($data['payment_method'])) {
            $updates['payment_method'] = $data['payment_method'];
        }
        if ($updates !== []) {
            $user->expenses()->whereIn('id', $expenses->pluck('id'))->update($updates);
        }

        if (! empty($data['add_tags'])) {
            $tagIds = QuickExpenseParser::syncTagIds($user, $data['add_tags']);
            foreach ($expenses as $expense) {
                $expense->tags()->syncWithoutDetaching($tagIds);
            }
        }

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
