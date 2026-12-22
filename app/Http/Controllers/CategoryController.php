<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'categories/Index',
            $this->categories->getListings($request->query('month'), $request->user()),
        );
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categories->createItem($request->validatedCategoryData(), $request->user());

        return back();
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->updateItem($category, $request->validatedCategoryData());

        return back();
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->categories->deleteItem($category, $request->user());

        return back();
    }
}
