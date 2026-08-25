<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a keyword target a listing page as well as a content record.
 *
 * The highest-volume keywords point at pages that are not models at all — "things to do
 * in marrakech" belongs to /things-to-do, which is a controller route rendering a query.
 * Without this, the single most valuable keyword on the site could only ever be recorded
 * as an unmapped gap, which would make the coverage report actively misleading.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keyword_targets', function (Blueprint $table) {
            // A named route, e.g. "activities.index". Mutually exclusive with targetable
            // in practice, though nothing forbids both — the model prefers the record.
            $table->string('route_name')->nullable()->after('targetable_id');
        });
    }

    public function down(): void
    {
        Schema::table('keyword_targets', function (Blueprint $table) {
            $table->dropColumn('route_name');
        });
    }
};
