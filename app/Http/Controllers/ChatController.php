<?php

namespace App\Http\Controllers;

use App\Services\ExpenseChat;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Throwable;

class ChatController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['array', 'max:6'],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ]);

        if (! config('ai.key')) {
            return response()->json(['message' => 'The chatbot is not set up yet.'], 503);
        }

        $limit = 'chat:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($limit, config('ai.daily_messages'))) {
            return response()->json(['message' => 'Daily chat limit reached. Please try again tomorrow.'], 429);
        }

        RateLimiter::hit($limit, 86400);

        $history = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $data['history'] ?? []);

        try {
            return response()->json((new ExpenseChat($request->user()))->reply($data['message'], $history));
        } catch (RequestException $e) {
            report($e);

            return $e->response->status() === 429
                ? response()->json(['message' => 'The free AI limit is used up for now. Please try again later.'], 429)
                : response()->json(['message' => 'The AI service is not answering. Please try again.'], 502);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'The assistant could not answer. Please try again.'], 502);
        }
    }
}
