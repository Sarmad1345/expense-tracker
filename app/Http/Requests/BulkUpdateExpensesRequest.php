<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateExpensesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'set_category' => ['sometimes', 'boolean'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'payment_method' => ['nullable', Rule::in(Expense::PAYMENT_METHODS)],
            'add_tags' => ['nullable', 'array', 'max:10'],
            'add_tags.*' => ['string', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ids.required' => 'Select at least one expense to update.',
            'ids.min' => 'Select at least one expense to update.',
            'category_id.exists' => 'Selected category is invalid.',
            'payment_method.in' => 'Selected payment method is invalid.',
            'add_tags.max' => 'You can add up to 10 tags at once.',
        ];
    }
}
