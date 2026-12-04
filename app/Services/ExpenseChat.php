<?php

namespace App\Services;

use App\Exceptions\AiLimitReached;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\PlannedItem;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Chat about one user's money. The model only reaches data through the tools
 * below, all scoped to that user, and it can never save anything itself.
 */
class ExpenseChat
{
    private const MAX_ROUNDS = 4;

    /** @var array<string, mixed>|null an item waiting for the user's confirmation */
    private ?array $proposal = null;

    public function __construct(private User $user) {}

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  string|null  $preferred  model id to try first; the others remain as backup
     * @return array{reply: string, proposal: array<string, mixed>|null, model: string}
     */
    public function reply(string $message, array $history = [], ?string $preferred = null): array
    {
        $started = now()->getTimestamp();
        $failure = null;
        $models = self::providers();

        if ($preferred !== null && isset($models[$preferred])) {
            $models = [$preferred => $models[$preferred]] + $models;
        }

        foreach ($models as $name => $provider) {
            if (Cache::has("ai:resting:{$name}")) {
                continue;
            }

            // Stay below the web server's 60 second timeout.
            if (now()->getTimestamp() - $started > 35) {
                break;
            }

            try {
                // Each provider starts the question afresh.
                $this->proposal = null;

                return $this->ask($provider, $message, $history) + ['model' => $name];
            } catch (Throwable $e) {
                report($e);
                $this->rest($name, $e);

                if (! ($e instanceof RequestException && $e->response->status() === 429)) {
                    $failure = $e;
                }
            }
        }

        // Only quota problems (or everyone resting) means "try later".
        throw $failure ?? new AiLimitReached('All free AI providers are at their limit.');
    }

    /**
     * Every usable model (its provider has a key), in backup order.
     *
     * @return array<string, array{key: string, base_url: string, model: string, label?: string}>
     */
    public static function providers(): array
    {
        $providers = array_filter(config('ai.providers', []), fn ($provider) => ! empty($provider['key']));

        foreach (config('ai.extra_models', []) as $id => $extra) {
            if (isset($providers[$extra['provider']])) {
                $providers[$id] = ['model' => $extra['model'], 'label' => $extra['label']] + $providers[$extra['provider']];
            }
        }

        return $providers;
    }

    /** @return array<int, array{id: string, label: string}> */
    public static function choices(): array
    {
        return collect(self::providers())
            ->map(fn ($provider, $id) => ['id' => $id, 'label' => $provider['label'] ?? $id])
            ->values()
            ->all();
    }

    /** Leave a failing provider alone for a while instead of waiting on it every time. */
    private function rest(string $name, Throwable $e): void
    {
        $status = $e instanceof RequestException ? $e->response->status() : null;

        $seconds = match (true) {
            $status === 429 => min(max((int) $e->response->header('retry-after'), 60), 3600),
            $status === 401, $status === 403 => 3600,
            default => 30,
        };

        Cache::put("ai:resting:{$name}", true, $seconds);
    }

