<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attribution for every photograph fetched from an open-licence source.
 *
 * Kept in one table keyed by the stored file path rather than as three columns on each of
 * the eight content tables: attribution belongs to the *file*, not to whatever happens to
 * reference it, and the same photograph can legitimately be reused in several places.
 *
 * Licences like CC BY-SA are only satisfied when the credit is actually displayed, so
 * storing it is not bookkeeping — it is the condition of use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_credits', function (Blueprint $table) {
            $table->id();

            $table->string('path')->unique();
            $table->string('title')->nullable();
            $table->string('author')->nullable();
            $table->string('licence')->nullable();
            $table->string('licence_url')->nullable();
            $table->string('source')->nullable();
            $table->string('source_url')->nullable();

            // True when the licence obliges us to show the credit next to the image.
            $table->boolean('requires_attribution')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_credits');
    }
};
