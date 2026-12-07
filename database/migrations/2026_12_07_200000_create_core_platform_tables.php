<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core platform tables: settings, audit logs, reference sequences,
 * consent records, generic private documents and CMS translations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 64)->index();
            $table->string('key', 128);
            $table->jsonb('value')->nullable();
            $table->string('type', 32)->default('string');
            $table->timestamps();

            $table->unique(['group', 'key']);
        });

        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['prefix', 'year']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 64)->index();
            $table->nullableMorphs('auditable');
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->morphs('consentable');
            $table->string('consent_type', 40);
            $table->boolean('granted');
            $table->string('policy_version', 20);
            $table->text('consent_text')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            $table->index('consent_type');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('collection', 64)->default('attachments');
            $table->string('disk', 32)->default('local');
            $table->string('path', 1024);
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_translations', function (Blueprint $table) {
            $table->id();
            $table->morphs('translatable');
            $table->string('locale', 5);
            $table->string('field', 64);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['translatable_type', 'translatable_id', 'locale', 'field'], 'cms_translations_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_translations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('reference_sequences');
        Schema::dropIfExists('settings');
    }
};
