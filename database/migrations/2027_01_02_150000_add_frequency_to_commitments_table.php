<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commitments', function (Blueprint $table) {
            $table->unsignedTinyInteger('every_months')->default(1)->after('amount'); // 1, 3, 6 or 12, counted from starts_on
        });
    }

    public function down(): void
    {
        Schema::table('commitments', fn (Blueprint $table) => $table->dropColumn('every_months'));
    }
};
