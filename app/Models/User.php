<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_reminders_enabled',
        'push_reminders_enabled',
        'reminder_budget_alerts',
        'reminder_udhaar_due',
        'reminder_planned_due',
        'reminder_recurring_due',
        'last_reminded_on',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_reminders_enabled' => 'boolean',
            'push_reminders_enabled' => 'boolean',
            'reminder_budget_alerts' => 'boolean',
            'reminder_udhaar_due' => 'boolean',
            'reminder_planned_due' => 'boolean',
            'reminder_recurring_due' => 'boolean',
            'last_reminded_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Every new user starts with a set of default categories.
        static::created(function (User $user) {
            $user->categories()->createMany(Category::DEFAULTS);
        });
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function plannedItems(): HasMany
    {
        return $this->hasMany(PlannedItem::class);
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class);
    }

    public function recurringIncomes(): HasMany
    {
        return $this->hasMany(RecurringIncome::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }
}
