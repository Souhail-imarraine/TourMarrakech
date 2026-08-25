<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The blog and travel-guide engine (master prompt §9, §26, §41).
 *
 * Posts carry a `is_pillar` flag so the content-cluster model of §41 is explicit in
 * data: pillar pages (the Marrakech Travel Guide) and the supporting articles that
 * link up to them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('featured_image')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('post_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();

            $table->string('slug')->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            // Rendered HTML from the block editor.
            $table->json('body')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();

            $table->unsignedSmallInteger('reading_minutes')->nullable();

            // Cluster structure: a supporting article points at its pillar.
            $table->boolean('is_pillar')->default(false);
            $table->foreignId('pillar_id')->nullable()->constrained('posts')->nullOnDelete();

            // Editorial provenance (§27).
            $table->string('reviewed_by')->nullable();
            $table->date('verified_at')->nullable();
            $table->json('sources')->nullable();
            $table->timestamp('content_updated_at')->nullable();

            $table->enum('status', ['draft', 'review', 'published', 'archived'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->text('search_text')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['post_category_id', 'status']);
            $table->index('is_pillar');
        });

        DB::statement('ALTER TABLE posts ADD FULLTEXT INDEX posts_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
    }
};
