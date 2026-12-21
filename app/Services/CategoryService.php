<?php

namespace App\Services;

use App\Http\Resources\CategoryCollection;
use App\Models\Category;
use App\Models\User;

class CategoryService
{
    /**
     * Get categories with monthly spent totals and uncategorized spending.
     *
     * @return array<string, mixed>
     */
    public function getListings(?string $monthParam, User $actor): array
    {
        $month = MonthSummary::parseMonth($monthParam);
        $range = [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ];

        $categories = $actor->categories()
            ->withSum(['expenses as spent' => fn ($q) => $q->whereBetween('date', $range)], 'amount')
            ->withCount('expenses')
            ->orderBy('name')
            ->get();

        $uncategorized = (float) $actor->expenses()
            ->whereNull('category_id')
            ->whereBetween('date', $range)
            ->sum('amount');

        return [
            'categories' => (new CategoryCollection($categories))->resolve(),
            'uncategorized_spent' => $uncategorized,
            'month' => $month->format('Y-m'),
        ];
    }

    /** @param array<string, mixed> $data */
    public function createItem(array $data, User $actor): Category
    {
        return $actor->categories()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateItem(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    public function deleteItem(Category $category, User $actor): void
    {
        abort_unless((int) $category->user_id === (int) $actor->id, 403);
        $category->delete(); // expenses keep, category_id -> null via FK
    }
}
