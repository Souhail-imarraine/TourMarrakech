<?php

declare(strict_types=1);

use App\Support\Database\ContentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Festivals, exhibitions, concerts and seasonal happenings (master prompt §43). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            ContentSchema::identity($table);
            ContentSchema::geo($table);
            ContentSchema::pricing($table);
            ContentSchema::trust($table);

            $table->string('ticket_url')->nullable();

            $table->enum('event_type', ['festival', 'exhibition', 'concert', 'market', 'sport', 'cultural', 'seasonal'])
                ->default('cultural');

            $table->string('venue')->nullable();
            $table->string('organizer')->nullable();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            // Annual festivals recur; null means a one-off.
            $table->enum('recurrence', ['annual', 'monthly', 'weekly'])->nullable();

            $table->boolean('is_free')->default(false);

            ContentSchema::publishing($table);

            $table->index(['starts_at', 'ends_at']);
        });

        DB::statement('ALTER TABLE events ADD FULLTEXT INDEX events_search_ft (search_text)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
