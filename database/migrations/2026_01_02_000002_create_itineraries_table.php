<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Day-by-day itineraries (master prompt §7).
 *
 * An itinerary is a curated sequence of things that already exist on the site, so items
 * are polymorphic and point at Places, Activities, Tours or Restaurants rather than
 * duplicating their details. That way a change to a place's opening hours or price is
 * reflected in every itinerary containing it, and each stop is an internal link.
 *
 * Items may also be free text ("walk back through the souks"), which is why the link is
 * nullable — not every step of a day is a bookable thing with its own page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itineraries', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::trust($table);

            $table->json('excerpt')->nullable();

            $table->unsignedTinyInteger('days')->default(1);

            // Drives /itineraries/{slug} landing pages for distinct audiences (§11).
            $table->enum('audience', ['general', 'families', 'couples', 'budget', 'luxury', 'first_time'])
                ->default('general');

            $table->enum('pace', ['relaxed', 'balanced', 'packed'])->default('balanced');

            // Denormalised totals, recalculated from the items whenever they change, so
            // listing pages do not have to aggregate every item to show a summary.
            $table->unsignedSmallInteger('total_minutes')->nullable();
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->char('currency', 3)->default('EUR');

            ContentSchema::publishing($table);
        });

        DB::statement('ALTER TABLE itineraries ADD FULLTEXT INDEX itineraries_search_ft (search_text)');

        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained()->cascadeOnDelete();

            // Nullable: a step can be a plain instruction with no page behind it.
            $table->nullableMorphs('itemable');

            $table->json('title')->nullable();
            $table->json('notes')->nullable();

            $table->unsignedTinyInteger('day')->default(1);
            $table->unsignedSmallInteger('position')->default(0);

            $table->time('start_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();

            // Overrides the linked item's own price when this step costs something
            // different — a shared taxi, or a shorter visit than the full ticket.
            $table->decimal('cost_override', 8, 2)->nullable();

            $table->timestamps();

            $table->index(['itinerary_id', 'day', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_items');
        Schema::dropIfExists('itineraries');
    }
};
