<?php

namespace App\Http\Requests;

use App\Models\RecurringIncome;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecurringIncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recurringIncome = $this->route('recurringIncome');

        return $recurringIncome instanceof RecurringIncome
            && (int) $recurringIncome->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'note' => ['nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'source.required' => 'Source name is required.',
            'amount.gt' => 'Amount must be greater than zero.',
            'day_of_month.between' => 'Day of month must be between 1 and 31.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedRecurringData(): array
    {
        $data = $this->validated();
        $data['active'] = $this->boolean('active', true);

        return $data;
    }
}
