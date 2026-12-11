<?php

declare(strict_types=1);

namespace App\Core\Tenant;

use App\Core\Tenant\Domain\Models\Company;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * TenantManager — Gestionnaire du contexte multi-tenant.
 *
 * Responsabilités :
 *   - Activer/désactiver le contexte d'une company (tenant)
 *   - Manipuler le `search_path` PostgreSQL pour l'isolation des données
 *   - Exposer `withinTenant()` pour les jobs/commands à contexte ponctuel
 *
 * Enregistrement :
 *   AppServiceProvider::register() → $this->app->singleton(TenantManager::class)
 *   Les anciens shims App\Services\* ont été supprimés (issue #1494).
 *
 * Utilisation normale :
 *   $manager = app(\App\Core\Tenant\TenantManager::class);
 *   $manager->setTenant($company);
 *
 * Utilisation dans les jobs / commandes :
 *   $manager->withinTenant($company, fn() => ... traitement ...);
 *
 * Accès global en lecture (helpers.php) :
 *   currentCompany() → app('current_company')
 *
 * Issue #9115 — `App\Support\SearchPathGuard` couvre les bascules *ponctuelles*
 * (pose + restauration dans un `finally` unique). Cette classe reste le
 * propriétaire désigné des bascules de tenant *appariées* (`setTenant()` /
 * `resetToPrevious()`, et le reset délibéré de `clearTenant()`) : elles ne
 * peuvent pas être encapsulées dans un `finally` unique, la restauration étant
 * portée par un appel distinct. Le garde `check-search-path-guard.py` reconnaît
 * ce fichier comme propriétaire légitime.
 */
final class TenantManager
{
    private string $previousPath = 'public';

    private ?Company $previousCompany = null;

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Bascule la connexion sur le schéma du tenant donné.
     *
     * Enregistre la company dans le conteneur Laravel sous la clé
     * `current_company`, et met à jour le `search_path` PostgreSQL si
     * la connexion active est PostgreSQL.
     */
    public function setTenant(Company $company): void
    {
        $this->previousCompany = app()->bound('current_company')
            ? app('current_company')
            : null;

        if ($this->isPostgres()) {
            $this->previousPath = $this->currentSearchPath();
            $this->applySearchPath($company->getSafeSearchPath());
        }

        app()->instance('current_company', $company);

        // #9889 — RLS : le tenant courant est aussi publie dans la session
        // PostgreSQL, pour que les politiques `USING (company_id::text =
        // current_setting('app.current_company_id', true))` aient quelque
        // chose a comparer.
        //
        // Sans cette ligne, la politique RLS livree en #9879 etait INERTE :
        // `current_setting(..., true)` renvoie NULL quand la variable n'existe
        // pas, donc la comparaison vaut NULL et AUCUNE ligne n'est visible —
        // un fail-closed qui, en pratique, aurait rendu les tables couvertes
        // illisibles. Le search_path seul ne suffit pas : il choisit le SCHEMA,
        // il ne dit rien a RLS sur le TENANT.
        $this->syncCompanySetting($company);
    }

    /**
     * Restaure le contexte tenant précédent.
     *
     * Appeler après `setTenant()` quand le traitement est terminé en dehors
     * d'un scope `withinTenant()`.
     */
    public function resetToPrevious(): void
    {
        if ($this->isPostgres()) {
            try {
                $this->applySearchPath($this->previousPath);
            } catch (QueryException $exception) {
                // PostgreSQL rejects every statement after a failed query in
                // the current transaction. Do not let this cleanup 25P02
                // replace the original provisioning exception; the outer
                // transaction/test teardown will rollback the failed scope.
                if ($exception->getCode() !== '25P02') {
                    throw $exception;
                }
            }
        }

        $this->restoreCompanyContext($this->previousCompany);
        $this->previousCompany = null;
    }

    /**
     * Publie (ou efface) le tenant courant dans la session PostgreSQL.
     *
     * #9889 — `set_config(..., false)` : la portee est la SESSION, pas la
     * transaction. C'est volontaire : les politiques RLS doivent rester
     * valides a travers les transactions d'une meme requete HTTP, et un
     * `SET LOCAL` serait perdu au premier commit.
     *
     * `null` efface la variable : la comparaison RLS redevient NULL, donc
     * fail-closed. C'est le comportement voulu quand on quitte un tenant —
     * ne PAS laisser trainer l'identifiant du tenant precedent, sinon une
     * requete ulterieure hors contexte lirait ses lignes.
     */
    private function syncCompanySetting(?Company $company): void
    {
        if (! $this->isPostgres()) {
            return;
        }

        // #EVAL — ne JAMAIS relancer une requete sur une transaction deja
        // avortee. Quand une violation d'unicite (ou toute erreur SQL) a fait
        // passer la transaction en etat `aborted`, PostgreSQL rejette toute
        // commande suivante avec `25P02 current transaction is aborted` — et
        // c'est CE message qui remontait au client a la place du 422 attendu,
        // parce que `restoreCompanyContext()` s'execute dans le `finally` du
        // middleware, donc APRES l'erreur. Le `set_config` echouait alors et
        // masquait la vraie reponse.
        //
        // On saute la synchronisation dans ce cas : la transaction va etre
        // annulee de toute facon, et la variable de session sera repositionnee
        // par la prochaine requete (chaque requete HTTP repasse par
        // `TenantMiddleware`). Ne rien faire est donc sur, alors qu'echouer
        // ici transforme une erreur de saisie en 500.
        if ($this->transactionIsAborted()) {
            return;
        }

        if ($company === null) {
            DB::statement("SELECT set_config('app.current_company_id', '', false)");

            return;
        }

        DB::statement("SELECT set_config('app.current_company_id', ?, false)", [(string) $company->id]);
    }

    /**
     * La transaction courante est-elle deja avortee ?
     *
     * PostgreSQL expose cet etat via `pg_stat_activity`/`PQtransactionStatus`,
     * mais PDO ne le remonte pas directement. On sonde donc avec une requete
     * triviale : si elle leve `25P02`, la transaction est perdue. Le sondage
     * lui-meme est sans effet de bord (un `SELECT 1` dans une transaction
     * saine ne change rien) et n'est fait que sur PostgreSQL.
     */
    private function transactionIsAborted(): bool
    {
        if (! $this->isPostgres()) {
            return false;
        }

        try {
            DB::select('SELECT 1');

            return false;
        } catch (QueryException $e) {
            // 25P02 = in_failed_sql_transaction. Tout autre code (connexion
            // perdue, etc.) n'est pas notre propos : on laisse l'appelant
            // echouer comme avant plutot que d'avaler silencieusement.
            return str_contains($e->getMessage(), '25P02');
        }
    }

    /**
     * Exécute une closure dans le contexte d'un tenant, puis restaure.
     *
     * @template T
     *
     * @param  Closure(): T  $cb
     * @return T
     */
    public function withinTenant(Company $company, Closure $cb): mixed
    {
        $oldPath = 'public';
        $oldCompany = app()->bound('current_company') ? app('current_company') : null;

        if ($this->isPostgres()) {
            $oldPath = $this->currentSearchPath();
        }

        try {
            $this->setTenant($company);

            return $cb();
        } finally {
            if ($this->isPostgres()) {
                try {
                    $this->applySearchPath($oldPath);
                } catch (QueryException $exception) {
                    // Même garde que resetToPrevious() et withinSearchPath() :
                    // après une requête en échec, PostgreSQL rejette TOUTE
                    // instruction de la transaction courante (25P02). Sans ce
                    // garde, le `SET search_path` de nettoyage REMPLAÇAIT
                    // l'exception d'origine — un `23502` (NOT NULL) devenait un
                    // `25P02` illisible, masquant la vraie cause. La transaction
                    // est déjà morte : le scope amont (test/teardown) la
                    // rollbackera. On ne relance donc que les autres erreurs.
                    if ($exception->getCode() !== '25P02') {
                        throw $exception;
                    }
                }
            }

            $this->restoreCompanyContext($oldCompany);
            $this->previousCompany = null;
        }
    }

    /**
     * Exécute une closure sous un `search_path` PostgreSQL explicite, puis
     * restaure systématiquement le précédent (try/finally) — BOS-019 (#8204).
     *
     * C'est l'API UNIQUE de bascule « brute » de search_path, pour les
     * traitements qui ne changent PAS le contexte tenant (`current_company`) :
     * surfaces publiques (kiosk), vues portefeuille plateforme, sondes. Tout
     * `SET search_path` manuel hors de cette classe est un motif de refus en
     * revue (filet de sécurité : `EnsureKioskSearchPathReset`, #3368).
     *
     * Pour une bascule de tenant complète (company + search_path), utiliser
     * `withinTenant()`.
     *
     * @template T
     *
     * @param  Closure(): T  $cb
     * @return T
     */
    public function withinSearchPath(string $searchPath, Closure $cb): mixed
    {
        if (! $this->isPostgres()) {
            return $cb();
        }

        $previous = $this->currentSearchPath();
        $this->applySearchPath($this->assertSafeSearchPath($searchPath));

        try {
            return $cb();
        } finally {
            try {
                $this->applySearchPath($previous);
            } catch (QueryException $exception) {
                // Même garde que resetToPrevious() : ne pas laisser un 25P02 de
                // nettoyage masquer l'exception d'origine — la transaction est
                // déjà morte et sera rollbackée par le scope amont.
                if ($exception->getCode() !== '25P02') {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Retourne la company actuellement active, ou null si aucun contexte tenant.
     */
    public function current(): ?Company
    {
        return app()->bound('current_company') ? app('current_company') : null;
    }

    /**
     * Retourne true si un contexte tenant est actif.
     */
    public function hasTenant(): bool
    {
        return app()->bound('current_company') && (app('current_company') instanceof Company);
    }

    /**
     * Désactive le contexte tenant (sans restaurer).
     * Utile dans les artisan commands / tests.
     */
    public function clearTenant(): void
    {
        if ($this->isPostgres()) {
            $this->applySearchPath('public');
        }

        app()->forgetInstance('current_company');

        // #9889 — effacer le contexte applicatif sans effacer la variable de
        // session laisserait RLS ouvert sur le tenant precedent.
        $this->syncCompanySetting(null);
    }

    // ── Helpers internes ──────────────────────────────────────────────────────

    private function restoreCompanyContext(?Company $company): void
    {
        if ($company instanceof Company) {
            app()->instance('current_company', $company);
        } else {
            app()->forgetInstance('current_company');
        }

        // #9889 — la variable de session suit le contexte applicatif : la
        // restaurer ici evite qu'un `withinTenant()` imbrique laisse le tenant
        // interne actif pour le code appelant.
        $this->syncCompanySetting($company);
    }

    private function isPostgres(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }

    /**
     * Applique un `search_path` de façon PARAMÉTRÉE (#10137).
     *
     * `set_config('search_path', ?, false)` ne peut pas être interprété comme
     * du SQL : le nom de schéma est une valeur, pas un fragment de requête.
     * `false` = portée session (les politiques RLS doivent survivre au commit).
     */
    private function applySearchPath(string $searchPath): void
    {
        DB::statement("SELECT set_config('search_path', ?, false)", [$searchPath]);
    }

    /**
     * Validation fail-closed d'une chaîne search_path : identifiants
     * PostgreSQL simples, guillemets et virgules uniquement — jamais
     * d'interpolation libre dans un `SET search_path` (BOS-019).
     *
     * #10137 — la validation d'un nom de schéma est centralisée dans
     * `App\Support\SchemaName` ; cette méthode ne fait plus que vérifier la
     * forme d'une liste `search_path` complète (noms + guillemets + virgules).
     */
    private function assertSafeSearchPath(string $searchPath): string
    {
        if (preg_match('/^[a-zA-Z0-9_",\s]+$/', $searchPath) !== 1) {
            throw new \InvalidArgumentException('search_path invalide : caractères non autorisés');
        }

        return $searchPath;
    }

    private function currentSearchPath(): string
    {
        /** @var object{search_path: string}|null $row */
        $row = DB::selectOne('SHOW search_path');

        return $row->search_path ?? 'public';
    }
}
