<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Salon — rendez-vous et notes clients (issues #10238, #10239).
 *
 * `salon_appointments` : agenda client ↔ coiffeur. Le chevauchement est
 * interdit par le service (verrou transactionnel) ; le schéma garantit
 * l'isolation tenant par FK composites et borne les statuts par CHECK.
 *
 * `salon_client_notes` : notes internes du salon, jamais exposées au client.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('salon_appointments')) {
            Schema::create('salon_appointments', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('client_user_id')->nullable();
                $table->string('client_name', 160);
                $table->string('client_phone', 40)->nullable();
                $table->string('client_email', 160)->nullable();
                $table->unsignedBigInteger('service_id');
                $table->unsignedBigInteger('staff_id');
                $table->timestampTz('start_at');
                $table->timestampTz('end_at');
                // pending | confirmed | completed | cancelled | no_show
                $table->string('status', 16)->default('pending');
                $table->unsignedInteger('price_cents')->default(0);
                $table->text('notes')->nullable();
                // client | salon
                $table->string('created_by', 16)->default('client');
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_appointments_id_company_unique');
                $table->index(['company_id', 'staff_id', 'start_at'], 'salon_appointments_company_staff_start_idx');
                $table->index(['company_id', 'client_user_id'], 'salon_appointments_company_client_idx');
                $table->index(['company_id', 'status'], 'salon_appointments_company_status_idx');
                $table->index(['company_id', 'start_at'], 'salon_appointments_company_start_idx');

                $table->foreign(['service_id', 'company_id'], 'salon_appointments_service_company_fk')
                    ->references(['id', 'company_id'])
                    ->on('salon_services')
                    ->cascadeOnDelete();
                $table->foreign(['staff_id', 'company_id'], 'salon_appointments_staff_company_fk')
                    ->references(['id', 'company_id'])
                    ->on('salon_staff_members')
                    ->cascadeOnDelete();
            });

            $schema = resolveTableSchema('salon_appointments');
            if ($schema !== null) {
                DB::statement(
                    "DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'salon_appointments_status_check') "
                    ."THEN ALTER TABLE \"{$schema}\".\"salon_appointments\" ADD CONSTRAINT salon_appointments_status_check "
                    ."CHECK (status IN ('pending','confirmed','completed','cancelled','no_show')); END IF; END $$"
                );
                DB::statement(
                    "DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'salon_appointments_created_by_check') "
                    ."THEN ALTER TABLE \"{$schema}\".\"salon_appointments\" ADD CONSTRAINT salon_appointments_created_by_check "
                    ."CHECK (created_by IN ('client','salon')); END IF; END $$"
                );
            }
        }

        if (! schemaTableExists('salon_client_notes')) {
            Schema::create('salon_client_notes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('client_user_id');
                $table->unsignedBigInteger('author_user_id');
                $table->text('body');
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_client_notes_id_company_unique');
                $table->index(['company_id', 'client_user_id'], 'salon_client_notes_company_client_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salon_client_notes');
        Schema::dropIfExists('salon_appointments');
    }
};
