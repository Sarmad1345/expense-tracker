<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Loan */
class LoanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'person' => $this->person,
            'amount' => (float) $this->amount,
            'date' => $this->date?->toDateString() ?? (string) $this->date,
            'due_date' => $this->due_date?->toDateString(),
            'note' => $this->note,
            'remaining' => (float) $this->remaining(),
            'payments' => $this->whenLoaded('payments', function () {
                return $this->payments->map(fn ($payment) => [
                    'id' => $payment->id,
                    'amount' => (float) $payment->amount,
                    'date' => $payment->date?->toDateString() ?? (string) $payment->date,
                ])->values()->all();
            }),
        ];
    }
}
