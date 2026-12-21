<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecurringIncomeRequest;
use App\Http\Requests\UpdateRecurringIncomeRequest;
use App\Models\RecurringIncome;
use App\Services\RecurringIncomeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecurringIncomeController extends Controller
{
    public function __construct(private readonly RecurringIncomeService $recurringIncomes) {}

    public function store(StoreRecurringIncomeRequest $request): RedirectResponse
    {
        $this->recurringIncomes->createItem(
            $request->validatedRecurringData(),
            $request->boolean('include_this_month', true),
            $request->user(),
        );

        return back();
    }

    public function update(UpdateRecurringIncomeRequest $request, RecurringIncome $recurringIncome): RedirectResponse
    {
        $this->recurringIncomes->updateItem(
            $recurringIncome,
            $request->validatedRecurringData(),
            $request->user(),
        );

        return back();
    }

    public function destroy(Request $request, RecurringIncome $recurringIncome): RedirectResponse
    {
        $this->recurringIncomes->deleteItem($recurringIncome, $request->user());

        return back();
    }
}
