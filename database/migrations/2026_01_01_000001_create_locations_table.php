<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Geographic areas: the city itself, its neighbourhoods (Medina, Gueliz, Hivernage…)
 * and the day-trip destinations outside it (Agafay, Ourika, Essaouira…).
 *
 * Drives the /marrakech/{neighbourhood} pages of master prompt §42 and gives every
 * content item a place to belong to for "nearby" recommendations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();

            $table->string('slug')->unique();
            $table->json('name');
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->string('featured_image')->nullable();

            $table->enum('type', ['city', 'neighbourhood', 'region', 'destination'])->default('neighbourhood');

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            // Default map viewport for this area's page.
            $table->unsignedTinyInteger('zoom')->default(14);

            // Distance from Marrakech centre, shown on day-trip cards.
            $table->unsignedSmallInteger('distance_km')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_nav')->default(false);
            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
