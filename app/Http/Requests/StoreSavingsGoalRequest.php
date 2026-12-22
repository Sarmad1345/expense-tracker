<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSavingsGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'target_date' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Goal name is required.',
            'target_amount.gt' => 'Target amount must be greater than zero.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedGoalData(): array
    {
        return array_merge(['target_date' => null], $this->validated());
    }
}
