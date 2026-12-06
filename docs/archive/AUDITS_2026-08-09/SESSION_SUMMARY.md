# Session d'audit du 2026-08-09 — synthèse consolidée

> **Document d'archive.** Les cinq rapports de cette session
> (`AUDIT_2026-08-09_passe3`, `AUDIT_NEO_2026-08-09`, `_passe2`, `_passe4`,
> `AUDIT_SESSION_2026-08-09_passe5`) ont été fusionnés ici le 2026-12-06 pour
> respecter le budget documentaire (#9981). Aucun de ces rapports n'était
> référencé par du code ; les constats techniques qu'ils portaient seuls sont
> conservés ci-dessous.

## 1. État de la CI sur `main` à l'issue de la session

- CI globale verte sur les runs récents de `main` (E2E Playwright staging,
  OWASP ZAP, Deploy).
- **Onboarding Smoke** corrigé : `php artisan serve` ne recharge pas `.env`
  après `key:generate` (Dotenv immutable) ; `.env.example` portait des valeurs
  invalides. Correctifs : alignement sur docker-compose, redémarrage explicite
  du conteneur `api`, sonde health plus tolérante, garde
  `check-env-example-safety.sh` (#1605).
- **Suite backend** passée au vert sur le vrai schéma : 58 échecs Feature levés
  (PR #1611) — tests Absences conformes au schéma réel, gardes search_path
  retirées de `PayrollCycleService`.
- **Gates qualité** : PHPStan strict, PHPStan modules, Pint, ESLint+TypeScript,
  Module Structure Validator, actionlint — verts.

## 2. Bugs réels corrigés en session

1. **`ExpenseClaimResource` exposait `amount`** (champ fantôme, toujours null)
   au lieu de `total_amount`.
2. **`PayrollCycleService` — gardes `Schema::hasTable/hasColumn` dépendantes du
   search_path** : `current_schema()` vaut `shared_tenants` alors que les tables
   vivent dans `public` → heures supplémentaires toujours à 0, colonnes du
   mobile-summary vides. Corrigé par des helpers bi-schéma (bug B6, #1606).
3. **Signature de consentement paie (PA2-PAY-016)** : hash calculé sur `now()`
   (millisecondes) alors que `confirmed_at` est `timestamp(0)` → PostgreSQL
   arrondit → **signature invérifiable après lecture**. Hash désormais calculé
   sur la valeur persistée + canonicalisation UTC.
4. **Timezone de session PostgreSQL** : comparaisons `created_at >= Carbon`
   dépendantes du fuseau de l'hôte (CI en UTC, local en −04) → binding ISO avec
   offset (#1597).
5. **`.env.example` cassait le boot onboarding** : `REDIS_URL` sur un hôte
   factice faisait échouer `getaddrinfo` sur toute requête (500),
   `AUTH_MODEL=Employee::class` (chaîne inutilisable), `LOG_PAPERTRAIL_HANDLER`
   en nom de classe (#1591/#1605).
6. **`Language::activeCodes()`** : un Redis indisponible faisait tomber l'API
   entière (SetLocale), y compris `/api/v1/health` — violation du contrat de la
   sonde. Repli direct sur la base en cas d'exception.

## 3. Dette technique encore valable

- Le job « Notify Result » échoue en cascade quand un autre check échoue ; il
  redevient vert avec la suite. Comportement voulu, à documenter.
- `php artisan serve` redémarre quand `.env` change (Laravel 12) : le health
  check doit tolérer la fenêtre de redémarrage (couvert par les retries).
- Migrations `public` : dépendance d'ordre au `search_path` — certaines font
  `SET search_path` sans restaurer. La CI pré-migre par phase
  (`DB_SEARCH_PATH=public` puis `shared_tenants`) ; conserver ce pattern.
- `.env.testing` est commité avec `DB_HOST=pgsql` (hostname Docker) : inoffensif
  en CI (phpunit.xml surcharge) mais trompeur en local.
