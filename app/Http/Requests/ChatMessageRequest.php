<?php

namespace App\Http\Requests;

use App\Services\ExpenseChat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:500'],
            'model' => ['nullable', 'string', Rule::in(array_keys(ExpenseChat::providers()))],
            'history' => ['array', 'max:12'],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'message.required' => 'Please enter a message.',
            'message.max' => 'Message must be 500 characters or fewer.',
            'model.in' => 'Selected AI model is not available.',
        ];
    }
}
