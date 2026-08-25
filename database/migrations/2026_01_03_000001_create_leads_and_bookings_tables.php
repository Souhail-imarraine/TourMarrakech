<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enquiries and the booking structure behind them (master prompt §17).
 *
 * Two tables rather than one, because they answer different questions. A **lead** is an
 * enquiry — somebody asking about an activity, by form or WhatsApp — and it exists
 * whether or not anything is ever booked. A **booking** is a commitment with money
 * attached.
 *
 * The booking table carries payment, cancellation and commission columns from the start
 * even though no payment provider is wired up yet. §17 asks for exactly that: a structure
 * that will not need a rewrite when Stripe arrives. Adding a provider later means filling
 * these columns, not migrating live reservation data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();

            // Enquiries attach to whatever prompted them — an activity, tour, riad — or to
            // nothing at all for a general contact message.
            $table->nullableMorphs('leadable');

            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('message')->nullable();

            $table->unsignedSmallInteger('people')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('preferred_language', 5)->default('en');

            $table->enum('channel', ['form', 'whatsapp', 'email', 'phone'])->default('form');
            $table->enum('status', ['new', 'contacted', 'quoted', 'converted', 'closed', 'spam'])
                ->default('new');

            // Where the enquiry came from, for attribution.
            $table->string('source_url')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();

            // Kept for abuse handling only; not shown in the admin listing.
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->text('internal_notes')->nullable();
            $table->timestamp('contacted_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('channel');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('bookable');

            // Human-friendly reference shown to the customer.
            $table->string('reference', 20)->unique();

            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();

            $table->date('travel_date')->nullable();
            $table->unsignedSmallInteger('people')->default(1);

            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed', 'refunded'])
                ->default('pending');

            // Money in minor units to avoid float rounding on totals.
            $table->unsignedInteger('amount_minor')->nullable();
            $table->char('currency', 3)->default('EUR');
            $table->unsignedInteger('deposit_minor')->nullable();
            $table->unsignedSmallInteger('commission_percent')->nullable();

            // Payment fields stay null until a provider is integrated.
            $table->enum('payment_status', ['unpaid', 'deposit_paid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_provider')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'travel_date']);
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('leads');
    }
};
