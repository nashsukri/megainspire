<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** People's own ways to pay, such as "Debit Card - CIMB". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('method', 20);
            $table->string('name', 40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'method', 'name']);
        });

        foreach (['expenses', 'commitments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                // payment_method keeps the kind (debit card, e-wallet …).
                $table->foreignId('payment_source_id')->nullable()->after('payment_method')->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['expenses', 'commitments'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('payment_source_id'));
        }
        Schema::dropIfExists('payment_sources');
    }
};
