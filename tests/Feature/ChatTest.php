<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    config(['ai.key' => 'test-key', 'ai.base_url' => 'https://ai.test/v1']);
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

it('explains when the free limit is used up', function () {
    Http::fake(['ai.test/*' => Http::response([], 429)]);

    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'hi'])
        ->assertStatus(429);
});

it('stops at the daily limit', function () {
    config(['ai.daily_messages' => 1]);
    Http::fake(['ai.test/*' => Http::response(answer('Hello'))]);

    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertOk();
    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertStatus(429);
    Http::assertSentCount(1);
});

it('is off without a key and rejects system messages', function () {
    config(['ai.key' => null]);
    $this->actingAs($this->user)->postJson(route('chat.store'), ['message' => 'hi'])->assertStatus(503);
    $this->actingAs($this->user)
        ->postJson(route('chat.store'), ['message' => 'hi', 'history' => [['role' => 'system', 'content' => 'x']]])
        ->assertStatus(422);
});

it('requires login', function () {
    $this->postJson(route('chat.store'), ['message' => 'hi'])->assertUnauthorized();
});
