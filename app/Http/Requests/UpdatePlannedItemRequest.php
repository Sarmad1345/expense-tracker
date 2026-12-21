<?php

namespace App\Http\Requests;

use App\Models\PlannedItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlannedItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plannedItem = $this->route('plannedItem');

        return $plannedItem instanceof PlannedItem
            && (int) $plannedItem->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->input('status') === PlannedItem::STATUS_PENDING) {
            return [
                'status' => ['required', Rule::in([PlannedItem::STATUS_PENDING])],
            ];
        }

        return [
            'title' => ['required', 'string', 'max:100'],
            'estimated_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'due_date' => ['required', 'date'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Title is required.',
            'estimated_amount.gt' => 'Estimated amount must be greater than zero.',
            'due_date.required' => 'Due date is required.',
            'category_id.exists' => 'Selected category is invalid.',
        ];
    }
}
