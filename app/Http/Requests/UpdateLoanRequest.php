<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan instanceof Loan
            && (int) $loan->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Loan::TYPES)],
            'person' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'person.required' => 'Person name is required.',
            'amount.gt' => 'Amount must be greater than zero.',
            'due_date.after_or_equal' => 'Due date cannot be before the loan date.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedLoanData(): array
    {
        return array_merge(['due_date' => null, 'note' => null], $this->validated());
    }
}
