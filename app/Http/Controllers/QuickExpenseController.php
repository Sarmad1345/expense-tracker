<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickExpenseRequest;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;

class QuickExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function store(QuickExpenseRequest $request): RedirectResponse
    {
        $summary = $this->expenses->createFromQuickText(
            $request->validated('text'),
            $request->user(),
        );

        return back()->with('quick_added', $summary);
    }
}
