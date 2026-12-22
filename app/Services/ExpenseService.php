<?php

namespace App\Services;

use App\Http\Resources\ExpenseCollection;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseService
{
    /**
     * Get filtered expenses listing payload for the index page.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getListings(array $rawFilters, User $actor): array
    {
        $month = MonthSummary::parseMonth($rawFilters['month'] ?? null);
        $filters = $this->normalizeFilters($rawFilters);

        $expenses = $actor->expenses()
            ->forMonth($month)
            ->filterBy($filters)
            ->sorted($filters['sort'])
            ->with(['category', 'tags'])
            ->get();

        return [
            'expenses' => (new ExpenseCollection($expenses))->resolve(),
            'categories' => $actor->categories()->orderBy('name')->get(),
            'tags' => $actor->tags()->orderBy('name')->get(),
            'filters' => $filters,
            'month' => $month->format('Y-m'),
            'summary' => MonthSummary::for($actor, $month),
            'total' => (float) $expenses->sum('amount'),
        ];
    }

    /**
     * Stream filtered expenses as a CSV download.
     *
     * @param  array<string, mixed>  $rawFilters
     */
    public function exportCsv(array $rawFilters, User $actor): StreamedResponse
    {
        $month = MonthSummary::parseMonth($rawFilters['month'] ?? null);
        $filters = $this->normalizeFilters($rawFilters, 'date_asc');

        $expenses = $actor->expenses()
            ->forMonth($month)
            ->filterBy($filters)
            ->sorted($filters['sort'])
            ->with(['category', 'tags'])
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

    /**
     * Create an expense and sync its tags atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function createItem(array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($data, $actor): Expense {
            $tags = $data['tags'] ?? [];
            unset($data['tags']);

            $expense = $actor->expenses()->create($data);
            $expense->tags()->sync(QuickExpenseParser::syncTagIds($actor, $tags));

            return $expense;
        });
    }

    /**
     * Update an expense and sync its tags atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(Expense $expense, array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($expense, $data, $actor): Expense {
            $tags = $data['tags'] ?? [];
            unset($data['tags']);

            $expense->update($data);
            $expense->tags()->sync(QuickExpenseParser::syncTagIds($actor, $tags));

            return $expense;
        });
    }

    /**
     * Delete an expense belonging to the acting user.
     */
    public function deleteItem(Expense $expense, User $actor): void
    {
        abort_unless((int) $expense->user_id === (int) $actor->id, 403);
        $expense->delete();
    }

    /**
     * Duplicate an expense to a target date along with its tags.
     *
     * @param  array<string, mixed>  $data
     */
    public function duplicateItem(Expense $expense, array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($expense, $data, $actor): Expense {
            $copy = $actor->expenses()->create([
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

            return $copy;
        });
    }

    /**
     * Delete multiple expenses owned by the acting user.
     *
     * @param  array<int, int>  $ids
     */
    public function bulkDeleteItems(array $ids, User $actor): int
    {
        return $actor->expenses()->whereIn('id', $ids)->delete();
    }

    /**
     * Bulk update category, payment method, and/or tags on user expenses.
     *
     * @param  array<string, mixed>  $data
     */
    public function bulkUpdateItems(array $data, User $actor): void
    {
        DB::transaction(function () use ($data, $actor): void {
            $expenses = $actor->expenses()->whereIn('id', $data['ids'])->get();
            if ($expenses->isEmpty()) {
                return;
            }

            $updates = [];
            if (! empty($data['set_category'])) {
                $updates['category_id'] = $data['category_id'] ?? null;
            }
            if (! empty($data['payment_method'])) {
                $updates['payment_method'] = $data['payment_method'];
            }
            if ($updates !== []) {
                $actor->expenses()->whereIn('id', $expenses->pluck('id'))->update($updates);
            }

            if (! empty($data['add_tags'])) {
                $tagIds = QuickExpenseParser::syncTagIds($actor, $data['add_tags']);
                foreach ($expenses as $expense) {
                    $expense->tags()->syncWithoutDetaching($tagIds);
                }
            }
        });
    }

    /**
     * Parse quick-entry text, persist the expense, and return a flash summary.
     *
     * @throws ValidationException
     */
    public function createFromQuickText(string $text, User $actor): string
    {
        $attributes = QuickExpenseParser::parse($text, $actor->categories()->get());

        if ($attributes === null) {
            throw ValidationException::withMessages([
                'text' => 'Start or end with an amount, e.g. "500 grocery milk".',
            ]);
        }

        $expense = DB::transaction(function () use ($attributes, $actor): Expense {
            $tags = $attributes['tags'] ?? [];
            unset($attributes['tags']);

            $expense = $actor->expenses()->create($attributes);
            if ($tags !== []) {
                $expense->tags()->sync(QuickExpenseParser::syncTagIds($actor, $tags));
            }

            return $expense;
        });

        return collect([
            'Rs '.number_format($expense->amount, fmod($expense->amount, 1) ? 2 : 0),
            $expense->category?->name ?? 'Uncategorized',
            $expense->note,
            $expense->date->format('d M'),
        ])->filter()->implode(' · ');
    }

    /**
     * Normalize filter parameters for querying and returning to the page.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $raw, string $defaultSort = 'date_desc'): array
    {
        $categoryId = $raw['category_id'] ?? null;
        $search = trim((string) ($raw['search'] ?? ''));
        $tagId = $raw['tag_id'] ?? null;
        $sort = (string) ($raw['sort'] ?? $defaultSort);

        return [
            'category_id' => $categoryId !== null && $categoryId !== '' ? (string) $categoryId : null,
            'search' => $search !== '' ? $search : null,
            'tag_id' => is_numeric($tagId) ? (string) $tagId : null,
            'min_amount' => isset($raw['min_amount']) && $raw['min_amount'] !== '' ? (string) $raw['min_amount'] : null,
            'max_amount' => isset($raw['max_amount']) && $raw['max_amount'] !== '' ? (string) $raw['max_amount'] : null,
            'from' => ! empty($raw['from']) ? (string) $raw['from'] : null,
            'to' => ! empty($raw['to']) ? (string) $raw['to'] : null,
            'payment_method' => ! empty($raw['payment_method']) ? (string) $raw['payment_method'] : null,
            'sort' => in_array($sort, Expense::SORT_OPTIONS, true) ? $sort : $defaultSort,
        ];
    }
}
