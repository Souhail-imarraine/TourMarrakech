<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tourism businesses that supply listings (master prompt §16).
 *
 * A partner is an organisation; the people who log in for it are users linked through
 * `partner_user`. That separation matters because a riad usually has an owner and a
 * manager who both need access, and because a partner must keep existing when a staff
 * account is deleted.
 *
 * Listings are attached polymorphically rather than by a column on each content table, so
 * ownership works for every current and future content type without eight more migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();

            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo')->nullable();

            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();

            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');

            // Commercial terms, used when a booking through this partner is recorded.
            $table->unsignedSmallInteger('commission_percent')->nullable();
            $table->boolean('is_featured')->default(false);

            // Verification is a claim about a real business, so it records who checked.
            $table->timestamp('verified_at')->nullable();
            $table->string('verified_by')->nullable();

            $table->text('internal_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_featured']);
        });

        Schema::create('partner_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['owner', 'manager'])->default('manager');
            $table->timestamps();

            $table->unique(['partner_id', 'user_id']);
        });

        Schema::create('partner_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            // morphs() already indexes (listable_type, listable_id) — adding it again
            // collides on the generated index name.
            $table->morphs('listable');
            $table->timestamps();

            $table->unique(['partner_id', 'listable_type', 'listable_id'], 'partner_listing_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_listings');
        Schema::dropIfExists('partner_user');
        Schema::dropIfExists('partners');
    }
};
