<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Commitments shared by two companies, and commitments usually paid with one's own money. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commitments', function (Blueprint $table) {
            $table->foreignId('split_company_id')->nullable()->after('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('split_type', 10)->nullable()->after('split_company_id');
            $table->boolean('paid_personally')->default(false)->after('payment_method');
        });

        Schema::table('expenses', function (Blueprint $table) {
            // How many expenses pay this month together, as it was when it was paid.
            $table->unsignedTinyInteger('commitment_parts')->nullable()->after('commitment_month');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn('commitment_parts'));
        Schema::table('commitments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('split_company_id');
            $table->dropColumn(['split_type', 'paid_personally']);
        });
    }
};
