<?php

namespace App\Models;

use App\Casts\PlainDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsEntry extends Model
{
    protected $fillable = ['amount', 'date', 'affects_budget'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'date' => PlainDate::class, 'affects_budget' => 'boolean'];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'savings_goal_id');
    }
}
