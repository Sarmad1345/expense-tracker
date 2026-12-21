<?php

namespace App\Http\Requests;

use App\Models\Expense;
use App\Models\RecurringExpense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UpdateRecurringExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recurringExpense = $this->route('recurringExpense');

        return $recurringExpense instanceof RecurringExpense
            && (int) $recurringExpense->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $frequency = (string) $this->input('frequency', 'monthly');

        return [
            'title' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'frequency' => ['sometimes', Rule::in(RecurringExpense::FREQUENCIES)],
            'day_of_month' => [$frequency === 'monthly' ? 'required' : 'nullable', 'integer', 'between:1,31'],
            'next_run_date' => [$frequency === 'monthly' ? 'nullable' : 'required', 'date'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Title is required.',
            'amount.gt' => 'Amount must be greater than zero.',
            'day_of_month.between' => 'Day of month must be between 1 and 31.',
            'next_run_date.required' => 'Next run date is required for this schedule.',
            'category_id.exists' => 'Selected category is invalid.',
            'payment_method.in' => 'Selected payment method is invalid.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedRecurringData(): array
    {
        $data = $this->validated();
        $data['frequency'] = $data['frequency'] ?? 'monthly';
        $data['active'] = $this->boolean('active', true);

        if ($data['frequency'] !== 'monthly') {
            $data['day_of_month'] = Carbon::parse($data['next_run_date'])->day;
        } else {
            $data['next_run_date'] = null;
        }

        return $data;
    }
}
