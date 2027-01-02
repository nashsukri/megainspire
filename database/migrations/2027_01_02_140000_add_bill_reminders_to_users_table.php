<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('bill_reminder_days')->nullable()->default(3)->after('locale'); // empty = no reminders
            $table->date('bills_checked_on')->nullable()->after('bill_reminder_days');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bill_reminder_days', 'bills_checked_on']);
        });
    }
};
