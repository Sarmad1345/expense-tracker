<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'month.required' => 'Month is required.',
            'month.date_format' => 'Month must be in YYYY-MM format.',
            'amount.required' => 'Budget amount is required.',
            'amount.min' => 'Budget amount cannot be negative.',
        ];
    }
}
