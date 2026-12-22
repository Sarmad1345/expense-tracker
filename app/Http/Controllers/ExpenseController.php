<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkDestroyExpensesRequest;
use App\Http\Requests\BulkUpdateExpensesRequest;
use App\Http\Requests\DuplicateExpenseRequest;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'expenses/Index',
            $this->expenses->getListings($request->query(), $request->user()),
        );
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->expenses->exportCsv($request->query(), $request->user());
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $this->expenses->createItem($request->validatedExpenseData(), $request->user());

        return back();
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->expenses->updateItem($expense, $request->validatedExpenseData(), $request->user());

        return back();
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->expenses->deleteItem($expense, $request->user());

        return back();
    }

    public function duplicate(DuplicateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->expenses->duplicateItem($expense, $request->validated(), $request->user());

        return back();
    }

    public function bulkDestroy(BulkDestroyExpensesRequest $request): RedirectResponse
    {
        $this->expenses->bulkDeleteItems($request->validated('ids'), $request->user());

        return back();
    }

    public function bulkUpdate(BulkUpdateExpensesRequest $request): RedirectResponse
    {
        $this->expenses->bulkUpdateItems($request->validated(), $request->user());

        return back();
    }
}
