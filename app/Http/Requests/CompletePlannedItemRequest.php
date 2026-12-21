<?php

namespace App\Http\Requests;

use App\Models\Expense;
use App\Models\PlannedItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompletePlannedItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plannedItem = $this->route('plannedItem');

        return $plannedItem instanceof PlannedItem
            && (int) $plannedItem->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['nullable', 'date'],
            'payment_method' => ['nullable', Rule::in(Expense::PAYMENT_METHODS)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.gt' => 'Amount must be greater than zero.',
            'payment_method.in' => 'Selected payment method is invalid.',
        ];
    }
}
