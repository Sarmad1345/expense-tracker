<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRemindersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email_reminders_enabled' => ['required', 'boolean'],
            'push_reminders_enabled' => ['required', 'boolean'],
            'reminder_budget_alerts' => ['required', 'boolean'],
            'reminder_udhaar_due' => ['required', 'boolean'],
            'reminder_planned_due' => ['required', 'boolean'],
            'reminder_recurring_due' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email_reminders_enabled.boolean' => 'Invalid email reminder preference.',
            'push_reminders_enabled.boolean' => 'Invalid push reminder preference.',
        ];
    }
}
