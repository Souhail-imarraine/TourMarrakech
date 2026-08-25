<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hierarchical, admin-managed taxonomy (master prompt §5).
 *
 * One tree serves every content type. `type` scopes a branch to what it classifies
 * (activity, place, tour, blog…) so the Adventure > Quad Biking branch never shows up
 * in a blog category picker.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->cascadeOnDelete();

            $table->string('slug')->unique();
            $table->json('name');
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();

            $table->enum('type', [
                'activity', 'place', 'tour', 'restaurant', 'accommodation', 'event', 'blog',
            ])->default('activity');

            // Heroicon name + accent colour for the homepage category strip.
            $table->string('icon')->nullable();
            $table->string('accent_colour', 7)->nullable();
            $table->string('featured_image')->nullable();

            // Depth is denormalised so tree queries and breadcrumb rendering avoid
            // walking parents recursively on every request.
            $table->unsignedTinyInteger('depth')->default(0);
            $table->unsignedSmallInteger('position')->default(0);

            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_nav')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
            $table->index(['parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
