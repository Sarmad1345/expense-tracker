<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;

class PayLoanRequest extends FormRequest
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
        /** @var Loan $loan */
        $loan = $this->route('loan');

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.$loan->remaining()],
            'date' => ['required', 'date'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.max' => 'This is more than the remaining amount.',
            'amount.gt' => 'Amount must be greater than zero.',
        ];
    }
}
