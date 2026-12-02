<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Expense extends Model
{
    use HasFactory;

    public const PAYMENT_METHODS = ['cash', 'card', 'jazzcash', 'easypaisa', 'bank', 'other'];

    protected $fillable = ['category_id', 'recurring_expense_id', 'amount', 'date', 'note', 'payment_method'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'date' => \App\Casts\PlainDate::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(RecurringExpense::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
