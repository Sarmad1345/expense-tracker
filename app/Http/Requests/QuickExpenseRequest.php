<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuickExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'text.required' => 'Please enter an expense description.',
            'text.max' => 'Quick entry must be 255 characters or fewer.',
        ];
    }
}
