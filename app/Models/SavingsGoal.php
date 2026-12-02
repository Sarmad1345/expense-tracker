<?php

namespace App\Models;

use App\Casts\PlainDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SavingsGoal extends Model
{
    protected $fillable = ['name', 'target_amount', 'target_date'];

    protected function casts(): array
    {
        return ['target_amount' => 'float', 'target_date' => PlainDate::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SavingsEntry::class);
    }

    public function totalSaved(): float
    {
        return round($this->entries->sum('amount'), 2);
    }

    /** Amount to put aside each month (this month included) to reach the target in time. */
    public function monthlyNeeded(?Carbon $today = null): ?float
    {
        $left = $this->target_amount - $this->totalSaved();
        $today ??= Carbon::today();

        if ($this->target_date === null || $left <= 0 || $this->target_date->lt($today)) {
            return null;
        }

        $months = ($this->target_date->year - $today->year) * 12 + $this->target_date->month - $today->month + 1;

        return round($left / $months, 2);
    }
}
