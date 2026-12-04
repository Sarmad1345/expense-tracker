<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    config(['ai.extra_models' => [], 'ai.providers' => [
        'first' => ['key' => 'test-key', 'base_url' => 'https://ai.test/v1', 'model' => 'a'],
    ]]);
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
});

function toolCall(string $name, array $arguments): array
{
    return ['choices' => [['message' => [
        'role' => 'assistant',
        'content' => null,
        'tool_calls' => [['id' => 'call_1', 'type' => 'function', 'function' => ['name' => $name, 'arguments' => json_encode($arguments)]]],
    ]]]];
}

function answer(string $text): array
{
    return ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]];
}

it('answers using only the logged in user data', function () {
    Expense::factory()->for($this->user)->create(['amount' => 700, 'date' => '2026-12-02', 'note' => 'mine']);
    Expense::factory()->create(['amount' => 999, 'date' => '2026-12-02', 'note' => 'theirs']);
    Http::fake(['ai.test/*' => Http::sequence()->push(toolCall('search_expenses', []))->push(answer('You spent Rs 700.'))]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'How much?'])
        ->assertOk()
        ->assertJson(['reply' => 'You spent Rs 700.', 'proposal' => null]);

    $result = json_decode(collect(Http::recorded()[1][0]['messages'])->firstWhere('role', 'tool')['content'], true);
    expect($result['total'])->toEqual(700)->and($result['count'])->toBe(1);
});

it('proposes an expense without saving it', function () {
    Http::fake(['ai.test/*' => Http::sequence()
        ->push(toolCall('propose_expense', ['amount' => 500, 'category' => 'petrol', 'date' => 'soon']))
        ->push(answer('Press Confirm.'))]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'add 500 petrol'])
        ->assertOk()
        ->assertJsonPath('proposal.amount', 500)
        ->assertJsonPath('proposal.category', 'Petrol')
        ->assertJsonPath('proposal.date', '2026-12-10');

    expect($this->user->expenses()->count())->toBe(0);
});

it('proposes an udhaar entry without saving it', function () {
    Http::fake(['ai.test/*' => Http::sequence()
        ->push(toolCall('propose_udhaar', ['amount' => 750, 'person' => 'Shahid', 'type' => 'given']))
        ->push(answer('Press Confirm to save udhaar.'))]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'add 750 udhaar for Shahid'])
        ->assertOk()
        ->assertJsonPath('proposal.kind', 'udhaar')
        ->assertJsonPath('proposal.amount', 750)
        ->assertJsonPath('proposal.person', 'Shahid')
        ->assertJsonPath('proposal.type', 'given')
        ->assertJsonPath('proposal.date', '2026-12-10');

    expect($this->user->loans()->count())->toBe(0);
});

it('explains when the free limit is used up', function () {
    Http::fake(['ai.test/*' => Http::response([], 429)]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'hi'])
        ->assertStatus(429);
});

it('stops at the daily limit', function () {
    config(['ai.daily_messages' => 1]);
    Http::fake(['ai.test/*' => Http::response(answer('Hello'))]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('chat_quota.remaining', 1)->where('chat_quota.limit', 1));
    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertOk()->assertJsonPath('quota.remaining', 0);
    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertStatus(429)->assertJsonPath('quota.remaining', 0);
    Http::assertSentCount(1);
});

function withBackup(): void
{
    config(['ai.providers' => [
        'first' => ['key' => 'k1', 'base_url' => 'https://one.test/v1', 'model' => 'a'],
        'nokey' => ['key' => null, 'base_url' => 'https://skip.test/v1', 'model' => 'b'],
        'second' => ['key' => 'k2', 'base_url' => 'https://two.test/v1', 'model' => 'c'],
    ]]);
}

it('moves to the backup and rests the provider that hit its limit', function () {
    withBackup();
    Http::fake(['one.test/*' => Http::response([], 429), 'two.test/*' => Http::response(answer('From backup'))]);

    foreach ([1, 2] as $ignored) {
        $this->actingAs($this->user)
            ->postJson(route('chat.store'), ['message' => 'hi'])
            ->assertOk()
            ->assertJson(['reply' => 'From backup']);
    }

    Http::assertSentCount(3); // first provider tried only once
});

it('moves to the backup on a server error', function () {
    withBackup();
    Http::fake(['one.test/*' => Http::response([], 500), 'two.test/*' => Http::response(answer('From backup'))]);

    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertOk();
});

