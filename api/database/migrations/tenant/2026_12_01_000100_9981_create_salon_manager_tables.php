<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SalonManager — SALON-001 : socle de la verticale coiffure / esthétique.
 *
 * Un salon de coiffure ou un institut de beauté est un TENANT à part entière :
 * il gère ses prestations, son équipe, ses clients, ses horaires et son agenda,
 * et publie une vitrine grand public où le client réserve en ligne.
 *
 * Invariants portés par le SCHÉMA (pas seulement par le code) :
 *   - `company_id` uuid NON nullable sur chaque table + UNIQUE(id, company_id) ;
 *   - FK COMPOSITES (x_id, company_id) : un rendez-vous croisant deux tenants
 *     est structurellement impossible ;
 *   - CHECK sur les énumérations (statut de rendez-vous, rôle, catégorie) ;
 *   - index (company_id, staff_id, starts_at) pour la détection de conflits.
 *
 * Données personnelles : téléphone / e-mail / notes du client sont chiffrés au
 * repos (casts `encrypted` du modèle). Comme un chiffré Laravel n'est pas
 * déterministe, la recherche d'un client existant à la réservation en ligne
 * passe par `contact_hash` (HMAC-SHA256 normalisé), jamais par déchiffrement.
 *
 * Gardes F-17 (#1593/#1613) : `schemaTableExists()` + noms qualifiés ;
 * migration additive et idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('salon_services')) {
            Schema::create('salon_services', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('code', 40);
                $table->string('name', 191);
                // hair | beauty | care | other
                $table->string('category', 20)->default('hair');
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->unsignedSmallInteger('buffer_minutes')->default(0);
                $table->decimal('price', 12, 2)->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->text('description')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_services_id_company_unique');
                $table->unique(['company_id', 'code'], 'salon_services_company_code_unique');
                $table->index(['company_id', 'active'], 'salon_services_company_active_idx');
            });
        }

        if (! schemaTableExists('salon_staff')) {
            Schema::create('salon_staff', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                // Lien facultatif vers le collaborateur RH : un salon peut
                // enregistrer un prestataire sans lui ouvrir de compte.
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->string('display_name', 191);
                // manager | stylist | esthetician | assistant
                $table->string('role', 20)->default('stylist');
                $table->string('color', 9)->nullable();
                $table->string('phone', 50)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_id_company_unique');
                $table->index(['company_id', 'active'], 'salon_staff_company_active_idx');
                $table->index(['company_id', 'employee_id'], 'salon_staff_company_employee_idx');
            });
        }

        if (! schemaTableExists('salon_clients')) {
            Schema::create('salon_clients', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 30);
                $table->string('full_name', 191);
                // PII chiffrées au repos (casts `encrypted`).
                $table->text('phone_encrypted')->nullable();
                $table->text('email_encrypted')->nullable();
                $table->text('birth_date_encrypted')->nullable();
                $table->text('notes_encrypted')->nullable();
                // HMAC-SHA256 du contact normalisé : permet de retrouver un
                // client existant à la réservation en ligne sans déchiffrer.
                $table->string('contact_hash', 64)->nullable();
                $table->unsignedBigInteger('preferred_staff_id')->nullable();
                // active | archived
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_clients_id_company_unique');
                $table->unique(['company_id', 'reference'], 'salon_clients_company_reference_unique');
                $table->index(['company_id', 'contact_hash'], 'salon_clients_company_contact_idx');
                $table->index(['company_id', 'status'], 'salon_clients_company_status_idx');
            });
        }

        if (! schemaTableExists('salon_opening_hours')) {
            Schema::create('salon_opening_hours', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                // 0 = lundi … 6 = dimanche (ISO-8601).
                $table->unsignedTinyInteger('weekday');
                $table->time('opens_at')->nullable();
                $table->time('closes_at')->nullable();
                $table->boolean('is_closed')->default(false);
                // null = horaires du salon ; sinon dérogation d'un collaborateur.
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_opening_hours_id_company_unique');
                $table->index(['company_id', 'weekday'], 'salon_opening_hours_company_weekday_idx');
                $table->index(['company_id', 'staff_id'], 'salon_opening_hours_company_staff_idx');
            });
        }

        if (! schemaTableExists('salon_appointments')) {
            Schema::create('salon_appointments', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('client_id');
                $table->unsignedBigInteger('staff_id');
                $table->unsignedBigInteger('service_id');
                $table->timestampTz('starts_at');
                $table->timestampTz('ends_at');
                // requested | confirmed | checked_in | completed | cancelled | no_show
                $table->string('status', 20)->default('requested');
                // staff | online — d'où vient le rendez-vous (traçabilité).
                $table->string('source', 20)->default('staff');
                $table->decimal('price', 12, 2)->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->text('notes')->nullable();
                $table->string('cancellation_reason', 255)->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_appointments_id_company_unique');
                $table->index(['company_id', 'staff_id', 'starts_at'], 'salon_appointments_company_staff_starts_idx');
                $table->index(['company_id', 'client_id'], 'salon_appointments_company_client_idx');
                $table->index(['company_id', 'status'], 'salon_appointments_company_status_idx');
                $table->index(['company_id', 'starts_at'], 'salon_appointments_company_starts_idx');

                $table->foreign(['client_id', 'company_id'], 'salon_appointments_client_company_fk')
                    ->references(['id', 'company_id'])->on('salon_clients')->cascadeOnDelete();
                $table->foreign(['staff_id', 'company_id'], 'salon_appointments_staff_company_fk')
                    ->references(['id', 'company_id'])->on('salon_staff')->cascadeOnDelete();
                $table->foreign(['service_id', 'company_id'], 'salon_appointments_service_company_fk')
                    ->references(['id', 'company_id'])->on('salon_services')->cascadeOnDelete();
            });
        }

        if (! schemaTableExists('salon_public_profiles')) {
            Schema::create('salon_public_profiles', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                // Opt-in explicite : rien n'est publié par défaut (fail-closed).
                $table->boolean('enabled')->default(false);
                $table->string('public_slug', 120)->nullable();
                $table->string('public_name', 191)->nullable();
                $table->string('public_city', 120)->nullable();
                $table->string('public_address', 255)->nullable();
                $table->string('public_phone', 50)->nullable();
                $table->text('public_description')->nullable();
                // Réservation en ligne : interrupteur distinct de la publication.
                $table->boolean('booking_enabled')->default(false);
                $table->unsignedSmallInteger('lead_time_minutes')->default(60);
                $table->unsignedSmallInteger('max_days_ahead')->default(30);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_public_profiles_id_company_unique');
                $table->unique(['company_id'], 'salon_public_profiles_company_unique');
                $table->unique(['public_slug'], 'salon_public_profiles_slug_unique');
            });
        }

        $this->addCheckConstraints();
    }

    public function down(): void
    {
        // Symétrique exact de up() : ce fichier ne crée que ces six tables.
        Schema::dropIfExists('salon_appointments');
        Schema::dropIfExists('salon_opening_hours');
        Schema::dropIfExists('salon_public_profiles');
        Schema::dropIfExists('salon_clients');
        Schema::dropIfExists('salon_staff');
        Schema::dropIfExists('salon_services');
    }

    /**
     * CHECK d'énumération — idempotents (le nom de contrainte est testé).
     */
    private function addCheckConstraints(): void
    {
        $checks = [
            'salon_services' => [
                'salon_services_category_check' => "category IN ('hair','beauty','care','other')",
                'salon_services_duration_check' => 'duration_minutes > 0',
            ],
            'salon_staff' => [
                'salon_staff_role_check' => "role IN ('manager','stylist','esthetician','assistant')",
            ],
            'salon_clients' => [
                'salon_clients_status_check' => "status IN ('active','archived')",
            ],
            'salon_opening_hours' => [
                'salon_opening_hours_weekday_check' => 'weekday BETWEEN 0 AND 6',
            ],
            'salon_appointments' => [
                'salon_appointments_status_check' => "status IN ('requested','confirmed','checked_in','completed','cancelled','no_show')",
                'salon_appointments_source_check' => "source IN ('staff','online')",
                'salon_appointments_range_check' => 'ends_at > starts_at',
            ],
        ];

        foreach ($checks as $table => $constraints) {
            $schema = resolveTableSchema($table);

            if ($schema === null) {
                continue;
            }

            foreach ($constraints as $name => $expression) {
                DB::statement(
                    "DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$name}') "
                    ."THEN ALTER TABLE \"{$schema}\".\"{$table}\" ADD CONSTRAINT {$name} CHECK ({$expression}); END IF; END \$\$"
                );
            }
        }
    }
};
