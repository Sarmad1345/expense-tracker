<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_entries', function (Blueprint $table) {
            $table->boolean('affects_budget')->default(false)->after('date');
        });
    }

    public function down(): void
    {
        Schema::table('savings_entries', function (Blueprint $table) {
            $table->dropColumn('affects_budget');
        });
    }
};
