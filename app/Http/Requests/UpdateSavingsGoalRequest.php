<?php

namespace App\Http\Requests;

use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSavingsGoalRequest extends FormRequest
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
