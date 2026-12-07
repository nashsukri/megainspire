<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner network: categories, partner applications, services, documents and status history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('applicant_type', 20);
            $table->string('name');
            $table->string('ssm_registration_no', 40)->nullable();
            $table->string('contact_person');
            $table->string('email')->index();
            $table->string('phone', 30);
            $table->text('address');
            $table->string('state', 60);
            $table->string('district', 100)->nullable();
            $table->string('postcode', 10)->nullable();
            $table->jsonb('coverage_areas')->nullable();
            $table->text('company_profile')->nullable();
            $table->string('website', 2048)->nullable();
            $table->string('status', 30)->default('pending_review')->index();
            $table->boolean('public_listing_consent')->default(false);
            $table->boolean('is_publicly_listed')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('partner_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_category_id')->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['partner_id', 'partner_category_id']);
        });

        Schema::create('partner_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('disk', 32)->default('local');
            $table->string('path', 1024);
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'type']);
        });

        Schema::create('partner_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_status_history');
        Schema::dropIfExists('partner_documents');
        Schema::dropIfExists('partner_services');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('partner_categories');
    }
};
