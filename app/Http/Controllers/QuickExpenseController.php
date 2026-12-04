<?php

namespace App\Http\Controllers;

use App\Services\QuickExpenseParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class QuickExpenseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:255']]);
        $user = $request->user();

        $attributes = QuickExpenseParser::parse($data['text'], $user->categories()->get());

        if ($attributes === null) {
            throw ValidationException::withMessages([
                'text' => 'Start or end with an amount, e.g. "500 grocery milk".',
            ]);
        }

        $tags = $attributes['tags'] ?? [];
        unset($attributes['tags']);

        $expense = $user->expenses()->create($attributes);
        if ($tags !== []) {
            $expense->tags()->sync(QuickExpenseParser::syncTagIds($user, $tags));
        }

        $summary = collect([
            'Rs '.number_format($expense->amount, fmod($expense->amount, 1) ? 2 : 0),
            $expense->category?->name ?? 'Uncategorized',
            $expense->note,
            $expense->date->format('d M'),
        ])->filter()->implode(' · ');

        return back()->with('quick_added', $summary);
    }
}
