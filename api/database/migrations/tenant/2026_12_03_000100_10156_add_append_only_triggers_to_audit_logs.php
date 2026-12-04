<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Issue #10156 — la piste d'audit devient immuable au niveau moteur.
 *
 * ## Le defaut que cette migration ferme
 *
 * `docs/DISTRIBUTION/SECURITE/PREREQUIS_P0.md` §1 mesurait au 2026-12-03 :
 *
 *   « `audit_logs` existe mais **aucun trigger append-only** ».
 *
 * `PLAN_DISTRIBUTION.md` §2 declare ce prerequis bloquant avant le premier
 * appel commercial. La raison est concrete : un RSSI qui demande « qui a
 * modifie ce bulletin, et quand » doit obtenir une reponse opposable. Un
 * journal ecrit par le role applicatif, que ce meme role peut `UPDATE` ou
 * `DELETE` en SQL direct, ne repond pas a cette question — il prouve
 * seulement ce que l'application a bien voulu ecrire.
 *
 * ## Ce qui existait deja
 *
 * `tax_rate_change_log` porte exactement ce garde depuis #1927 (UPDATE/DELETE)
 * et #2024 (TRUNCATE). On reutilise la forme, pas une nouvelle invention.
 *
 * ## L'exception RGPD, et pourquoi elle est explicite
 *
 * `audit:purge` (`PurgeAuditLogsCommand`, #1474/#5439) SUPPRIME legitimement
 * les entrees au-dela de la retention legale — c'est une obligation, pas un
 * contournement. Un trigger append-only naif casserait la conformite au lieu
 * de la servir.
 *
 * La porte de sortie n'est donc pas un GRANT mais un **drapeau de session** :
 * `app.audit_purge = on`. Il n'est lisible que par une commande qui l'a pose,
 * dans sa propre connexion, et la purge journalise son propre passage
 * (`audit.purge`). Un `UPDATE` applicatif, lui, ne pose jamais ce drapeau :
 * il reste refuse.
 *
 * ## Perimetre
 *
 * `audit_logs` vit dans le schema partage (`shared_tenants`) pour les tenants
 * reels — `Company::getSafeSearchPath()` renvoie `"shared_tenants",public`.
 * Le schema est resolu par `resolveTableSchema()` (pattern F-17, garde #1613) :
 * une table au nom nu serait introuvable depuis `current_schema()`.
 *
 * Si la table est absente du contexte courant, la migration ne fait rien :
 * rien a proteger, et une migration qui echoue sur un schema partiel bloque
 * tout le reste de la chaine.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const FUNCTION_NAME = 'audit_logs_append_only';

    private const TRIGGER_WRITE = 'audit_logs_append_only_write_trigger';

    private const TRIGGER_TRUNCATE = 'audit_logs_append_only_truncate_trigger';

    public function up(): void
    {
        $schema = resolveTableSchema('audit_logs');

        if ($schema === null) {
            return; // Table absente dans ce contexte — rien a proteger.
        }

        $qualified = $schema.'.audit_logs';

        // Fonction creee dans le schema de la table (pas `current_schema()` :
        // le search_path peut designer un autre schema que celui de la table).
        DB::statement(sprintf(
            <<<'SQL'
            CREATE OR REPLACE FUNCTION %s.%s()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $fn$
            BEGIN
                -- Purge RGPD : uniquement sur drapeau de session explicite,
                -- pose par `audit:purge` dans sa propre connexion.
                IF current_setting('app.audit_purge', true) = 'on' THEN
                    RETURN OLD;
                END IF;

                RAISE EXCEPTION 'audit_logs is append-only (issue #10156)'
                    USING ERRCODE = 'P0001',
                          HINT = 'Retention RGPD uniquement, via audit:purge (drapeau app.audit_purge=on).';
            END;
            $fn$;
            SQL,
            $schema,
            self::FUNCTION_NAME,
        ));

        $function = $schema.'.'.self::FUNCTION_NAME;

        DB::statement(sprintf(
            'DROP TRIGGER IF EXISTS %s ON %s',
            self::TRIGGER_WRITE,
            $qualified,
        ));

        DB::statement(sprintf(
            'CREATE TRIGGER %s BEFORE UPDATE OR DELETE ON %s FOR EACH ROW EXECUTE FUNCTION %s()',
            self::TRIGGER_WRITE,
            $qualified,
            $function,
        ));

        DB::statement(sprintf(
            'DROP TRIGGER IF EXISTS %s ON %s',
            self::TRIGGER_TRUNCATE,
            $qualified,
        ));

        // TRUNCATE ne se declenche pas ligne a ligne : FOR EACH STATEMENT
        // (meme contrainte que #2024 sur tax_rate_change_log).
        DB::statement(sprintf(
            'CREATE TRIGGER %s BEFORE TRUNCATE ON %s FOR EACH STATEMENT EXECUTE FUNCTION %s()',
            self::TRIGGER_TRUNCATE,
            $qualified,
            $function,
        ));

        // Le trigger ne suffit pas a lui seul : PostgreSQL accorde TRUNCATE au
        // proprietaire de la table par defaut. On retire le privilege aux roles
        // applicatifs qui ne sont pas proprietaire, sans toucher au proprietaire
        // (qui doit garder audit:purge).
        $this->revokeWritePrivileges($schema);
    }

    public function down(): void
    {
        $schema = resolveTableSchema('audit_logs');

        if ($schema === null) {
            return;
        }

        $qualified = $schema.'.audit_logs';

        // down() ne detruit que ce que up() a cree (garde #8207).
        DB::statement(sprintf('DROP TRIGGER IF EXISTS %s ON %s', self::TRIGGER_WRITE, $qualified));
        DB::statement(sprintf('DROP TRIGGER IF EXISTS %s ON %s', self::TRIGGER_TRUNCATE, $qualified));
        DB::statement(sprintf('DROP FUNCTION IF EXISTS %s.%s()', $schema, self::FUNCTION_NAME));
    }

    /**
     * Retire UPDATE/DELETE/TRUNCATE aux roles applicatifs non proprietaire.
     *
     * `PUBLIC` est le role implicite de tout role PostgreSQL : un REVOKE sur
     * PUBLIC ferme le droit a quiconque n'a pas de GRANT explicite, ce qui est
     * exactement la surface qu'on veut (le proprietaire garde ses droits).
     * On ne touche pas au proprietaire : c'est lui qui porte `audit:purge`.
     */
    private function revokeWritePrivileges(string $schema): void
    {
        $qualified = $schema.'.audit_logs';

        try {
            DB::statement(sprintf('REVOKE UPDATE, DELETE, TRUNCATE ON %s FROM PUBLIC', $qualified));
        } catch (\Throwable) {
            // Un environnement ou le role n'a pas les droits de GRANT (tests
            // locaux non-superuser) ne doit pas faire echouer la migration :
            // le trigger, lui, est deja en place et suffit a refuser l'ecriture.
        }
    }
};
