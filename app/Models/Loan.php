<?php

namespace App\Models;

use App\Casts\PlainDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    public const TYPES = ['given', 'taken'];

    protected $fillable = ['type', 'person', 'amount', 'date', 'due_date', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'date' => PlainDate::class, 'due_date' => PlainDate::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function remaining(): float
    {
        return round($this->amount - $this->payments->sum('amount'), 2);
    }
}