    private function ask(array $provider, string $message, array $history): array
    {
        $messages = [
            ['role' => 'system', 'content' => $this->instructions()],
            ...$history,
            ['role' => 'user', 'content' => $message],
        ];

        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $answer = Http::withToken($provider['key'])
                ->timeout(20)
                ->post(rtrim($provider['base_url'], '/').'/chat/completions', [
                    'model' => $provider['model'],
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
        $goals = $this->user->savingsGoals()->orderBy('name')->pluck('name')->implode(', ');

        return 'You are the assistant inside a personal expense tracker. Today is '.Carbon::today()->format('l, Y-m-d').'. '
            .'Money is in Pakistani rupees (Rs). The user categories are: '.$categories.'. '
            .($goals !== '' ? 'Savings goals: '.$goals.'. ' : '')
            .'Reply in the language the user writes in (English, Urdu or Roman Urdu), briefly and in plain text without markdown. '
            .'Get every figure from the tools; never guess numbers. '
            .'Use propose_expense, propose_udhaar, propose_planned_item, propose_income, or propose_savings_entry to prepare actions. None save anything: tell the user to review/edit if needed and press Confirm. '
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
            'get_planned_items' => $this->plannedItems($month),
            'get_recurring_bills' => $this->recurringBills(),
            'get_savings_goals' => $this->savingsGoals(),
            'get_incomes' => $this->incomes($month),
            'propose_expense' => $this->propose($input),
            'propose_udhaar' => $this->proposeUdhaar($input),
            'propose_planned_item' => $this->proposePlannedItem($input),
            'propose_income' => $this->proposeIncome($input),
            'propose_savings_entry' => $this->proposeSavingsEntry($input),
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

    private function plannedItems(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $next = $month->copy()->startOfMonth()->addMonth()->toDateString();

        $pending = $this->user->plannedItems()
            ->with('category')
            ->where('status', PlannedItem::STATUS_PENDING)
            ->where('due_date', '>=', $start)
            ->where('due_date', '<', $next)
            ->orderBy('due_date')
            ->get();

        $overdue = $this->user->plannedItems()
            ->where('status', PlannedItem::STATUS_PENDING)
            ->where('due_date', '<', Carbon::today()->toDateString())
            ->count();

        return [
            'month' => $month->format('Y-m'),
            'pending_total' => round($pending->sum('estimated_amount'), 2),
            'overdue_count' => $overdue,
            'pending' => $pending->take(20)->map(fn (PlannedItem $item) => [
                'title' => $item->title,
                'estimated_amount' => $item->estimated_amount,
                'due_date' => $item->due_date->toDateString(),
                'category' => $item->category?->name,
            ])->values()->all(),
        ];
    }

    private function recurringBills(): array
    {
        $expenses = $this->user->recurringExpenses()
            ->with('category')
            ->where('active', true)
            ->orderBy('title')
            ->get()
            ->map(fn ($item) => [
                'title' => $item->title,
                'amount' => $item->amount,
                'frequency' => $item->frequency ?? 'monthly',
                'day_of_month' => $item->day_of_month,
                'next_run_date' => $item->next_run_date?->toDateString(),
                'category' => $item->category?->name,
            ])->values()->all();

        $incomes = $this->user->recurringIncomes()
            ->where('active', true)
            ->orderBy('source')
            ->get()
            ->map(fn ($item) => [
                'source' => $item->source,
                'amount' => $item->amount,
                'day_of_month' => $item->day_of_month,
            ])->values()->all();

        return [
            'recurring_expenses' => $expenses,
            'recurring_incomes' => $incomes,
        ];
    }

    private function savingsGoals(): array
    {
        return ['goals' => $this->user->savingsGoals()->with('entries')->orderBy('name')->get()
            ->map(fn (SavingsGoal $goal) => [
                'id' => $goal->id,
                'name' => $goal->name,
                'target_amount' => $goal->target_amount,
                'saved' => $goal->totalSaved(),
                'monthly_needed' => $goal->monthlyNeeded(),
                'target_date' => $goal->target_date?->toDateString(),
            ])->values()->all()];
    }

    private function incomes(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $next = $month->copy()->startOfMonth()->addMonth()->toDateString();

        $items = $this->user->incomes()
            ->where('date', '>=', $start)
            ->where('date', '<', $next)
            ->orderByDesc('date')
            ->get();

        return [
            'month' => $month->format('Y-m'),
            'total' => round($items->sum('amount'), 2),
            'items' => $items->take(20)->map(fn ($inc) => [
                'source' => $inc->source,
                'amount' => $inc->amount,
                'date' => $inc->date->toDateString(),
                'note' => $inc->note,
            ])->values()->all(),
        ];
    }

    private function propose(array $input): array
    {
        $amount = $input['amount'] ?? null;

        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive amount is required.'];
        }

        $date = $this->validDate($input['date'] ?? null) ?? Carbon::today()->toDateString();
        $method = in_array($input['payment_method'] ?? null, Expense::PAYMENT_METHODS, true) ? $input['payment_method'] : 'cash';
        $categoryId = is_string($input['category'] ?? null) ? $this->categoryId($input['category']) : null;
        $note = is_string($input['note'] ?? null) ? mb_substr(trim($input['note']), 0, 255) : '';

        $this->proposal = [
            'kind' => 'expense',
            'amount' => round((float) $amount, 2),
            'date' => $date,
            'category_id' => $categoryId,
            'category' => $categoryId ? $this->user->categories()->find($categoryId)->name : null,
            'note' => $note === '' ? null : $note,
            'payment_method' => $method,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'expense' => $this->proposal];
    }

    private function proposeUdhaar(array $input): array
    {
        $amount = $input['amount'] ?? null;

        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive amount is required.'];
        }

        $person = is_string($input['person'] ?? null) ? mb_substr(trim($input['person']), 0, 100) : '';

        if ($person === '') {
            return ['error' => 'The person name is required.'];
        }

        $type = in_array($input['type'] ?? null, Loan::TYPES, true) ? $input['type'] : 'given';
        $date = $this->validDate($input['date'] ?? null) ?? Carbon::today()->toDateString();
        $dueDate = $this->validDate($input['due_date'] ?? null);

        if ($dueDate !== null && $dueDate < $date) {
            $dueDate = null;
        }

        $note = is_string($input['note'] ?? null) ? mb_substr(trim($input['note']), 0, 255) : '';

        $this->proposal = [
            'kind' => 'udhaar',
            'type' => $type,
            'person' => $person,
            'amount' => round((float) $amount, 2),
            'date' => $date,
            'due_date' => $dueDate,
            'note' => $note === '' ? null : $note,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'udhaar' => $this->proposal];
    }

    private function proposePlannedItem(array $input): array
    {
        $amount = $input['estimated_amount'] ?? $input['amount'] ?? null;
        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive estimated amount is required.'];
        }

        $title = is_string($input['title'] ?? null) ? mb_substr(trim($input['title']), 0, 100) : '';
        if ($title === '') {
            return ['error' => 'A title is required.'];
        }

        $dueDate = $this->validDate($input['due_date'] ?? null) ?? Carbon::today()->toDateString();
        $categoryId = is_string($input['category'] ?? null) ? $this->categoryId($input['category']) : null;
        $note = is_string($input['note'] ?? null) ? mb_substr(trim($input['note']), 0, 255) : '';

        $this->proposal = [
            'kind' => 'planned',
            'title' => $title,
            'estimated_amount' => round((float) $amount, 2),
            'amount' => round((float) $amount, 2),
            'due_date' => $dueDate,
            'date' => $dueDate,
            'category_id' => $categoryId,
            'category' => $categoryId ? $this->user->categories()->find($categoryId)->name : null,
            'note' => $note === '' ? null : $note,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'planned' => $this->proposal];
    }

