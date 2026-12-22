<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveOverduePlannedItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'month.date_format' => 'Month must be in YYYY-MM format.',
        ];
    }
}
