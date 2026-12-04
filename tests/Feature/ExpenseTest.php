<?php

use App\Models\Expense;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->grocery = $this->user->categories()->where('name', 'Grocery')->first();
    $this->food = $this->user->categories()->where('name', 'Food')->first();
});

function validExpense(array $overrides = []): array
{
    return array_merge([
        'amount' => 1250.75,
        'date' => '2026-12-02',
        'category_id' => null,
        'note' => 'Milk and bread',
        'payment_method' => 'cash',
    ], $overrides);
}

it('lists only the selected month with a total', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-01']);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-30']);
    Expense::factory()->for($this->user)->create(['amount' => 999, 'date' => '2026-12-01']);
    Expense::factory()->create(['amount' => 555, 'date' => '2026-11-10']); // other user

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('expenses/Index')
            ->where('month', '2026-11')
            ->has('expenses', 2)
            ->where('expenses.0.date', '2026-11-30') // newest first
            ->where('expenses.1.date', '2026-11-01')
            ->where('total', 300)
            ->where('summary.spent', 300)
            ->has('categories', 8)
            ->where('filters.category_id', null)
            ->where('filters.search', null));
});

it('filters by category', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-03', 'category_id' => $this->grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 40, 'date' => '2026-11-04', 'category_id' => $this->grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-05', 'category_id' => $this->food->id]);
    Expense::factory()->for($this->user)->create(['amount' => 300, 'date' => '2026-11-06', 'category_id' => null]);

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'category_id' => $this->grocery->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('expenses', 2)
            ->where('expenses.0.category_id', $this->grocery->id)
            ->where('expenses.0.category.name', 'Grocery')
            ->where('total', 140)
            ->where('filters.category_id', (string) $this->grocery->id));

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'category_id' => 'none']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('expenses', 1)
            ->where('expenses.0.category_id', null)
            ->where('total', 300)
            ->where('filters.category_id', 'none'));
});

it('searches by note', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-03', 'note' => 'Petrol at Shell']);
    Expense::factory()->for($this->user)->create(['amount' => 50, 'date' => '2026-11-04', 'note' => 'shell car wash']);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-05', 'note' => 'Groceries']);
    Expense::factory()->for($this->user)->create(['amount' => 300, 'date' => '2026-11-06', 'note' => null]);

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'search' => '  Shell ']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('expenses', 2)
            ->where('total', 150)
            ->where('filters.search', 'Shell'));
});

it('combines category and search filters', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-03', 'note' => 'weekly shop', 'category_id' => $this->grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-03', 'note' => 'weekly lunch', 'category_id' => $this->food->id]);

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'category_id' => $this->food->id, 'search' => 'weekly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('expenses', 1)
            ->where('expenses.0.note', 'weekly lunch')
            ->where('total', 200));
});

it('stores an expense', function () {
    $this->actingAs($this->user)
        ->post(route('expenses.store'), validExpense(['category_id' => $this->grocery->id, 'payment_method' => 'easypaisa']))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $expense = $this->user->expenses()->sole();
    expect($expense->amount)->toEqual(1250.75)
        ->and($expense->date->toDateString())->toBe('2026-12-02')
        ->and($expense->getRawOriginal('date'))->toBe('2026-12-02')
        ->and($expense->category_id)->toBe($this->grocery->id)
        ->and($expense->note)->toBe('Milk and bread')
        ->and($expense->payment_method)->toBe('easypaisa');
});

it('validates the expense fields', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->post(route('expenses.store'), validExpense($payload))
        ->assertSessionHasErrors($field);

    expect($this->user->expenses()->count())->toBe(0);
})->with([
    'zero amount' => [['amount' => 0], 'amount'],
    'negative amount' => [['amount' => -5], 'amount'],
    'missing amount' => [['amount' => null], 'amount'],
    'non-numeric amount' => [['amount' => 'abc'], 'amount'],
    'missing date' => [['date' => null], 'date'],
    'invalid date' => [['date' => 'not-a-date'], 'date'],
    'unknown payment method' => [['payment_method' => 'bitcoin'], 'payment_method'],
    'missing payment method' => [['payment_method' => null], 'payment_method'],
    'unknown category' => [['category_id' => 999999], 'category_id'],
    'note too long' => [['note' => str_repeat('a', 256)], 'note'],
]);

it('accepts every allowed payment method', function () {
    foreach (Expense::PAYMENT_METHODS as $method) {
        $this->actingAs($this->user)
            ->post(route('expenses.store'), validExpense(['payment_method' => $method]))
            ->assertSessionHasNoErrors();
    }

    expect($this->user->expenses()->count())->toBe(count(Expense::PAYMENT_METHODS));
});

