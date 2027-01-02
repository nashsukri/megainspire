<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly commitments (rent, electricity, telephone …). Paying one creates an expense linked to the
 * commitment and the month it was paid for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Empty = personal commitment, visible to its owner only.
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('category', 40);
            $table->string('merchant', 160)->nullable();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('MYR');
            $table->unsignedTinyInteger('due_day');
            $table->string('payment_method', 20)->default('bank_transfer');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('commitment_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            // First day of the month that was paid for.
            $table->date('commitment_month')->nullable()->after('commitment_id');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('commitment_id');
            $table->dropColumn('commitment_month');
        });
        Schema::dropIfExists('commitments');
    }
};
