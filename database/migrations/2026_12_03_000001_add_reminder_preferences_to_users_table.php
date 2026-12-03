<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_reminders_enabled')->default(true)->after('remember_token');
            $table->boolean('push_reminders_enabled')->default(true)->after('email_reminders_enabled');
            $table->boolean('reminder_budget_alerts')->default(true)->after('push_reminders_enabled');
            $table->boolean('reminder_udhaar_due')->default(true)->after('reminder_budget_alerts');
            $table->boolean('reminder_planned_due')->default(true)->after('reminder_udhaar_due');
            $table->boolean('reminder_recurring_due')->default(true)->after('reminder_planned_due');
            $table->date('last_reminded_on')->nullable()->after('reminder_recurring_due');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_reminders_enabled',
                'push_reminders_enabled',
                'reminder_budget_alerts',
                'reminder_udhaar_due',
                'reminder_planned_due',
                'reminder_recurring_due',
                'last_reminded_on',
            ]);
        });
    }
};
