<?php

namespace App\Models;

use App\Casts\PlainDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class RecurringExpense extends Model
{
    use HasFactory;

    public const FREQUENCIES = ['weekly', 'biweekly', 'monthly', 'yearly'];

    protected $fillable = [
        'category_id',
        'title',
        'amount',
        'frequency',
        'day_of_month',
        'next_run_date',
        'payment_method',
        'active',
        'last_generated_month',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'day_of_month' => 'integer',
            'next_run_date' => PlainDate::class,
            'active' => 'boolean',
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

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public static function advanceDate(Carbon $date, string $frequency): Carbon
    {
        return match ($frequency) {
            'weekly' => $date->copy()->addWeek(),
            'biweekly' => $date->copy()->addWeeks(2),
            'yearly' => $date->copy()->addYearNoOverflow(),
            default => $date->copy()->addMonthNoOverflow(),
        };
    }

    public function monthlyEquivalent(): float
    {
        return match ($this->frequency ?? 'monthly') {
            'weekly' => round($this->amount * 52 / 12, 2),
            'biweekly' => round($this->amount * 26 / 12, 2),
            'yearly' => round($this->amount / 12, 2),
            default => (float) $this->amount,
        };
    }
}
