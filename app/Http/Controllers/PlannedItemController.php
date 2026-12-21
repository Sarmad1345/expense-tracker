<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompletePlannedItemRequest;
use App\Http\Requests\MoveOverduePlannedItemsRequest;
use App\Http\Requests\StorePlannedItemRequest;
use App\Http\Requests\UpdatePlannedItemRequest;
use App\Models\PlannedItem;
use App\Services\PlannedItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlannedItemController extends Controller
{
    public function __construct(private readonly PlannedItemService $plannedItems) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'planner/Index',
            $this->plannedItems->getListings($request->query('month'), $request->user()),
        );
    }

    public function store(StorePlannedItemRequest $request): RedirectResponse
    {
        $this->plannedItems->createItem($request->validated(), $request->user());

        return back();
    }

    public function update(UpdatePlannedItemRequest $request, PlannedItem $plannedItem): RedirectResponse
    {
        $this->plannedItems->updateItem($plannedItem, $request->validated());

        return back();
    }

    public function complete(CompletePlannedItemRequest $request, PlannedItem $plannedItem): RedirectResponse
    {
        $this->plannedItems->completeItem($plannedItem, $request->validated(), $request->user());

        return back();
    }

    public function destroy(Request $request, PlannedItem $plannedItem): RedirectResponse
    {
        $this->plannedItems->deleteItem($plannedItem, $request->user());

        return back();
    }

    public function moveOverdue(MoveOverduePlannedItemsRequest $request): RedirectResponse
    {
        $this->plannedItems->moveOverdue($request->validated('month'), $request->user());

        return back();
    }
}