it('rejects a category that belongs to another user', function () {
    $otherCategory = User::factory()->create()->categories()->first();

    $this->actingAs($this->user)
        ->post(route('expenses.store'), validExpense(['category_id' => $otherCategory->id]))
        ->assertSessionHasErrors('category_id');

    $expense = Expense::factory()->for($this->user)->create(['category_id' => $this->grocery->id]);
    $this->actingAs($this->user)
        ->put(route('expenses.update', $expense), validExpense(['category_id' => $otherCategory->id]))
        ->assertSessionHasErrors('category_id');

    expect($expense->fresh()->category_id)->toBe($this->grocery->id);
});

it('updates an expense', function () {
    $expense = Expense::factory()->for($this->user)->create([
        'amount' => 10, 'date' => '2026-11-01', 'category_id' => $this->grocery->id, 'note' => 'old', 'payment_method' => 'cash',
    ]);

    $this->actingAs($this->user)
        ->put(route('expenses.update', $expense), validExpense([
            'amount' => 99, 'date' => '2026-11-30', 'category_id' => $this->food->id, 'note' => 'new', 'payment_method' => 'card',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $expense->refresh();
    expect($expense->amount)->toEqual(99)
        ->and($expense->date->toDateString())->toBe('2026-11-30')
        ->and($expense->category_id)->toBe($this->food->id)
        ->and($expense->note)->toBe('new')
        ->and($expense->payment_method)->toBe('card');
});

it('clears optional fields that are omitted on update', function () {
    $expense = Expense::factory()->for($this->user)->create(['category_id' => $this->grocery->id, 'note' => 'old']);

    $this->actingAs($this->user)
        ->put(route('expenses.update', $expense), [
            'amount' => 5, 'date' => '2026-12-01', 'payment_method' => 'cash',
        ])
        ->assertSessionHasNoErrors();

    expect($expense->fresh())
        ->category_id->toBeNull()
        ->note->toBeNull();
});

it('deletes an expense', function () {
    $expense = Expense::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->delete(route('expenses.destroy', $expense))
        ->assertRedirect();

    expect(Expense::find($expense->id))->toBeNull();
});

it('stores an expense with tags and reuses existing tags', function () {
    $this->actingAs($this->user)
        ->post(route('expenses.store'), validExpense(['tags' => ['Urgent', 'groceries']]))
        ->assertSessionHasNoErrors();

    $expense = $this->user->expenses()->sole();
    expect($expense->tags->pluck('name')->sort()->values()->all())->toBe(['Urgent', 'groceries']);
    expect($this->user->tags()->count())->toBe(2);

    $this->actingAs($this->user)
        ->post(route('expenses.store'), validExpense(['tags' => ['Urgent']]))
        ->assertSessionHasNoErrors();

    expect($this->user->tags()->count())->toBe(2);
});

it('replaces tags on update', function () {
    $expense = Expense::factory()->for($this->user)->create();
    $expense->tags()->sync([
        \App\Models\Tag::firstOrCreate(['user_id' => $this->user->id, 'name' => 'old-tag'])->id,
    ]);

    $this->actingAs($this->user)
        ->put(route('expenses.update', $expense), validExpense(['tags' => ['new-tag']]))
        ->assertSessionHasNoErrors();

    expect($expense->fresh()->tags->pluck('name')->all())->toBe(['new-tag']);
});

it('filters by tag, date range and amount range', function () {
    $tag = \App\Models\Tag::firstOrCreate(['user_id' => $this->user->id, 'name' => 'fuel']);

    $a = Expense::factory()->for($this->user)->create(['amount' => 50, 'date' => '2026-11-05']);
    $a->tags()->sync([$tag->id]);
    Expense::factory()->for($this->user)->create(['amount' => 500, 'date' => '2026-11-10']);
    Expense::factory()->for($this->user)->create(['amount' => 80, 'date' => '2026-11-20']);

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'tag_id' => $tag->id]))
        ->assertInertia(fn (Assert $page) => $page->has('expenses', 1)->where('expenses.0.amount', 50));

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'from' => '2026-11-06', 'to' => '2026-11-15']))
        ->assertInertia(fn (Assert $page) => $page->has('expenses', 1)->where('expenses.0.amount', 500));

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'min_amount' => 60, 'max_amount' => 100]))
        ->assertInertia(fn (Assert $page) => $page->has('expenses', 1)->where('expenses.0.amount', 80));
});

