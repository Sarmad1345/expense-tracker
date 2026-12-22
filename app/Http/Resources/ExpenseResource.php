<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Expense */
class ExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'recurring_expense_id' => $this->recurring_expense_id,
            'amount' => (float) $this->amount,
            'date' => $this->date?->toDateString() ?? (string) $this->date,
            'note' => $this->note,
            'payment_method' => $this->payment_method,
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
            'tags' => $this->whenLoaded('tags', function () {
                return $this->tags->map(fn ($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ])->values()->all();
            }),
        ];
    }
}
