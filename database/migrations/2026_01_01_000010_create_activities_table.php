<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Bookable things to do: quad biking, cooking classes, hammams, balloon rides (master prompt §4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::pricing($table);
            ContentSchema::rating($table);
            ContentSchema::trust($table);

            $table->string('booking_url')->nullable();

            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->enum('difficulty', ['easy', 'moderate', 'challenging'])->nullable();
            $table->unsignedTinyInteger('minimum_age')->nullable();
            $table->unsignedSmallInteger('maximum_capacity')->nullable();

            $table->json('best_time_to_visit')->nullable();
            $table->json('included')->nullable();
            $table->json('excluded')->nullable();
            $table->json('meeting_point')->nullable();
            $table->json('cancellation_policy')->nullable();

            // Audience flags backing the /things-to-do/{families|couples|budget|luxury|free}
            // landing pages of master prompt §11.
            $table->boolean('is_family_friendly')->default(false);
            $table->boolean('is_romantic')->default(false);
            $table->boolean('is_luxury')->default(false);
            $table->boolean('is_free')->default(false);

            ContentSchema::publishing($table);
        });

        DB::statement('ALTER TABLE activities ADD FULLTEXT INDEX activities_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
