<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\RecurringExpense */
class RecurringExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'amount' => (float) $this->amount,
            'frequency' => $this->frequency ?? 'monthly',
            'day_of_month' => (int) $this->day_of_month,
            'next_run_date' => $this->next_run_date?->toDateString(),
            'payment_method' => $this->payment_method,
            'active' => (bool) $this->active,
            'last_generated_month' => $this->last_generated_month,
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
        ];
    }
}
