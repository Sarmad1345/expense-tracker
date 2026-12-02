<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    /** Default categories created for every new user. */
    public const DEFAULTS = [
        ['name' => 'Grocery', 'icon' => 'shopping-cart', 'color' => '#16a34a'],
        ['name' => 'Food', 'icon' => 'utensils', 'color' => '#ea580c'],
        ['name' => 'Petrol', 'icon' => 'fuel', 'color' => '#dc2626'],
        ['name' => 'Bills', 'icon' => 'receipt', 'color' => '#2563eb'],
        ['name' => 'Shopping', 'icon' => 'shopping-bag', 'color' => '#db2777'],
        ['name' => 'Medicine', 'icon' => 'pill', 'color' => '#0891b2'],
        ['name' => 'Transport', 'icon' => 'bus', 'color' => '#7c3aed'],
        ['name' => 'Other', 'icon' => 'circle-ellipsis', 'color' => '#64748b'],
    ];

    protected $fillable = ['name', 'icon', 'color', 'monthly_limit'];

    protected function casts(): array
    {
        return [
            'monthly_limit' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
