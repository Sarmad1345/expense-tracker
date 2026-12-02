<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));
        $range = [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()];

        $categories = $user->categories()
            ->withSum(['expenses as spent' => fn ($q) => $q->whereBetween('date', $range)], 'amount')
            ->withCount('expenses')
            ->orderBy('name')
            ->get()
            ->map(function (Category $category) {
                $category->spent = (float) ($category->spent ?? 0);

                return $category;
            });

        $uncategorized = (float) $user->expenses()
            ->whereNull('category_id')
            ->whereBetween('date', $range)
            ->sum('amount');

        return Inertia::render('categories/Index', [
            'categories' => $categories,
            'uncategorized_spent' => $uncategorized,
            'month' => $month->format('Y-m'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->categories()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->ensureOwner($category);
        $category->update($this->validated($request, $category));

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->ensureOwner($category);
        $category->delete(); // expenses keep, category_id -> null via FK

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        $unique = Rule::unique('categories', 'name')->where('user_id', $request->user()->id);
        if ($category) {
            $unique->ignore($category->id);
        }

        return array_merge(['icon' => null, 'monthly_limit' => null], $request->validate([
            'name' => ['required', 'string', 'max:50', $unique],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'monthly_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ]));
    }
}
