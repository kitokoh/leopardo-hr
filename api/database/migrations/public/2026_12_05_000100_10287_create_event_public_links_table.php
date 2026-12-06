<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verticale EVENTS (#10287) — annuaire public des evenements (schema public).
 *
 * Les donnees metier vivent dans les schemas TENANT : une resolution
 * publique doit d'abord trouver le tenant, puis lire via
 * `TenantManager::withinTenant()` (pattern BOS-050 PublicTenantResolver).
 *
 * `event_public_links` : slug court -> company_id + event_id. Ecrit a la
 * PUBLICATION, supprime a la depublication et a l'archivage. Un evenement
 * brouillon, archive, annule ou inconnu n'a donc AUCUNE entree : la surface
 * publique repond 404 uniforme dans les quatre cas (anti-enumeration).
 *
 * Table SANS trait BelongsToCompany (annuaire plateforme, exception
 * declaree dans dev-hub/governance/tenant-scope-exceptions.json).
 * Idempotente + `down()` limite a ce fichier (lecon #8207).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('event_public_links')) {
            Schema::create('event_public_links', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 160);
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('status', 20)->default('published');
                $table->timestamps();

                $table->unique('slug', 'event_public_links_slug_unique');
                $table->index('company_id', 'event_public_links_company_index');
                $table->index(['company_id', 'event_id'], 'event_public_links_company_event_index');
            });

            DB::statement("COMMENT ON TABLE event_public_links IS 'Annuaire public des evenements (verticale EVENTS) : slug unique global -> (company_id, event_id), ecrit a la publication, retire a la depublication et a l''archivage.';");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_public_links');
    }
};
