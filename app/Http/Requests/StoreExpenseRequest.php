<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Amount is required.',
            'amount.gt' => 'Amount must be greater than zero.',
            'date.required' => 'Date is required.',
            'category_id.exists' => 'Selected category is invalid.',
            'payment_method.in' => 'Selected payment method is invalid.',
            'tags.max' => 'You can add up to 10 tags.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedExpenseData(): array
    {
        return array_merge(
            ['category_id' => null, 'note' => null, 'tags' => []],
            $this->validated(),
        );
    }
}
