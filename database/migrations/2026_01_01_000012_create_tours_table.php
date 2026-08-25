<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guided tours, day trips and multi-day excursions departing Marrakech, plus their
 * ordered itinerary stops (master prompt §6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::pricing($table);
            ContentSchema::rating($table);
            ContentSchema::trust($table);

            $table->string('booking_url')->nullable();

            $table->enum('tour_type', [
                'day_trip', 'multi_day', 'private', 'group', 'guided', 'self_guided',
            ])->default('day_trip');

            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedTinyInteger('duration_days')->default(1);

            $table->string('departure_point')->nullable();
            // Where the tour actually goes; drives "day trips to X" listings.
            $table->foreignId('destination_location_id')->nullable()->constrained('locations')->nullOnDelete();

            $table->enum('transport', ['minibus', 'car', '4x4', 'coach', 'camel', 'on_foot', 'balloon'])->nullable();
            $table->json('languages')->nullable();

            $table->unsignedSmallInteger('group_size_min')->nullable();
            $table->unsignedSmallInteger('group_size_max')->nullable();

            $table->json('included')->nullable();
            $table->json('excluded')->nullable();
            $table->json('cancellation_policy')->nullable();

            $table->boolean('has_free_cancellation')->default(false);
            $table->boolean('has_hotel_pickup')->default(false);
            $table->boolean('is_family_friendly')->default(false);
            $table->boolean('is_luxury')->default(false);

            ContentSchema::publishing($table);
        });

        DB::statement('ALTER TABLE tours ADD FULLTEXT INDEX tours_search_ft (search_text)');

        Schema::create('tour_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();

            // A stop may point at a real Place (so the itinerary links into the site)
            // or just be a described waypoint with no page of its own.
            $table->foreignId('place_id')->nullable()->constrained()->nullOnDelete();

            $table->json('title');
            $table->json('description')->nullable();

            $table->unsignedTinyInteger('day')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->unsignedSmallInteger('duration_minutes')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();

            $table->index(['tour_id', 'day', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_stops');
        Schema::dropIfExists('tours');
    }
};
