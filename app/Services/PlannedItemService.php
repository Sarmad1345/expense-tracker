<?php

namespace App\Services;

use App\Http\Resources\PlannedItemCollection;
use App\Models\PlannedItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PlannedItemService
{
    /** @return array<string, mixed> */
    public function getListings(?string $monthParam, User $actor): array
    {
        $month = MonthSummary::parseMonth($monthParam);
        $today = Carbon::today();
        $start = $month->copy()->startOfMonth();
        $range = [$start->toDateString(), $month->copy()->endOfMonth()->toDateString()];
        $isCurrentMonth = $start->isSameMonth($today);

        $pending = $actor->plannedItems()
            ->with('category')
            ->where('status', PlannedItem::STATUS_PENDING)
            ->whereBetween('due_date', $range)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $done = $actor->plannedItems()
            ->with(['category', 'expense'])
            ->where('status', PlannedItem::STATUS_DONE)
            ->whereBetween('due_date', $range)
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->get();

        $overdue = $isCurrentMonth
            ? $actor->plannedItems()
                ->with('category')
                ->where('status', PlannedItem::STATUS_PENDING)
                ->where('due_date', '<', $range[0])
                ->orderBy('due_date')
                ->get()
            : collect();

        return [
            'month' => $start->format('Y-m'),
            'today' => $today->toDateString(),
            'summary' => MonthSummary::for($actor, $month),
            'pending' => (new PlannedItemCollection($pending))->resolve(),
            'done' => (new PlannedItemCollection($done))->resolve(),
            'overdue' => (new PlannedItemCollection($overdue))->resolve(),
            'categories' => $actor->categories()->orderBy('name')->get(),
        ];
    }

    /** @param array<string, mixed> $data */
    public function createItem(array $data, User $actor): PlannedItem
    {
        return $actor->plannedItems()->create($data + [
            'status' => PlannedItem::STATUS_PENDING,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function updateItem(PlannedItem $plannedItem, array $data): PlannedItem
    {
        if (($data['status'] ?? null) === PlannedItem::STATUS_PENDING && $plannedItem->status === PlannedItem::STATUS_DONE) {
            DB::transaction(function () use ($plannedItem): void {
                $expense = $plannedItem->expense;
                $plannedItem->update(['status' => PlannedItem::STATUS_PENDING, 'expense_id' => null]);
                $expense?->delete();
            });

            return $plannedItem->fresh();
        }

        $plannedItem->update($data);

        return $plannedItem;
    }

    /** @param array<string, mixed> $data */
    public function completeItem(PlannedItem $plannedItem, array $data, User $actor): void
    {
        if ($plannedItem->status === PlannedItem::STATUS_DONE) {
            return;
        }

        DB::transaction(function () use ($actor, $plannedItem, $data): void {
            $expense = $actor->expenses()->create([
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
    }

    public function deleteItem(PlannedItem $plannedItem, User $actor): void
    {
        abort_unless((int) $plannedItem->user_id === (int) $actor->id, 403);
        $plannedItem->delete();
    }

    public function moveOverdue(?string $monthParam, User $actor): void
    {
        $today = Carbon::today();
        $month = MonthSummary::parseMonth($monthParam);
        $start = $month->copy()->startOfMonth();
        $targetDate = $month->isSameMonth($today) ? $today->toDateString() : $start->toDateString();

        $actor->plannedItems()
            ->where('status', PlannedItem::STATUS_PENDING)
            ->where('due_date', '<', $start->toDateString())
            ->update(['due_date' => $targetDate]);
    }
}
