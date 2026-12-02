<?php

namespace App\Http\Controllers;

use App\Models\Income;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->user()->incomes()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, Income $income): RedirectResponse
    {
        $this->ensureOwner($income);
        $income->update($this->validated($request));

        return back();
    }

    public function destroy(Income $income): RedirectResponse
    {
        $this->ensureOwner($income);
        $income->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return array_merge(['source' => null, 'note' => null], $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]));
    }
}
