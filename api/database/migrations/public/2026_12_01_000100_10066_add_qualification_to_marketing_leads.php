<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10066 — Qualification des leads d'acquisition.
 *
 * L'audit de qualification (2026-12-01) a relevé trois manques sur
 * `marketing_leads` :
 *
 *  1. **Aucun score** : le pipeline disait où en est un lead, jamais s'il
 *     valait la peine d'être travaillé. `crm_leads.score` existait côté
 *     tenant mais n'était jamais calculé ; côté plateforme, il n'existait
 *     même pas.
 *  2. **Aucun responsable** : un lead capturé n'était assigné à personne,
 *     donc personne n'était responsable de le rappeler.
 *  3. **Aucun motif de perte** : un lead `rejected` ne disait pas *pourquoi*.
 *     Impossible de savoir si on perd sur le prix, le produit ou le silence.
 *
 * Quatre colonnes nullables, aucune contrainte sur les lignes existantes :
 * un lead déjà en base garde `qualification_score = NULL` (inconnu), ce qui
 * est plus honnête qu'un `0` qui se lirait comme « mauvais lead ».
 *
 * `sla_due_at` matérialise l'engagement de rappel (24 h ouvrées) : la
 * commande `marketing:leads-sla-check` compare cette échéance à `now()` et
 * alerte. Stocker l'échéance plutôt que la recalculer à chaque passage rend
 * l'alerte stable même si la règle change plus tard.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketing_leads')) {
            return;
        }

        Schema::table('marketing_leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('marketing_leads', 'qualification_score')) {
                // 0-100, calculé par LeadQualificationScorer. NULL = jamais
                // évalué (lead antérieur à #10066, ou type sans formulaire).
                $table->unsignedSmallInteger('qualification_score')->nullable();
            }

            if (! Schema::hasColumn('marketing_leads', 'owner_id')) {
                // Responsable du rappel. UUID d'utilisateur plateforme : un
                // lead d'acquisition n'appartient à aucun tenant, donc pas de
                // FK vers `employees`.
                $table->uuid('owner_id')->nullable();
            }

            if (! Schema::hasColumn('marketing_leads', 'disqualified_reason')) {
                // Motif de perte, whitelisté en application (voir
                // MarketingLead::DISQUALIFICATION_REASONS).
                $table->string('disqualified_reason', 40)->nullable();
            }

            if (! Schema::hasColumn('marketing_leads', 'sla_due_at')) {
                // Échéance de premier contact (24 h ouvrées à la capture).
                $table->timestampTz('sla_due_at')->nullable();
            }
        });

        // Index partiels : le pipeline ne trie que sur les leads à travailler.
        // Un index plein sur `qualification_score` serait dominé par les NULL
        // des leads newsletter, qui ne sont jamais qualifiés.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS marketing_leads_qualification_score_idx ON marketing_leads (qualification_score DESC) WHERE qualification_score IS NOT NULL');
            DB::statement('CREATE INDEX IF NOT EXISTS marketing_leads_owner_idx ON marketing_leads (owner_id) WHERE owner_id IS NOT NULL');
            DB::statement('CREATE INDEX IF NOT EXISTS marketing_leads_sla_due_idx ON marketing_leads (sla_due_at) WHERE sla_due_at IS NOT NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('marketing_leads')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS marketing_leads_qualification_score_idx');
            DB::statement('DROP INDEX IF EXISTS marketing_leads_owner_idx');
            DB::statement('DROP INDEX IF EXISTS marketing_leads_sla_due_idx');
        }

        Schema::table('marketing_leads', function (Blueprint $table): void {
            foreach (['qualification_score', 'owner_id', 'disqualified_reason', 'sla_due_at'] as $column) {
                if (Schema::hasColumn('marketing_leads', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