it('tries the chosen model first and falls back when it fails', function () {
    withBackup();
    config(['ai.extra_models' => [
        'extra' => ['provider' => 'second', 'model' => 'z', 'label' => 'Z'],
        'orphan' => ['provider' => 'nokey', 'model' => 'y', 'label' => 'Y'],
    ]]);
    Http::fake(['two.test/*' => Http::sequence()->push(answer('Picked'))->push([], 500), 'one.test/*' => Http::response(answer('Backup'))]);
    $send = fn (string $model) => $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi', 'model' => $model]);

    $send('extra')->assertOk()->assertJson(['reply' => 'Picked', 'model' => 'extra']);
    expect(Http::recorded()[0][0]['model'])->toBe('z');
    $send('extra')->assertOk()->assertJson(['reply' => 'Backup', 'model' => 'first']);
    $send('orphan')->assertStatus(422);
});

it('reports a failure when every provider is broken', function () {
    withBackup();
    Http::fake(['*' => Http::response([], 500)]);

    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertStatus(502);
});

it('has no daily cap by default', function () {
    expect((require config_path('ai.php'))['daily_messages'])->toBe(0);
    config(['ai.daily_messages' => 0]);
    Http::fake(['ai.test/*' => Http::response(answer('Hello'))]);

    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])
        ->assertOk()
        ->assertJsonPath('quota', null);
});

it('is off without a key and rejects system messages', function () {
    config(['ai.providers' => []]);
    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertStatus(503);
    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'hi', 'history' => [['role' => 'system', 'content' => 'x']]])
        ->assertStatus(422);
});

it('requires login', function () {
    $this->postJson(route('chat.store'), ['message' => 'hi'])->assertUnauthorized();
});

it('queries planned items, recurring bills, savings goals and incomes, and proposes planned/income/savings', function () {
    $this->user->plannedItems()->create([
        'title' => 'Water bill',
        'estimated_amount' => 1200,
        'due_date' => '2026-12-15',
        'status' => \App\Models\PlannedItem::STATUS_PENDING,
    ]);
    $this->user->recurringExpenses()->create([
        'title' => 'Fiber',
        'amount' => 3000,
        'frequency' => 'monthly',
        'day_of_month' => 1,
        'payment_method' => 'bank',
        'active' => true,
    ]);
    $goal = $this->user->savingsGoals()->create(['name' => 'Laptop', 'target_amount' => 100000]);
    $this->user->incomes()->create(['amount' => 5000, 'date' => '2026-12-05', 'source' => 'Freelance']);

    Http::fake(['ai.test/*' => Http::sequence()
        ->push(['choices' => [['message' => [
            'role' => 'assistant',
            'content' => null,
            'tool_calls' => [
                ['id' => 'c1', 'type' => 'function', 'function' => ['name' => 'get_planned_items', 'arguments' => '{}']],
                ['id' => 'c2', 'type' => 'function', 'function' => ['name' => 'get_recurring_bills', 'arguments' => '{}']],
                ['id' => 'c3', 'type' => 'function', 'function' => ['name' => 'get_savings_goals', 'arguments' => '{}']],
                ['id' => 'c4', 'type' => 'function', 'function' => ['name' => 'get_incomes', 'arguments' => '{}']],
            ],
        ]]]])
        ->push(answer('All checked.'))]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'Overview?'])
        ->assertOk()
        ->assertJson(['reply' => 'All checked.']);

    $recorded = Http::recorded();
    $toolMessages = collect($recorded[1][0]['messages'])->where('role', 'tool')->values();
    $plannedTool = json_decode($toolMessages[0]['content'], true);
    $recurringTool = json_decode($toolMessages[1]['content'], true);
    $savingsTool = json_decode($toolMessages[2]['content'], true);
    $incomeTool = json_decode($toolMessages[3]['content'], true);

    expect($plannedTool['pending_total'])->toEqual(1200)
        ->and($recurringTool['recurring_expenses'][0]['title'])->toBe('Fiber')
        ->and($savingsTool['goals'][0]['name'])->toBe('Laptop')
        ->and($incomeTool['total'])->toEqual(5000);
});

it('proposes a savings entry without saving it', function () {
    $goal = $this->user->savingsGoals()->create(['name' => 'Laptop', 'target_amount' => 100000]);

    Http::fake(['ai.test/*' => Http::sequence()
        ->push(toolCall('propose_savings_entry', ['goal' => 'laptop', 'amount' => 2500, 'direction' => 'add', 'affects_budget' => true]))
        ->push(answer('Press Confirm to save to Laptop.'))]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'save 2500 for laptop'])
        ->assertOk()
        ->assertJsonPath('proposal.kind', 'savings')
        ->assertJsonPath('proposal.goal_id', $goal->id)
        ->assertJsonPath('proposal.amount', 2500)
        ->assertJsonPath('proposal.affects_budget', true);

    expect($goal->entries()->count())->toBe(0);
});
