<?php

namespace App\Http\Requests;

use App\Models\Income;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $income = $this->route('income');

        return $income instanceof Income
            && (int) $income->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Amount is required.',
            'amount.gt' => 'Amount must be greater than zero.',
            'date.required' => 'Date is required.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedIncomeData(): array
    {
        return array_merge(['source' => null, 'note' => null], $this->validated());
    }
}
