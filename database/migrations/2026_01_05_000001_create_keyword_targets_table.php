<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keywords the site is deliberately trying to rank for (master prompt §10, §25).
 *
 * The point is to make the connection between research and pages explicit and reviewable.
 * Without it, keyword data lives in a spreadsheet nobody opens and pages get written with
 * no target at all — which is exactly the state this site is in today: 90 published pages
 * and not one with a focus keyword set.
 *
 * A page may hold several keywords: one primary, plus the variations a single
 * comprehensive page legitimately captures. That is why this is a table rather than a
 * column, and why `is_primary` exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keyword_targets', function (Blueprint $table) {
            $table->id();

            $table->string('keyword');
            // Volume is country-specific, so the same phrase is tracked per market.
            $table->char('country', 2)->default('us');

            $table->unsignedInteger('search_volume')->nullable();
            // 0-100, as reported by whichever research tool it came from.
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->decimal('cpc', 8, 2)->nullable();

            $table->enum('intent', ['informational', 'commercial', 'transactional', 'navigational'])
                ->nullable();

            // The page meant to win it. Nullable: an unmapped keyword is a content gap,
            // and seeing that gap is half the value of this table.
            $table->nullableMorphs('targetable');

            $table->boolean('is_primary')->default(false);

            $table->enum('status', ['researching', 'targeting', 'ranking', 'won', 'dropped'])
                ->default('researching');

            // Recorded by hand for now; Search Console can fill it once the site is verified.
            $table->unsignedSmallInteger('position')->nullable();
            $table->timestamp('position_checked_at')->nullable();

            $table->text('notes')->nullable();
            $table->string('source')->nullable();

            $table->timestamps();

            $table->unique(['keyword', 'country'], 'keyword_country_unique');
            $table->index(['status', 'search_volume']);
            $table->index('difficulty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keyword_targets');
    }
};
