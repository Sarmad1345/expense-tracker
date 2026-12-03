<?php

namespace App\Http\Controllers;

use App\Exceptions\AiLimitReached;
use App\Services\ExpenseChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Throwable;

class ChatController extends Controller
{
    /** @return array{limit: int, remaining: int}|null null when there is no daily cap */
    public static function quota(int $userId): ?array
    {
        $limit = (int) config('ai.daily_messages');

        if ($limit <= 0) {
            return null;
        }

        return ['limit' => $limit, 'remaining' => max(0, RateLimiter::remaining(self::limitKey($userId), $limit))];
    }

    private static function limitKey(int $userId): string
    {
        return 'chat:'.$userId;
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'model' => ['nullable', 'string', Rule::in(array_keys(ExpenseChat::providers()))],
            'history' => ['array', 'max:12'],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ]);

        if (ExpenseChat::providers() === []) {
            return response()->json(['message' => 'The chatbot is not set up yet.'], 503);
        }

        $userId = $request->user()->id;
        $key = self::limitKey($userId);
        $respond = fn (array $body, int $status = 200) => response()->json($body + ['quota' => self::quota($userId)], $status);

        if (config('ai.daily_messages') > 0 && RateLimiter::tooManyAttempts($key, config('ai.daily_messages'))) {
            return $respond(['message' => 'Daily chat limit reached. Please try again tomorrow.'], 429);
        }

        RateLimiter::hit($key, 86400);

        $history = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $data['history'] ?? []);

        try {
            return $respond((new ExpenseChat($request->user()))->reply($data['message'], $history, $data['model'] ?? null));
        } catch (AiLimitReached) {
            return $respond(['message' => 'The free AI limit is used up for now. Please try again later.'], 429);
        } catch (Throwable) {
            // Already reported per provider.
            return $respond(['message' => 'The assistant could not answer. Please try again.'], 502);
        }
    }
}
