<?php

use App\Models\Category;
use App\Models\Expense;
use App\Models\PlannedItem;
use App\Models\RecurringExpense;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('creates the default categories for a new user', function () {
    expect($this->user->categories()->pluck('name')->sort()->values()->all())
        ->toBe(collect(Category::DEFAULTS)->pluck('name')->sort()->values()->all());
});

it('lists categories with spending for the month', function () {
    $grocery = $this->user->categories()->where('name', 'Grocery')->first();
    Expense::factory()->for($this->user)->create(['amount' => 100, 'date' => '2026-11-01', 'category_id' => $grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 50, 'date' => '2026-11-30', 'category_id' => $grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 999, 'date' => '2026-12-01', 'category_id' => $grocery->id]);
    Expense::factory()->for($this->user)->create(['amount' => 70, 'date' => '2026-11-15', 'category_id' => null]);

    $this->actingAs($this->user)
        ->get(route('categories.index', ['month' => '2026-11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/Index')
            ->where('month', '2026-11')
            ->has('categories', 8)
            ->where('categories.0.name', 'Bills') // alphabetical
            ->where('categories.2.name', 'Grocery')
            ->where('categories.2.spent', 150)
            ->where('categories.2.expenses_count', 3)
            ->where('categories.0.spent', 0)
            ->where('uncategorized_spent', 70));
});

it('creates a category', function () {
    $this->actingAs($this->user)
        ->post(route('categories.store'), ['name' => 'Gym', 'color' => '#AbCdEf', 'icon' => 'dumbbell', 'monthly_limit' => 3000])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->user->categories()->where('name', 'Gym')->sole())
        ->color->toBe('#AbCdEf')
        ->icon->toBe('dumbbell')
        ->monthly_limit->toEqual(3000);
});

it('validates categories', function (array $payload, string $field) {
    $this->actingAs($this->user)
        ->post(route('categories.store'), array_merge(['name' => 'New', 'color' => '#123456'], $payload))
        ->assertSessionHasErrors($field);

    expect($this->user->categories()->count())->toBe(8);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'long name' => [['name' => str_repeat('n', 51)], 'name'],
    'missing color' => [['color' => null], 'color'],
    'short hex' => [['color' => '#fff'], 'color'],
    'named color' => [['color' => 'red'], 'color'],
    'negative limit' => [['monthly_limit' => -1], 'monthly_limit'],
]);

it('requires a unique name per user', function () {
    $this->actingAs($this->user)
        ->post(route('categories.store'), ['name' => 'Grocery', 'color' => '#123456'])
        ->assertSessionHasErrors('name');

    expect($this->user->categories()->where('name', 'Grocery')->count())->toBe(1);
});

it('lets two users have a category with the same name', function () {
    $other = User::factory()->create();
    $other->categories()->create(['name' => 'Gym', 'color' => '#000000']);

    $this->actingAs($this->user)
        ->post(route('categories.store'), ['name' => 'Gym', 'color' => '#123456'])
        ->assertSessionHasNoErrors();

    expect(Category::where('name', 'Gym')->count())->toBe(2);
});

it('updates a category and allows keeping its own name', function () {
    $category = $this->user->categories()->where('name', 'Food')->first();

    $this->actingAs($this->user)
        ->put(route('categories.update', $category), ['name' => 'Food', 'color' => '#111111', 'monthly_limit' => 500])
        ->assertSessionHasNoErrors();

    expect($category->fresh())
        ->color->toBe('#111111')
        ->monthly_limit->toEqual(500)
        ->icon->toBeNull(); // omitted optional field is cleared
});

it('rejects renaming to another existing category name', function () {
    $category = $this->user->categories()->where('name', 'Food')->first();

    $this->actingAs($this->user)
        ->put(route('categories.update', $category), ['name' => 'Grocery', 'color' => '#111111'])
        ->assertSessionHasErrors('name');

    expect($category->fresh()->name)->toBe('Food');
});

it('keeps expenses, plans and recurring items when a category is deleted', function () {
    $category = $this->user->categories()->where('name', 'Petrol')->first();
    $expense = Expense::factory()->for($this->user)->create(['category_id' => $category->id]);
    $plan = PlannedItem::factory()->for($this->user)->create(['category_id' => $category->id]);
    $recurring = RecurringExpense::factory()->for($this->user)->create(['category_id' => $category->id]);

    $this->actingAs($this->user)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect();

    expect(Category::find($category->id))->toBeNull()
        ->and($expense->fresh())->not->toBeNull()
        ->and($expense->fresh()->category_id)->toBeNull()
        ->and($plan->fresh()->category_id)->toBeNull()
        ->and($recurring->fresh()->category_id)->toBeNull();
});

it('forbids updating or deleting another user\'s category', function () {
    $category = User::factory()->create()->categories()->first();
    $name = $category->name;

    $this->actingAs($this->user)
        ->put(route('categories.update', $category), ['name' => 'Hacked', 'color' => '#000000'])
        ->assertForbidden();
    $this->actingAs($this->user)
        ->delete(route('categories.destroy', $category))
        ->assertForbidden();

    expect($category->fresh()->name)->toBe($name);
});
