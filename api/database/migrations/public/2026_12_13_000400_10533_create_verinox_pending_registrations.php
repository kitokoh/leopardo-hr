<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public.verinox_pending_registrations')) {
            return;
        }

        Schema::create('public.verinox_pending_registrations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('existing_user_id')->nullable()->unique()->constrained('public.users')->cascadeOnDelete();
            // HMAC of the normalized email (keyed by APP_KEY); no duplicate plaintext email.
            $table->char('email_hash', 64)->unique();
            $table->text('first_name');
            $table->text('last_name');
            $table->string('verification_code_hash', 255);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->timestampTz('send_window_started_at');
            $table->timestampTz('resend_after');
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public.verinox_pending_registrations');
    }
};
