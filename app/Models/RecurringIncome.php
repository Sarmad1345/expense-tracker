<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringIncome extends Model
{
    protected $fillable = ['source', 'amount', 'day_of_month', 'note', 'active', 'last_generated_month'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'day_of_month' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
