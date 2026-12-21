<?php

namespace App\Http\Requests;

use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSavingsEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal instanceof SavingsGoal
            && (int) $goal->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['add', 'withdraw'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'date' => ['required', 'date'],
            'affects_budget' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.gt' => 'Amount must be greater than zero.',
            'date.required' => 'Date is required.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedEntryData(): array
    {
        $data = $this->validated();
        $data['affects_budget'] = $this->boolean('affects_budget');

        return $data;
    }
}
