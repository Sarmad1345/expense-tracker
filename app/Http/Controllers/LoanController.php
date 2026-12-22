<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): Response
    {
        return Inertia::render('loans/Index', $this->loans->getListings($request->user()));
    }

    public function store(StoreLoanRequest $request): RedirectResponse
    {
        $this->loans->createItem($request->validatedLoanData(), $request->user());

        return back();
    }

    public function update(UpdateLoanRequest $request, Loan $loan): RedirectResponse
    {
        $this->loans->updateItem($loan, $request->validatedLoanData());

        return back();
    }

    public function destroy(Request $request, Loan $loan): RedirectResponse
    {
        $this->loans->deleteItem($loan, $request->user());

        return back();
    }

    public function pay(PayLoanRequest $request, Loan $loan): RedirectResponse
    {
        $this->loans->payLoan($loan, $request->validated());

        return back();
    }

    public function destroyPayment(Request $request, Loan $loan, LoanPayment $payment): RedirectResponse
    {
        $this->loans->deletePayment($loan, $payment, $request->user());

        return back();
    }
}
