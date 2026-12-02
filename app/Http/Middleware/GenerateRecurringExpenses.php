<?php

namespace App\Http\Middleware;

use App\Services\RecurringExpenseGenerator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Render's free tier sleeps, so a scheduler can't be trusted to run.
 * Instead, generate due recurring expenses lazily, at most once per
 * session per day, when the user opens the app.
 */
class GenerateRecurringExpenses
{
    public function __construct(private RecurringExpenseGenerator $generator) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->isMethod('GET') && $request->hasSession()) {
            $today = now()->toDateString();
            if ($request->session()->get('recurring_checked_on') !== $today) {
                $this->generator->generateDue($user);
                $request->session()->put('recurring_checked_on', $today);
            }
        }

        return $next($request);
    }
}
