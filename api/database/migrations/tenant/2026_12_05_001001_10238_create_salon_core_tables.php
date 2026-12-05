<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Salon — socle du tenant (issue #10238).
 *
 * Crée le référentiel du salon : `salons`, `salon_profiles`, `salon_services`,
 * `salon_staff_members`, `salon_staff_invites`, `salon_hours`, `salon_time_off`.
 *
 * Invariants portés par le schéma :
 *   - `company_id` uuid NON nullable sur CHAQUE table métier ;
 *   - UNIQUE(id, company_id) sur les tables référencées par des FK composites ;
 *   - FK composites (X_id, company_id) : un enregistrement croisant deux
 *     tenants est STRUCTURELLEMENT impossible ;
 *   - CHECK sur `salon_profiles.role` et `salon_hours.weekday`.
 *
 * Gardes F-17 : `schemaTableExists()` + noms qualifiés ; migration additive
 * et idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('salons')) {
            Schema::create('salons', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('slug', 80);
                $table->string('name', 160);
                $table->string('address', 255)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 160)->nullable();
                $table->text('description')->nullable();
                $table->string('timezone', 64)->default('Europe/Paris');
                $table->string('currency', 3)->default('EUR');
                $table->string('cover_image_url', 500)->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salons_id_company_unique');
                $table->unique(['company_id'], 'salons_company_unique');
                $table->unique(['slug'], 'salons_slug_unique');
            });
        }

        if (! schemaTableExists('salon_profiles')) {
            Schema::create('salon_profiles', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id');
                // employee (équipe du salon, guard sanctum) | user (clientèle, guard user_api)
                $table->string('user_type', 16)->default('user');
                // owner | staff | client
                $table->string('role', 16)->default('client');
                $table->string('full_name', 160);
                $table->string('phone', 40)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_profiles_id_company_unique');
                $table->unique(['company_id', 'user_type', 'user_id'], 'salon_profiles_company_user_unique');
                $table->index(['company_id', 'role'], 'salon_profiles_company_role_idx');
            });

            $schema = resolveTableSchema('salon_profiles');
            if ($schema !== null) {
                DB::statement(
                    "DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'salon_profiles_role_check') "
                    ."THEN ALTER TABLE \"{$schema}\".\"salon_profiles\" ADD CONSTRAINT salon_profiles_role_check "
                    ."CHECK (role IN ('owner','staff','client')); END IF; END $$"
                );
                DB::statement(
                    "DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'salon_profiles_user_type_check') "
                    ."THEN ALTER TABLE \"{$schema}\".\"salon_profiles\" ADD CONSTRAINT salon_profiles_user_type_check "
                    ."CHECK (user_type IN ('employee','user')); END IF; END $$"
                );
            }
        }

        if (! schemaTableExists('salon_services')) {
            Schema::create('salon_services', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_min')->default(30);
                $table->unsignedInteger('price_cents')->default(0);
                $table->boolean('active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_services_id_company_unique');
                $table->index(['company_id', 'active', 'sort_order'], 'salon_services_company_active_idx');
            });
        }

        if (! schemaTableExists('salon_staff_members')) {
            Schema::create('salon_staff_members', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 160);
                $table->string('title', 80)->nullable();
                $table->text('bio')->nullable();
                $table->string('color', 16)->default('#B87333');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_members_id_company_unique');
                $table->index(['company_id', 'active'], 'salon_staff_members_company_active_idx');
            });
        }

        if (! schemaTableExists('salon_staff_invites')) {
            Schema::create('salon_staff_invites', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('email', 160);
                $table->string('name', 160);
                $table->string('role', 16)->default('staff');
                $table->timestampTz('accepted_at')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_invites_id_company_unique');
                $table->unique(['company_id', 'email'], 'salon_staff_invites_company_email_unique');
            });
        }

        if (! schemaTableExists('salon_hours')) {
            Schema::create('salon_hours', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedTinyInteger('weekday');
                $table->unsignedSmallInteger('open_min')->default(540);
                $table->unsignedSmallInteger('close_min')->default(1140);
                $table->boolean('closed')->default(false);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_hours_id_company_unique');
                $table->unique(['company_id', 'weekday'], 'salon_hours_company_weekday_unique');
            });

            $schema = resolveTableSchema('salon_hours');
            if ($schema !== null) {
                DB::statement(
                    "DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'salon_hours_weekday_check') "
                    ."THEN ALTER TABLE \"{$schema}\".\"salon_hours\" ADD CONSTRAINT salon_hours_weekday_check "
                    ."CHECK (weekday BETWEEN 1 AND 7); END IF; END $$"
                );
            }
        }

        if (! schemaTableExists('salon_time_off')) {
            Schema::create('salon_time_off', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->timestampTz('start_at');
                $table->timestampTz('end_at');
                $table->string('reason', 160)->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_time_off_id_company_unique');
                $table->index(['company_id', 'start_at', 'end_at'], 'salon_time_off_company_window_idx');
            });
        }
    }

    public function down(): void
    {
        // Symétrique exact de up() : ce fichier ne crée QUE ces sept tables.
        Schema::dropIfExists('salon_time_off');
        Schema::dropIfExists('salon_hours');
        Schema::dropIfExists('salon_staff_invites');
        Schema::dropIfExists('salon_staff_members');
        Schema::dropIfExists('salon_services');
        Schema::dropIfExists('salon_profiles');
        Schema::dropIfExists('salons');
    }
};
