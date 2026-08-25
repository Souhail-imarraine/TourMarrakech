<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Restaurants, cafés and rooftops. Emits Restaurant schema. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::pricing($table);
            ContentSchema::rating($table);
            ContentSchema::trust($table);

            $table->string('reservation_url')->nullable();

            $table->enum('venue_type', ['restaurant', 'cafe', 'rooftop', 'street_food', 'bakery', 'bar'])
                ->default('restaurant');

            // Maps to schema.org priceRange.
            $table->enum('price_range', ['budget', 'moderate', 'upscale', 'fine_dining'])->nullable();

            $table->json('cuisines')->nullable();
            $table->json('dietary_options')->nullable();
            $table->json('meal_types')->nullable();
            $table->json('signature_dishes')->nullable();

            $table->boolean('serves_alcohol')->default(false);
            $table->boolean('has_terrace')->default(false);
            $table->boolean('accepts_reservations')->default(false);
            $table->boolean('is_family_friendly')->default(false);
            $table->boolean('is_romantic')->default(false);

            ContentSchema::publishing($table);
        });

        DB::statement('ALTER TABLE restaurants ADD FULLTEXT INDEX restaurants_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
