<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PlannedItem */
class PlannedItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'expense_id' => $this->expense_id,
            'title' => $this->title,
            'estimated_amount' => (float) $this->estimated_amount,
            'due_date' => $this->due_date?->toDateString() ?? (string) $this->due_date,
            'status' => $this->status,
            'note' => $this->note,
            'category' => $this->whenLoaded('category', function () {
                return $this->category ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'icon' => $this->category->icon,
                    'color' => $this->category->color,
                    'monthly_limit' => $this->category->monthly_limit !== null
                        ? (float) $this->category->monthly_limit
                        : null,
                ] : null;
            }),
            'expense' => $this->whenLoaded('expense', function () {
                return $this->expense ? [
                    'id' => $this->expense->id,
                    'category_id' => $this->expense->category_id,
                    'recurring_expense_id' => $this->expense->recurring_expense_id,
                    'amount' => (float) $this->expense->amount,
                    'date' => $this->expense->date?->toDateString() ?? (string) $this->expense->date,
                    'note' => $this->expense->note,
                    'payment_method' => $this->expense->payment_method,
                ] : null;
            }),
        ];
    }
}
