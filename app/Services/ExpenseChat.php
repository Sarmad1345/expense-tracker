<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Chat about one user's money. The model only reaches data through the tools
 * below, all scoped to that user, and it can never save anything itself.
 */
class ExpenseChat
{
    private const MAX_ROUNDS = 4;

    /** @var array<string, mixed>|null an expense waiting for the user's confirmation */
    private ?array $proposal = null;

    public function __construct(private User $user) {}

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply: string, proposal: array<string, mixed>|null}
     */
    public function reply(string $message, array $history = []): array
    {
        $messages = [
            ['role' => 'system', 'content' => $this->instructions()],
            ...$history,
            ['role' => 'user', 'content' => $message],
        ];

        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $answer = Http::withToken(config('ai.key'))
                ->timeout(30)
                ->post(rtrim(config('ai.base_url'), '/').'/chat/completions', [
                    'model' => config('ai.model'),
                    'messages' => $messages,
                    'tools' => $this->tools(),
                    'temperature' => 0.2,
                    'max_tokens' => 1500,
                ])
                ->throw()
                ->json('choices.0.message');

            $calls = $answer['tool_calls'] ?? [];

            if ($calls === []) {
                $text = trim((string) ($answer['content'] ?? ''));

                if ($text === '') {
                    break;
                }

                // The chat shows plain text, and models add bold markers anyway.
                return ['reply' => str_replace('**', '', $text), 'proposal' => $this->proposal];
            }

            $messages[] = ['role' => 'assistant', 'content' => $answer['content'] ?? '', 'tool_calls' => $calls];

            foreach ($calls as $call) {
                $arguments = json_decode($call['function']['arguments'] ?? '', true);

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'content' => json_encode($this->run($call['function']['name'], is_array($arguments) ? $arguments : [])),
                ];
            }
        }

        throw new RuntimeException('The assistant did not produce an answer.');
    }

    private function instructions(): string
    {
        $categories = $this->user->categories()->orderBy('name')->pluck('name')->implode(', ');

        return 'You are the assistant inside a personal expense tracker. Today is '.Carbon::today()->format('l, Y-m-d').'. '
            .'Money is in Pakistani rupees (Rs). The user categories are: '.$categories.'. '
            .'Reply in the language the user writes in (English, Urdu or Roman Urdu), briefly and in plain text without markdown. '
            .'Get every figure from the tools; never guess numbers. '
            .'To record an expense call propose_expense. It does not save anything: tell the user to press Confirm. '
            .'Only help with this tracker and personal budgeting.';
    }

    /** @return array<string, mixed> */
    private function run(string $name, array $input): array
    {
        $month = MonthSummary::parseMonth(is_string($input['month'] ?? null) ? $input['month'] : null);

        return match ($name) {
            'get_month_summary' => $this->monthSummary($month),
            'search_expenses' => $this->searchExpenses($month, $input),
            'get_udhaar' => $this->udhaar(),
            'propose_expense' => $this->propose($input),
            default => ['error' => 'Unknown tool.'],
        };
    }

    private function monthSummary(Carbon $month): array
    {
        $summary = MonthSummary::for($this->user, $month);

        return $summary + ['spent_by_category' => $this->monthQuery($month)
            ->with('category')
            ->get()
            ->groupBy(fn (Expense $e) => $e->category?->name ?? 'Uncategorized')
            ->map(fn ($group) => round($group->sum('amount'), 2))
            ->all()];
    }

    private function searchExpenses(Carbon $month, array $input): array
    {
        $query = $this->monthQuery($month)->with('category');

        if (is_string($input['category'] ?? null) && $input['category'] !== '') {
            $query->where('category_id', $this->categoryId($input['category']) ?? 0);
        }

        $found = $query->orderByDesc('date')->orderByDesc('id')->get();
        $text = is_string($input['text'] ?? null) ? mb_strtolower(trim($input['text'])) : '';

        if ($text !== '') {
            $found = $found->filter(fn (Expense $e) => str_contains(mb_strtolower((string) $e->note), $text));
        }

        return [
            'month' => $month->format('Y-m'),
            'count' => $found->count(),
            'total' => round($found->sum('amount'), 2),
            // Capped to save free-plan tokens.
            'latest' => $found->take(20)->map(fn (Expense $e) => [
                'date' => $e->date->toDateString(),
                'amount' => $e->amount,
                'category' => $e->category?->name,
                'note' => $e->note,
            ])->values()->all(),
        ];
    }

    private function udhaar(): array
    {
        return ['open' => $this->user->loans()->with('payments')->get()
            ->filter(fn ($loan) => $loan->remaining() > 0)
            ->map(fn ($loan) => [
                'person' => $loan->person,
                'type' => $loan->type === 'given' ? 'to receive' : 'to pay',
                'remaining' => $loan->remaining(),
                'due_date' => $loan->due_date?->toDateString(),
            ])->values()->all()];
    }

    private function propose(array $input): array
    {
        $amount = $input['amount'] ?? null;

        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive amount is required.'];
        }

        $date = is_string($input['date'] ?? null) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $input['date'], $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $input['date']
            : Carbon::today()->toDateString();
        $method = in_array($input['payment_method'] ?? null, Expense::PAYMENT_METHODS, true) ? $input['payment_method'] : 'cash';
        $categoryId = is_string($input['category'] ?? null) ? $this->categoryId($input['category']) : null;
        $note = is_string($input['note'] ?? null) ? mb_substr(trim($input['note']), 0, 255) : '';

        $this->proposal = [
            'amount' => round((float) $amount, 2),
            'date' => $date,
            'category_id' => $categoryId,
            'category' => $categoryId ? $this->user->categories()->find($categoryId)->name : null,
            'note' => $note === '' ? null : $note,
            'payment_method' => $method,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'expense' => $this->proposal];
    }

    private function categoryId(string $name): ?int
    {
        return $this->user->categories()->get()
            ->first(fn ($c) => mb_strtolower($c->name) === mb_strtolower(trim($name)))?->id;
    }

    private function monthQuery(Carbon $month)
    {
        $start = $month->copy()->startOfMonth();

        return $this->user->expenses()
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<', $start->copy()->addMonth()->toDateString());
    }

    /** @return array<int, array<string, mixed>> */
    private function tools(): array
    {
        $month = ['type' => 'string', 'description' => 'Month as YYYY-MM. Defaults to the current month.'];
        $text = fn (string $description) => ['type' => 'string', 'description' => $description];

        $tool = fn (string $name, string $description, array $properties, array $required = []) => [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => ['type' => 'object', 'properties' => (object) $properties, 'required' => $required],
            ],
        ];

        return [
            $tool('get_month_summary', 'Budget, income, udhaar, spending, remaining balance, daily limit and spending per category for a month.', ['month' => $month]),
            $tool('search_expenses', 'Total and list of expenses in a month, optionally filtered by category or note text.', [
                'month' => $month,
                'category' => $text('Category name'),
                'text' => $text('Text to find in the note'),
            ]),
            $tool('get_udhaar', 'Open loans: money to receive and to pay.', []),
            $tool('propose_expense', 'Prepare a new expense for the user to confirm.', [
                'amount' => ['type' => 'number'],
                'category' => $text('One of the user categories'),
                'note' => $text('Short note'),
                'date' => $text('YYYY-MM-DD, defaults to today'),
                'payment_method' => ['type' => 'string', 'enum' => Expense::PAYMENT_METHODS],
            ], ['amount']),
        ];
    }
}