it('exports expenses as csv respecting filters', function () {
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-03', 'note' => 'Keep', 'category_id' => $this->grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 200, 'date' => '2026-11-04', 'note' => 'Skip', 'category_id' => $this->food->id]);

    $response = $this->actingAs($this->user)
        ->get(route('expenses.export', ['month' => '2026-11', 'category_id' => $this->grocery->id]))
        ->assertOk();

    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $content = $response->streamedContent();
    expect($content)->toContain('Keep')->not->toContain('Skip');
});

it('forbids updating or deleting another user\'s expense', function () {
    $expense = Expense::factory()->create(['amount' => 10, 'note' => 'theirs']);

    $this->actingAs($this->user)
        ->put(route('expenses.update', $expense), validExpense())
        ->assertForbidden();

    $this->actingAs($this->user)
        ->delete(route('expenses.destroy', $expense))
        ->assertForbidden();

    expect($expense->fresh())
        ->not->toBeNull()
        ->amount->toEqual(10)
        ->note->toBe('theirs');
});

it('duplicates an expense with its tags for today', function () {
    \Illuminate\Support\Carbon::setTestNow('2026-12-10 09:00:00');
    $expense = Expense::factory()->for($this->user)->create([
        'amount' => 450,
        'date' => '2026-11-05',
        'category_id' => $this->grocery->id,
        'note' => 'Eggs',
        'payment_method' => 'card',
    ]);
    $tag = \App\Models\Tag::firstOrCreate(['user_id' => $this->user->id, 'name' => 'breakfast']);
    $expense->tags()->sync([$tag->id]);

    $this->actingAs($this->user)
        ->post(route('expenses.duplicate', $expense))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->user->expenses()->count())->toBe(2);
    $copy = $this->user->expenses()->whereDate('date', '2026-12-10')->sole();
    expect($copy->amount)->toEqual(450)
        ->and($copy->category_id)->toBe($this->grocery->id)
        ->and($copy->note)->toBe('Eggs')
        ->and($copy->payment_method)->toBe('card')
        ->and($copy->tags->pluck('name')->all())->toBe(['breakfast']);

    $otherExpense = Expense::factory()->create(['amount' => 99]);
    $this->actingAs($this->user)
        ->post(route('expenses.duplicate', $otherExpense))
        ->assertForbidden();
});

it('searches across notes, category names and tags, and sorts expenses', function () {
    $tag = \App\Models\Tag::firstOrCreate(['user_id' => $this->user->id, 'name' => 'office']);
    $a = Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-01', 'category_id' => $this->grocery->id, 'note' => 'Apples']);
    $b = Expense::factory()->for($this->user)->create(['amount' => 900, 'date' => '2026-11-02', 'category_id' => $this->food->id, 'note' => 'Lunch']);
    $b->tags()->sync([$tag->id]);

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'search' => 'groc']))
        ->assertInertia(fn (Assert $page) => $page->has('expenses', 1)->where('expenses.0.id', $a->id));

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'search' => 'office']))
        ->assertInertia(fn (Assert $page) => $page->has('expenses', 1)->where('expenses.0.id', $b->id));

    $this->actingAs($this->user)
        ->get(route('expenses.index', ['month' => '2026-11', 'sort' => 'amount_asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'amount_asc')
            ->where('expenses.0.id', $a->id)
            ->where('expenses.1.id', $b->id));
});

it('bulk updates and bulk deletes only the current user\'s expenses', function () {
    $e1 = Expense::factory()->for($this->user)->create(['amount' => 50, 'category_id' => null]);
    $e2 = Expense::factory()->for($this->user)->create(['amount' => 70, 'category_id' => null]);
    $theirs = Expense::factory()->create(['amount' => 90, 'category_id' => null]);

    $this->actingAs($this->user)
        ->post(route('expenses.bulk-update'), [
            'ids' => [$e1->id, $e2->id, $theirs->id],
            'set_category' => true,
            'category_id' => $this->grocery->id,
            'add_tags' => ['weekly'],
        ])
        ->assertSessionHasNoErrors();

    expect($e1->fresh()->category_id)->toBe($this->grocery->id)
        ->and($e2->fresh()->category_id)->toBe($this->grocery->id)
        ->and($e1->fresh()->tags->pluck('name')->all())->toBe(['weekly'])
        ->and($theirs->fresh()->category_id)->toBeNull();

    $this->actingAs($this->user)
        ->post(route('expenses.bulk-destroy'), [
            'ids' => [$e1->id, $theirs->id],
        ])
        ->assertSessionHasNoErrors();

    expect(Expense::find($e1->id))->toBeNull()
        ->and(Expense::find($e2->id))->not->toBeNull()
        ->and(Expense::find($theirs->id))->not->toBeNull();
});
