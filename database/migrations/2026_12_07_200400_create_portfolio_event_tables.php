<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Portfolio projects, events, BCL event link mappings and testimonials.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_division_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug', 160)->unique();
            $table->string('category', 120)->nullable();
            $table->string('client_display_name')->nullable();
            $table->date('event_date')->nullable();
            $table->string('location')->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->jsonb('services_provided')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('portfolio_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('event_code', 40)->nullable()->unique();
            $table->foreignId('business_division_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug', 160)->unique();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable();
            $table->string('venue')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 60)->nullable();
            $table->string('organiser')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('ticket_price_display', 120)->nullable();
            $table->boolean('is_free')->default(false);
            $table->string('bcl_event_url', 2048)->nullable();
            $table->string('registration_status', 20)->default('coming_soon');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bcl_event_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('link_type', 30);
            $table->string('url', 2048);
            $table->string('label', 120)->nullable();
            $table->string('bcl_reference', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'link_type']);
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author_name');
            $table->string('author_title')->nullable();
            $table->string('organisation')->nullable();
            $table->text('quote');
            $table->unsignedSmallInteger('rating')->nullable();
            $table->string('avatar_path')->nullable();
            $table->foreignId('portfolio_project_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('consent_obtained')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('bcl_event_mappings');
        Schema::dropIfExists('events');
        Schema::dropIfExists('portfolio_images');
        Schema::dropIfExists('portfolio_projects');
    }
};
