<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecurringExpenseRequest;
use App\Http\Requests\UpdateRecurringExpenseRequest;
use App\Models\RecurringExpense;
use App\Services\RecurringExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecurringExpenseController extends Controller
{
    public function __construct(private readonly RecurringExpenseService $recurringExpenses) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'recurring/Index',
            $this->recurringExpenses->getListings($request->user()),
        );
    }

    public function store(StoreRecurringExpenseRequest $request): RedirectResponse
    {
        $this->recurringExpenses->createItem(
            $request->validatedRecurringData(),
            $request->boolean('include_this_month', true),
            $request->user(),
        );

        return back();
    }

    public function update(UpdateRecurringExpenseRequest $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->recurringExpenses->updateItem(
            $recurringExpense,
            $request->validatedRecurringData(),
            $request->user(),
        );

        return back();
    }

    public function destroy(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->recurringExpenses->deleteItem($recurringExpense, $request->user());

        return back();
    }

    public function logNow(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->recurringExpenses->logNow($recurringExpense, $request->user());

        return back();
    }

    public function skipNext(Request $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->recurringExpenses->skipNext($recurringExpense, $request->user());

        return back();
    }
}
