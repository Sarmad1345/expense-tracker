<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncomeRequest;
use App\Http\Requests\UpdateIncomeRequest;
use App\Models\Income;
use App\Services\IncomeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    public function __construct(private readonly IncomeService $incomes) {}

    public function store(StoreIncomeRequest $request): RedirectResponse
    {
        $this->incomes->createItem($request->validatedIncomeData(), $request->user());

        return back();
    }

    public function update(UpdateIncomeRequest $request, Income $income): RedirectResponse
    {
        $this->incomes->updateItem($income, $request->validatedIncomeData());

        return back();
    }

    public function destroy(Request $request, Income $income): RedirectResponse
    {
        $this->incomes->deleteItem($income, $request->user());

        return back();
    }
}
