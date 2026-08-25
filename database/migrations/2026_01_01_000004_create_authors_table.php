<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bylines for editorial content.
 *
 * Separate from `users` and linked by a nullable user_id, so a local guide or subject
 * expert can be credited (and carry the E-E-A-T signals of master prompt §27) without
 * being given a login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('slug')->unique();
            $table->string('name');
            $table->string('role')->nullable();
            $table->json('bio')->nullable();
            $table->string('avatar')->nullable();

            // Why this person is worth trusting on Marrakech specifically.
            $table->json('credentials')->nullable();
            $table->json('social_links')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authors');
    }
};