    private function proposeIncome(array $input): array
    {
        $amount = $input['amount'] ?? null;
        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive amount is required.'];
        }

        $date = $this->validDate($input['date'] ?? null) ?? Carbon::today()->toDateString();
        $source = is_string($input['source'] ?? null) ? mb_substr(trim($input['source']), 0, 100) : '';
        $note = is_string($input['note'] ?? null) ? mb_substr(trim($input['note']), 0, 255) : '';

        $this->proposal = [
            'kind' => 'income',
            'amount' => round((float) $amount, 2),
            'date' => $date,
            'source' => $source === '' ? null : $source,
            'note' => $note === '' ? null : $note,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'income' => $this->proposal];
    }

    private function proposeSavingsEntry(array $input): array
    {
        $amount = $input['amount'] ?? null;
        if (! is_numeric($amount) || $amount <= 0 || $amount > 9999999999) {
            return ['error' => 'A positive amount is required.'];
        }

        $goalName = is_string($input['goal'] ?? null) ? trim($input['goal']) : '';
        $goal = $goalName !== ''
            ? $this->user->savingsGoals()->get()->first(fn ($g) => mb_strtolower($g->name) === mb_strtolower($goalName))
            : null;

        if (! $goal) {
            return ['error' => 'Matching savings goal not found. Check get_savings_goals first.'];
        }

        $direction = in_array($input['direction'] ?? null, ['add', 'withdraw'], true) ? $input['direction'] : 'add';
        $date = $this->validDate($input['date'] ?? null) ?? Carbon::today()->toDateString();

        $this->proposal = [
            'kind' => 'savings',
            'goal_id' => $goal->id,
            'goal_name' => $goal->name,
            'direction' => $direction,
            'amount' => round((float) $amount, 2),
            'date' => $date,
            'affects_budget' => (bool) ($input['affects_budget'] ?? false),
            'note' => null,
        ];

        return ['status' => 'waiting for the user to press Confirm', 'savings' => $this->proposal];
    }

    private function validDate(mixed $value): ?string
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        return null;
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
            $tool('get_month_summary', 'Budget, income, udhaar, savings adjustment, spending, remaining balance, daily limit and spending per category for a month.', ['month' => $month]),
            $tool('search_expenses', 'Total and list of expenses in a month, optionally filtered by category or note text.', [
                'month' => $month,
                'category' => $text('Category name'),
                'text' => $text('Text to find in the note'),
            ]),
            $tool('get_udhaar', 'Open loans: money to receive and to pay.', []),
            $tool('get_planned_items', 'Pending planned items for a month and overdue count.', ['month' => $month]),
            $tool('get_recurring_bills', 'Active recurring expenses (weekly, biweekly, monthly, yearly) and recurring incomes.', []),
            $tool('get_savings_goals', 'Savings goals with target, saved total, and monthly needed.', []),
            $tool('get_incomes', 'Extra money added (income) in a month.', ['month' => $month]),
            $tool('propose_expense', 'Prepare a new expense for the user to confirm.', [
                'amount' => ['type' => 'number'],
                'category' => $text('One of the user categories'),
                'note' => $text('Short note'),
                'date' => $text('YYYY-MM-DD, defaults to today'),
                'payment_method' => ['type' => 'string', 'enum' => Expense::PAYMENT_METHODS],
            ], ['amount']),
            $tool('propose_udhaar', 'Prepare a new udhaar (loan) entry for the user to confirm.', [
                'amount' => ['type' => 'number'],
                'person' => $text('Name of the person'),
                'type' => ['type' => 'string', 'enum' => Loan::TYPES, 'description' => 'given = money lent to receive back; taken = money borrowed to pay back'],
                'date' => $text('YYYY-MM-DD, defaults to today'),
                'due_date' => $text('Optional YYYY-MM-DD due date'),
                'note' => $text('Short note'),
            ], ['amount', 'person']),
            $tool('propose_planned_item', 'Prepare a new planned upcoming expense for the user to confirm.', [
                'title' => $text('Title of the planned bill or item'),
                'estimated_amount' => ['type' => 'number'],
                'due_date' => $text('YYYY-MM-DD, defaults to today'),
                'category' => $text('One of the user categories'),
                'note' => $text('Short note'),
            ], ['title', 'estimated_amount']),
            $tool('propose_income', 'Prepare a new income (money added) entry for the user to confirm.', [
                'amount' => ['type' => 'number'],
                'source' => $text('Source such as Salary or Bonus'),
                'date' => $text('YYYY-MM-DD, defaults to today'),
                'note' => $text('Short note'),
            ], ['amount']),
            $tool('propose_savings_entry', 'Prepare a deposit or withdrawal for an existing savings goal.', [
                'goal' => $text('Exact name of the savings goal'),
                'amount' => ['type' => 'number'],
                'direction' => ['type' => 'string', 'enum' => ['add', 'withdraw']],
                'date' => $text('YYYY-MM-DD, defaults to today'),
                'affects_budget' => ['type' => 'boolean'],
            ], ['goal', 'amount']),
        ];
    }
}
