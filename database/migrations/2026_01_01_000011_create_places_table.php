<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Attractions you visit rather than book: palaces, gardens, museums, squares, souks
 * (Bahia Palace, Majorelle, Jemaa el-Fna…). Emits TouristAttraction schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::rating($table);
            ContentSchema::trust($table);

            $table->enum('place_type', [
                'palace', 'garden', 'museum', 'mosque', 'madrasa', 'square',
                'souk', 'quarter', 'monument', 'viewpoint', 'other',
            ])->default('other');

            // Admission is a single figure rather than a range, so it does not use the
            // shared pricing group. Recorded in dirhams, the currency actually charged
            // at the gate.
            $table->decimal('admission_price', 8, 2)->nullable();
            $table->char('admission_currency', 3)->default('MAD');
            $table->json('admission_notes')->nullable();
            $table->date('price_checked_at')->nullable();

            $table->unsignedSmallInteger('suggested_duration_minutes')->nullable();

            $table->json('history')->nullable();
            $table->json('visitor_tips')->nullable();
            $table->json('accessibility')->nullable();
            $table->json('best_time_to_visit')->nullable();

            $table->boolean('is_free')->default(false);
            $table->boolean('is_family_friendly')->default(false);

            ContentSchema::publishing($table);
        });

        DB::statement('ALTER TABLE places ADD FULLTEXT INDEX places_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
