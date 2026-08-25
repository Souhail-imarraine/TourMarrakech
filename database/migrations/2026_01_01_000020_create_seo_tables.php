<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The SEO layer (master prompt §12, §25, §39).
 *
 * One polymorphic metadata row per content item. Every field is nullable: the
 * SeoResolver falls back to sensible values derived from the model, so a page is never
 * shipped without a title, description and canonical even if an editor filled nothing in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->morphs('seoable');

            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('canonical_url')->nullable();

            $table->boolean('allow_indexing')->default(true);
            $table->boolean('allow_following')->default(true);

            $table->json('og_title')->nullable();
            $table->json('og_description')->nullable();
            $table->string('og_image')->nullable();

            $table->json('twitter_title')->nullable();
            $table->json('twitter_description')->nullable();
            $table->string('twitter_image')->nullable();

            // Overrides the schema.org type the model would emit by default.
            $table->string('schema_type')->nullable();

            // Local readability/completeness heuristic shown in the admin. Explicitly
            // not a prediction of Google ranking (§25).
            $table->unsignedTinyInteger('seo_score')->nullable();
            $table->json('seo_score_report')->nullable();

            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id'], 'seo_metadata_seoable_unique');
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->morphs('faqable');

            $table->json('question');
            $table->json('answer');
            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();
        });

        /**
         * Real, attributed reviews only. `source` and `source_url` record where a
         * review came from so nothing unverifiable reaches AggregateRating markup.
         */
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->morphs('reviewable');

            $table->string('author_name');
            $table->string('author_country')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('body')->nullable();

            $table->string('source')->nullable();
            $table->string('source_url')->nullable();
            $table->boolean('is_verified')->default(false);

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('published_at');
        });

        /**
         * Editor overrides for the automatic internal-linking engine (§13).
         * Rows here win over computed recommendations; absence means "compute it".
         */
        Schema::create('content_links', function (Blueprint $table) {
            $table->id();
            $table->morphs('source');
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');

            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_pinned')->default(true);

            $table->timestamps();

            $table->index(['target_type', 'target_id']);
            $table->unique(
                ['source_type', 'source_id', 'target_type', 'target_id'],
                'content_links_pair_unique'
            );
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path')->nullable();
            // 410 marks content deliberately removed, so it needs no destination.
            $table->unsignedSmallInteger('status_code')->default(301);

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();

            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5)->default('en');
            $table->string('source')->nullable();

            // Double opt-in (§31): a subscriber is only mailed after confirmed_at is set.
            $table->enum('status', ['pending', 'confirmed', 'unsubscribed'])->default('pending');
            $table->string('confirmation_token', 64)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('content_links');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('seo_metadata');
    }
};
