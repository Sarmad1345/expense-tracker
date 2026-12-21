<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateRemindersRequest;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RemindersController extends Controller
{
    public function __construct(private readonly ReminderService $reminders) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Reminders', $this->reminders->getSettings($request->user()));
    }

    public function update(UpdateRemindersRequest $request): RedirectResponse
    {
        $this->reminders->updatePreferences($request->validated(), $request->user());

        return back()->with('status', 'reminders-updated');
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        $this->reminders->sendTestEmail($request->user());

        return back()->with('status', 'test-email-sent');
    }

    public function pending(Request $request): JsonResponse
    {
        return response()->json($this->reminders->getPending($request->user()));
    }
}
