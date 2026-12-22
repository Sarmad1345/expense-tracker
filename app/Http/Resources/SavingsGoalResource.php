<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SavingsGoal */
class SavingsGoalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'target_amount' => (float) $this->target_amount,
            'target_date' => $this->target_date?->toDateString(),
            'saved' => (float) $this->totalSaved(),
            'monthly_needed' => $this->monthlyNeeded(),
            'entries' => $this->whenLoaded('entries', function () {
                return $this->entries->map(fn ($entry) => [
                    'id' => $entry->id,
                    'amount' => (float) $entry->amount,
                    'date' => $entry->date?->toDateString() ?? (string) $entry->date,
                    'affects_budget' => (bool) $entry->affects_budget,
                ])->values()->all();
            }),
        ];
    }
}
