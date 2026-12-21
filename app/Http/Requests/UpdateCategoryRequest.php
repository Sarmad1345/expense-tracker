<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            && (int) $category->user_id === (int) $this->user()->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Category $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('categories', 'name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($category->id),
            ],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'monthly_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Category name is required.',
            'name.unique' => 'You already have a category with this name.',
            'color.regex' => 'Color must be a valid hex code like #16a34a.',
            'monthly_limit.min' => 'Monthly limit cannot be negative.',
        ];
    }

    /** @return array<string, mixed> */
    public function validatedCategoryData(): array
    {
        return array_merge(['icon' => null, 'monthly_limit' => null], $this->validated());
    }
}
