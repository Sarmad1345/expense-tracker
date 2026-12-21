<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBudgetRequest;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'budget/Index',
            $this->budgets->getListings($request->query('month'), $request->user()),
        );
    }

    public function update(UpdateBudgetRequest $request): RedirectResponse
    {
        $this->budgets->updateItem($request->validated(), $request->user());

        return back();
    }
}
