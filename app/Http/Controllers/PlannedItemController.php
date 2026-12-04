<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\PlannedItem;
use App\Services\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlannedItemController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = MonthSummary::parseMonth($request->query('month'));
        $today = Carbon::today();
        $start = $month->copy()->startOfMonth();
        $range = [$start->toDateString(), $month->copy()->endOfMonth()->toDateString()];
        $isCurrentMonth = $start->isSameMonth($today);

        $pending = $user->plannedItems()
            ->with('category')
            ->where('status', PlannedItem::STATUS_PENDING)
            ->whereBetween('due_date', $range)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $done = $user->plannedItems()
            ->with(['category', 'expense'])
            ->where('status', PlannedItem::STATUS_DONE)
            ->whereBetween('due_date', $range)
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->get();

        // Still-pending items from earlier months, shown when viewing the current month.
        $overdue = $isCurrentMonth
            ? $user->plannedItems()
                ->with('category')
                ->where('status', PlannedItem::STATUS_PENDING)
                ->where('due_date', '<', $range[0])
                ->orderBy('due_date')
                ->get()
            : collect();

        return Inertia::render('planner/Index', [
            'month' => $start->format('Y-m'),
            'today' => $today->toDateString(),
            'summary' => MonthSummary::for($user, $month),
            'pending' => $pending,
            'done' => $done,
            'overdue' => $overdue,
            'categories' => $user->categories()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->plannedItems()->create($this->validated($request) + [
            'status' => PlannedItem::STATUS_PENDING,
        ]);

        return back();
    }

    /**
     * Edits the item. Sending only {status: "pending"} for a done item is an
     * "undo": the linked expense is deleted and the item becomes pending again.
     */
    public function update(Request $request, PlannedItem $plannedItem): RedirectResponse
    {
        $this->ensureOwner($plannedItem);

        if ($request->input('status') === PlannedItem::STATUS_PENDING && $plannedItem->status === PlannedItem::STATUS_DONE) {
            DB::transaction(function () use ($plannedItem) {
                $expense = $plannedItem->expense;
                $plannedItem->update(['status' => PlannedItem::STATUS_PENDING, 'expense_id' => null]);
                $expense?->delete();
            });

            return back();
        }

        $plannedItem->update($this->validated($request));

        return back();
    }

    public function complete(Request $request, PlannedItem $plannedItem): RedirectResponse
    {
        $this->ensureOwner($plannedItem);

        if ($plannedItem->status === PlannedItem::STATUS_DONE) {
            return back();
        }

        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['nullable', 'date'],
            'payment_method' => ['nullable', Rule::in(Expense::PAYMENT_METHODS)],
        ]);

        DB::transaction(function () use ($request, $plannedItem, $data) {
            $expense = $request->user()->expenses()->create([
                'category_id' => $plannedItem->category_id,
                'amount' => $data['amount'] ?? $plannedItem->estimated_amount,
                'date' => $data['date'] ?? Carbon::today()->toDateString(),
                'note' => $plannedItem->title,
                'payment_method' => $data['payment_method'] ?? 'cash',
            ]);

            $plannedItem->update([
                'status' => PlannedItem::STATUS_DONE,
                'expense_id' => $expense->id,
            ]);
        });

        return back();
    }

    /** Deleting a plan keeps any expense it created. */
    public function destroy(PlannedItem $plannedItem): RedirectResponse
    {
        $this->ensureOwner($plannedItem);
        $plannedItem->delete();

        return back();
    }

    public function moveOverdue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $today = Carbon::today();
        $month = MonthSummary::parseMonth($data['month'] ?? null);
        $start = $month->copy()->startOfMonth();
        $targetDate = $month->isSameMonth($today) ? $today->toDateString() : $start->toDateString();

        $request->user()->plannedItems()
            ->where('status', PlannedItem::STATUS_PENDING)
            ->where('due_date', '<', $start->toDateString())
            ->update(['due_date' => $targetDate]);

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'estimated_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'due_date' => ['required', 'date'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
