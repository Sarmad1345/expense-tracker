<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('icon')->nullable();          // lucide icon name, e.g. "shopping-cart"
            $table->string('color')->default('#64748b'); // hex color
            $table->decimal('monthly_limit', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        // One row per user per month: the starting budget for that month.
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month'); // 1-12
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'year', 'month']);
        });

        // Extra money added during a month (salary, bonus, gift...).
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->string('source')->nullable(); // e.g. "Salary"
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });

        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->unsignedTinyInteger('day_of_month'); // 1-31, clamped to month length
            $table->string('payment_method')->default('cash');
            $table->boolean('active')->default(true);
            $table->string('last_generated_month', 7)->nullable(); // "YYYY-MM"
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recurring_expense_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->string('note')->nullable();
            $table->string('payment_method')->default('cash');
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });

        Schema::create('planned_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->decimal('estimated_amount', 12, 2);
            $table->date('due_date');
            $table->string('status')->default('pending'); // pending | done
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_items');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('recurring_expenses');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('categories');
    }
};
