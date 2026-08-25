<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved items for signed-in visitors (master prompt §30).
 *
 * Guest favourites stay in localStorage — no account required to use the site — and this
 * table is what makes a list survive changing device or clearing a browser. On login the
 * two are merged rather than one overwriting the other, so signing in can never lose
 * anything a visitor had already saved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('favoritable');

            $table->timestamps();

            // One row per user per item; the merge relies on this to stay idempotent.
            $table->unique(['user_id', 'favoritable_type', 'favoritable_id'], 'favorite_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
