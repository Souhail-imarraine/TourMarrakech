<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;

/**
 * Column groups shared by every tourism content type (activities, places, tours,
 * restaurants, accommodations, events, posts).
 *
 * These are plain static helpers rather than Blueprint macros so migrations have no
 * dependency on service-provider boot order.
 *
 * Translatable columns are JSON keyed by locale ({"en": "..."}), read through
 * spatie/laravel-translatable. Adding a locale never requires a migration.
 */
final class ContentSchema
{
    /** Slug, translatable title and body copy. */
    public static function identity(Blueprint $table): void
    {
        $table->string('slug')->unique();
        $table->json('title');
        $table->json('short_description')->nullable();
        $table->json('description')->nullable();

        // Direct path used by seeded content; admin uploads go through the media
        // library instead. Models expose a single featuredImageUrl() accessor so
        // templates never have to know which of the two supplied the image.
        $table->string('featured_image')->nullable();
    }

    /** Where the thing is, for maps, proximity and neighbourhood pages. */
    public static function geo(Blueprint $table): void
    {
        $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->string('address')->nullable();
        $table->json('opening_hours')->nullable();
        $table->string('phone')->nullable();
        $table->string('website')->nullable();

        // Belongs here rather than in publishing(): it is a geographic index, and content
        // types without coordinates (itineraries) must not be asked to create it.
        $table->index(['latitude', 'longitude']);
    }

    /**
     * Indicative pricing. price_checked_at records when a human last verified the
     * figure, so stale prices are visible rather than silently wrong (master prompt §27).
     */
    public static function pricing(Blueprint $table): void
    {
        $table->decimal('price_from', 10, 2)->nullable();
        $table->decimal('price_to', 10, 2)->nullable();
        $table->char('currency', 3)->default('EUR');
        $table->date('price_checked_at')->nullable();
    }

    /**
     * Ratings are only ever written from real, attributed reviews. Seeders leave these
     * null and the UI hides the rating block when absent — the platform never invents
     * social proof (master prompt §12).
     */
    public static function rating(Blueprint $table): void
    {
        $table->decimal('rating', 2, 1)->nullable();
        $table->unsignedInteger('review_count')->nullable();
    }

    /** Editorial provenance (master prompt §27). */
    public static function trust(Blueprint $table): void
    {
        $table->string('source')->nullable();
        $table->string('source_url')->nullable();
        $table->string('reviewed_by')->nullable();
        $table->date('verified_at')->nullable();
    }

    /**
     * Publication state plus the denormalised search column.
     *
     * search_text is maintained by the model observer rather than being a generated
     * column: MariaDB 10.4 crashes when a FULLTEXT index is placed on a generated
     * column, and a plain column keeps the schema portable to MySQL 8 as well.
     */
    public static function publishing(Blueprint $table): void
    {
        $table->enum('status', ['draft', 'review', 'published', 'archived'])->default('draft');
        $table->boolean('is_featured')->default(false);
        $table->timestamp('published_at')->nullable();
        $table->text('search_text')->nullable();

        $table->timestamps();
        $table->softDeletes();

        $table->index(['status', 'published_at']);
        $table->index('is_featured');
    }
}
