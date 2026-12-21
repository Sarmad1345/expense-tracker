<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavingsEntryRequest;
use App\Http\Requests\StoreSavingsGoalRequest;
use App\Http\Requests\UpdateSavingsGoalRequest;
use App\Models\SavingsEntry;
use App\Models\SavingsGoal;
use App\Services\SavingsGoalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavingsGoalController extends Controller
{
    public function __construct(private readonly SavingsGoalService $savings) {}

    public function index(Request $request): Response
    {
        return Inertia::render('savings/Index', $this->savings->getListings($request->user()));
    }

    public function store(StoreSavingsGoalRequest $request): RedirectResponse
    {
        $this->savings->createItem($request->validatedGoalData(), $request->user());

        return back();
    }

    public function update(UpdateSavingsGoalRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $this->savings->updateItem($goal, $request->validatedGoalData());

        return back();
    }

    public function destroy(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->savings->deleteItem($goal, $request->user());

        return back();
    }

    public function addEntry(StoreSavingsEntryRequest $request, SavingsGoal $goal): RedirectResponse
    {
        $this->savings->addEntry($goal, $request->validatedEntryData());

        return back();
    }

    public function destroyEntry(Request $request, SavingsGoal $goal, SavingsEntry $entry): RedirectResponse
    {
        $this->savings->deleteEntry($goal, $entry, $request->user());

        return back();
    }
}
