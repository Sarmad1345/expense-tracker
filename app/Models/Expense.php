<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Expense extends Model
{
    use HasFactory;

    public const PAYMENT_METHODS = ['cash', 'card', 'jazzcash', 'easypaisa', 'bank', 'other'];

    public const SORT_OPTIONS = ['date_desc', 'date_asc', 'amount_desc', 'amount_asc'];

    protected $fillable = ['category_id', 'recurring_expense_id', 'amount', 'date', 'note', 'payment_method'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'date' => \App\Casts\PlainDate::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(RecurringExpense::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Scope expenses to a given calendar month.
     *
     * @param  Builder<Expense>  $query
     * @return Builder<Expense>
     */
    public function scopeForMonth(Builder $query, Carbon $month): Builder
    {
        return $query->whereBetween('date', [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ]);
    }

    /**
     * Apply validated filter parameters to an expense query.
     *
     * @param  Builder<Expense>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Expense>
     */
    public function scopeFilterBy(Builder $query, array $filters): Builder
    {
        if (! empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        $categoryId = $filters['category_id'] ?? null;
        if ($categoryId === 'none') {
            $query->whereNull('category_id');
        } elseif ($categoryId !== null && is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if (! empty($filters['tag_id']) && is_numeric($filters['tag_id'])) {
            $tagId = (int) $filters['tag_id'];
            $query->whereHas('tags', fn (Builder $q) => $q->where('tags.id', $tagId));
        }

        if (! empty($filters['payment_method']) && in_array($filters['payment_method'], self::PAYMENT_METHODS, true)) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== null && is_numeric($filters['min_amount'])) {
            $query->where('amount', '>=', (float) $filters['min_amount']);
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== null && is_numeric($filters['max_amount'])) {
            $query->where('amount', '<=', (float) $filters['max_amount']);
        }

        if (! empty($filters['search'])) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $filters['search']);
            $pattern = '%'.$escaped.'%';
            $query->where(function (Builder $q) use ($pattern) {
                $q->whereRaw("note LIKE ? ESCAPE '\\'", [$pattern])
                    ->orWhereHas('category', fn (Builder $cq) => $cq->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern]))
                    ->orWhereHas('tags', fn (Builder $tq) => $tq->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern]));
            });
        }

        return $query;
    }

    /**
     * Apply supported sorting to an expense query.
     *
     * @param  Builder<Expense>  $query
     * @return Builder<Expense>
     */
    public function scopeSorted(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'date_asc' => $query->orderBy('date')->orderBy('id'),
            'amount_desc' => $query->orderByDesc('amount')->orderByDesc('date')->orderByDesc('id'),
            'amount_asc' => $query->orderBy('amount')->orderByDesc('date')->orderByDesc('id'),
            default => $query->orderByDesc('date')->orderByDesc('id'),
        };
    }
}
