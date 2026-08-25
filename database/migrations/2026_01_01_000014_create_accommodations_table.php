<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Places to stay.
 *
 * Riads and hotels share one table with a `kind` discriminator rather than the two
 * tables master prompt §22 lists: a riad is a lodging type, and splitting them would
 * duplicate every column, policy, admin screen and SEO path for no gain (§37 forbids
 * exactly that duplication). The public /riads and /hotels routes are preserved by
 * scoping on `kind`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodations', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::rating($table);
            ContentSchema::trust($table);

            $table->enum('kind', ['riad', 'hotel', 'guesthouse', 'villa', 'apartment'])->default('riad');

            $table->string('booking_url')->nullable();

            // Nightly rate rather than the generic from/to pair, so templates can label
            // the figure honestly as "per night".
            $table->decimal('price_per_night_from', 10, 2)->nullable();
            $table->char('currency', 3)->default('EUR');
            $table->date('price_checked_at')->nullable();

            $table->unsignedTinyInteger('star_rating')->nullable();
            $table->unsignedSmallInteger('room_count')->nullable();

            $table->time('check_in_from')->nullable();
            $table->time('check_out_until')->nullable();

            $table->json('amenities')->nullable();

            $table->boolean('has_pool')->default(false);
            $table->boolean('has_spa')->default(false);
            $table->boolean('has_restaurant')->default(false);
            $table->boolean('has_rooftop')->default(false);
            $table->boolean('is_family_friendly')->default(false);
            $table->boolean('is_luxury')->default(false);

            ContentSchema::publishing($table);

            $table->index('kind');
        });

        DB::statement('ALTER TABLE accommodations ADD FULLTEXT INDEX accommodations_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodations');
    }
};
