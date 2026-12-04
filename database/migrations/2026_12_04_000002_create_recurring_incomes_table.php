<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 100);
            $table->decimal('amount', 12, 2);
            $table->unsignedTinyInteger('day_of_month');
            $table->string('note')->nullable();
            $table->boolean('active')->default(true);
            $table->string('last_generated_month', 7)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_incomes');
    }
};
