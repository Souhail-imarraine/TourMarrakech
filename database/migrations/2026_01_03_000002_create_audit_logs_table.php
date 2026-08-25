<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who changed what, and when (master prompt §23).
 *
 * Written for content and enquiry records rather than everything: an audit trail nobody
 * reads is just write amplification. `changes` stores only the attributes that actually
 * differed, so the table stays small and a diff is readable at a glance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Retained even if the account is deleted, so history stays attributable.
            $table->string('user_name')->nullable();

            $table->morphs('auditable');
            $table->string('event', 20);

            $table->json('changes')->nullable();

            $table->string('ip_address', 45)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'audit_subject_index');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
