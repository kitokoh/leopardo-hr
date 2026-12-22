# Architecture — Leopardo

> Ce document est la référence d'onboarding pour la structure du monorepo.

## Vue d'ensemble

Leopardo est un monorepo multi-stack couvrant :

```
leopardo-hr/
├── api/                    # Backend Laravel (PHP 8.4) — monolithe modulaire DDD
├── front/
│   ├── web/                # Next.js — app parapluie + workspaces de marques et Verinox
│   ├── dashboard/          # Next.js — espace authentifié des entreprises clientes
│   ├── web-offline/        # Next.js — PWA offline-first pour le bridge Edge
│   ├── admin-dashboard/    # Vue.js 3 — administration de la plateforme Leopardo
│   ├── mobile_apps/        # Flutter — apps clientes, opérateur et packages partagés
│   └── zkteco-kiosk/       # Kiosque HTML/JS pour pointage biométrique
├── edge/                   # Bridge on-prem ZKTeco <-> cloud (Caddy, supervisord, install.sh)
├── shared/
│   ├── i18n/               # Traductions partagées (fr, en, ar, tr)
│   └── mediaForMarketing/  # Assets marketing bruts
├── dev-hub/                # Outils/SDK/scripts pour développeurs et intégrateurs externes (inclut dev-hub/openapi/v1.yaml, miroir généré localement depuis api/openapi.yaml — source canonique — par dev-hub/tools/generate-openapi-sdk.mjs via `make openapi-sync`, NON versionné (gitignoré depuis #7654) ; et dev-hub/mcp-server, serveur MCP externe — pont hybride sur le contrat d'outil A3, ADR-0019 option 3, EPIC #9739)
├── docs/                   # Documentation technique et stratégique
├── scripts/                # Scripts utilitaires racine (bootstrap, capture screenshots, cleanup)
├── postman/                # Collection Postman de l'API
├── examples/               # Exemples d'usage du SDK
├── assets/              # Visuels marketing/README en archive (Git LFS — voir assets/README.md)
├── site/                   # (statique GitHub Pages versionné dans main — site/gh-pages, cf. pages-deploy.yml)
└── .github/workflows/      # 89 pipelines CI/CD (mesuré 2026-12-01 — cartographie dans .github/workflows/README.md)
```

> Pour choisir un espace, lire la section [Frontières frontend dans le monorepo](#frontend-boundaries-in-the-monorepo).

> Cet arbre doit rester synchronisé avec la structure réelle du repo. En cas de doute, vérifier avec `find . -maxdepth 2 -not -path '*/node_modules/*'`.

## Frontend boundaries in the monorepo

Chaque application garde son audience, ses routes, son build et sa session. Les
workspaces sous `front/web/` ne sont pas des sous-dossiers interchangeables.

| Audience | Workspace web | CI | Déploiement web |
|---|---|---|---|
| Clients restaurant | `front/web/restaurant-app/` | `surface-apps-ci.yml` | projet Vercel restaurant |
| Clients commerce de détail | `front/web/retail-app/` | `surface-apps-ci.yml` | projet Vercel retail |
| Clients hôtellerie | `front/web/hospitality-app/` | `surface-apps-ci.yml` | projet Vercel hospitality |
| Clients commerce interentreprises | `front/web/trade-app/` | `surface-apps-ci.yml` | projet Vercel trade |
| Voyageurs | `front/web/travel-app/` | `surface-apps-ci.yml` | projet Vercel travel |
| Clients pharmacie | `front/web/pharmacy-app/` | `surface-apps-ci.yml` | projet Vercel pharmacy |
| Clients mobilité et chauffeurs | `front/web/vtc-app/` | `surface-apps-ci.yml` | projet Vercel vtc |
| Candidats | `front/web/careers-app/` | `surface-apps-ci.yml` | projet Vercel careers |
| Visiteurs Verinox | `front/web/verinox-app/` | `verinox-web.yml` | projet Vercel géré par projet |
| Clients Verinox | `front/web/verinox-console-app/` | `verinox-web.yml` | projet Vercel géré par projet |
| Opérations Verinox | `front/web/verinox-admin-app/` | `verinox-web.yml` | projet Vercel géré par projet |

Les espaces web authentifiés Leopardo restent dans `front/dashboard/` pour les
entreprises clientes et `front/admin-dashboard/` pour les opérateurs plateforme.
Leurs apps mobiles se trouvent sous `front/mobile_apps/`, notamment
`leopardo_platform_admin/`, `verinox_customer/` et `verinox_admin/`; les
parcours grand public Leopardo sont dans `leopardo_public/`.
Le `dev-hub/governance/frontend-workspace-registry.json` est la source machine
pour les chemins, noms npm, propriétaires, workflows CI, configurations et
exceptions d'import.

`front/web/src/` est l'application parapluie historique; ce n'est pas une
bibliothèque publiée. Les huit workspaces de marques gardent des routes,
constructions et projets de déploiement séparés, mais importent encore quelques
modules de cette app via une liste d'exceptions transitoires enregistrée par
workspace. Cette liste est contrôlée par la CI; elle ne doit pas s'élargir sans
mise à jour explicite du registre et migration vers un package partagé quand
son contrat sera stabilisé. Les trois workspaces Verinox importent leur propre
`src/` et n'ont pas d'exception vers l'app parapluie. Leurs cookies et sessions
restent séparés par origine.

Un workspace ne peut pas importer le `src/`, les routes, les sessions ou les
adaptateurs privés d'un autre workspace. Le code réellement commun ajouté va
dans un package explicite avec API et propriétaire. Le navigateur utilise le
BFF de sa surface; secrets, décisions d'autorisation et accès aux données
restent côté serveur.
Chaque changement doit vérifier le workspace touché par typecheck, build et
smoke, puis son workflow propre; le build parapluie ne prouve pas les autres.
Ajouter ou retirer une surface oblige à actualiser propriétaires, carte et
filtres CI/déploiement.

`api/` reste le backend Laravel modulaire partagé. Les règles produit Verinox
appartiennent à `api/app/Modules/VerinoxCommerce/`; identité, permissions,
tenancy Leopardo, facturation, paiements et connecteurs restent dans leurs
modules propriétaires, appelés par contrats. `api/openapi.yaml` est le contrat
externe; les fronts ne lisent pas les tables des modules. Une API ou base Verinox distincte
ne se justifie qu'après preuve d'un besoin d'isolation ou de résidence des
données, d'exploitation et de versions indépendantes, ou de charge impossible
à servir dans ce module.

Les commandes de lancement de chaque workspace et la checklist de changement
sont dans [front/web/README.md](front/web/README.md) et
[front/web/AGENTS.md](front/web/AGENTS.md).

## Backend — Domain-Driven Design

Le backend suit une **architecture modulaire DDD** avec deux couches en cours d'unification :

### Modules DDD (cible — `api/app/Modules/`)
Chaque module respecte la structure :
```
Modules/<Name>/
├── Application/
│   ├── Actions/        # Cas d'usage (Command pattern)
│   └── DTOs/           # Objets de transfert internes
├── Domain/
│   ├── Models/         # Entités Eloquent de domaine
│   ├── Exceptions/     # Exceptions métier
│   └── Contracts/      # Interfaces de domaine
├── Infrastructure/
│   └── Services/       # Implémentations, intégrations externes
├── Interfaces/
│   └── Api/V1/         # Controllers + Requests + Resources
└── Providers/          # ServiceProvider du module
```


Modules actifs (46, sous `api/app/Modules/`) : `Absence`, `Accounting`, `Attendance`, `Billing`, `Branding`, `Cabinet`, `Cameras`, `Catalog`, `Communication`, `Connectors`, `CRM`, `Delivery`, `EdgeSync`, `EduManager`, `Events`, `Expense`, `FarmOs`, `Fleet`, `FuelStation`, `Fundraising`, `Geo`, `HealthManager`, `HospitalityManager`, `HR`, `Library`, `Marketing`, `Notification`, `Onboarding`, `Pages`, `Paiements`, `Payroll`, `Pharmacy`, `Planning`, `Platform`, `Production`, `Recruitment`, `Restaurant`, `RestaurantManager`, `Retail`, `Salon`, `SearchIntelligence`, `Showcase`, `Trade`, `TravelAgency`, `VerinoxCommerce`, `Vtc` (ordre alphabétique, vérifié `ls api/app/Modules`) + socle transversal `Core/Auth`, `Core/Tenant`, `Core/Feature` (sous `api/app/Core/`, qui contient aussi `AI`, `Http`, `Notifications`, `Privacy`, `Seed`, `Solutions`).

> Décompte vérifié via `ls api/app/Modules | wc -l`. Voir `docs/ARCHITECTURE_STATUS.md` pour l'état couche-par-couche (Domain/Application/Infrastructure/Interfaces/Providers/Tests) de chaque module.

### Règle de contribution backend
> **Tout nouveau code métier va dans `api/app/Modules/`.**
> `api/app/Http/Controllers/Api/V1/` a été intégralement supprimé (90 controllers legacy, PR #824, 2026-07-01). `api/app/Services/` a été **intégralement supprimé** (2026-08-11, #1728) : les 17 derniers shims backward-compat ont été retirés, tous les consommateurs référencent les canoniques (`App\Core\…` / `App\Modules\…`). Voir `api/ARCHITECTURE.md` pour le détail exact.
> `api/app/Models/` a été supprimé (migration DDD terminée) — tout nouveau modèle va dans le module DDD concerné sous `api/app/Modules/<Name>/Domain/Models/`.
> Voir `api/ARCHITECTURE.md` pour la liste complète et les TODOs restants.

### Code partagé transversal (`api/app/Shared/`)

Les éléments utilisés par plusieurs modules vivent dans `api/app/Shared/` :

```
app/Shared/
├── DTOs/
│   └── PaginationDTO.php          # DTO pagination générique
├── Traits/
│   ├── BelongsToCompany.php       # Scope tenant + auto-fill company_id
│   └── Auditable.php              # Journalisation création/modification/suppression
├── Attributes/
│   ├── ApiFeature.php             # Métadonnées de feature API
│   ├── RequiresPermission.php     # Permission requise sur une méthode
│   └── MobileCompatible.php       # Compatibilité mobile min/max version
├── Enums/
│   └── ApiError.php               # Codes d'erreur API standardisés
└── Exceptions/
    └── DomainException.php        # Exception métier de base
```

> Les `app/Traits/`, `app/Attributes/` et `app/Enums/` ont été supprimés (voir la section « Migration class aliases » ci-dessous). Ne pas y écrire de nouveau code.

### Gestion des tenants (`app/Core/Tenant/`)

```
app/Core/Tenant/
└── TenantManager.php          # Singleton — activer/désactiver le contexte company
```

| Méthode | Rôle |
|---------|------|
| `setTenant(Company)` | Active le tenant, met à jour PostgreSQL `search_path` |
| `resetToPrevious()` | Restaure le contexte précédent |
| `withinTenant(Company, Closure)` | Exécute une callback dans un contexte isolé |
| `current()` | Retourne la company active ou null |
| `hasTenant()` | True si un tenant est actif |
| `clearTenant()` | Réinitialise sans restaurer (utile tests/artisan) |

> L'alias `App\Services\TenantManager` a été supprimé (#1494/#1728). Injecter `App\Core\Tenant\TenantManager` dans le nouveau code.

### Migration class aliases — état au 2026-09-05 (vérifié)

`app/Models/`, `app/DTOs/`, `app/Traits/`, `app/Attributes/`, `app/Enums/`,
`app/Services/`, `app/Http/Controllers/Api/V1/` et `app/Http/Requests/` sont
**intégralement supprimés** — aucun shim restant. Vérifié le 2026-09-05 :
0 référence `use App\Traits\`, `App\Attributes\`, `App\Enums\`, `App\Models\`,
`App\Services\`, `App\DTOs\` ou `App\Http\Controllers\Api\V1\` dans `app/`,
`tests/` et `routes/`. Les canoniques vivent dans `app/Shared/` et dans les
modules DDD (`App\Modules\<Nom>\...`). Tout nouveau code va directement au canonique.

## Mobile — Flutter

- `leopardo_core` est le package fondation partagé par toutes les apps.
- `leopardo_employee`, `leopardo_manager` et `leopardo_hr` utilisent le pattern **Feature-first** avec `data/`, `providers/`, `screens/`.
- Apps présentes dans le dépôt : la **source unique** est `melos.yaml` (21 packages au 2026-12-01), qui déclare les apps métier (`leopardo_employee`, `leopardo_manager`, `leopardo_hr`, `leopardo_marketing`, `leopardo_accounting`, `leopardo_cameras`, `leopardo_platform_admin`, `leopardo_travel_agent`, `leopardo_pos_restaurant`, `leopardo_pos_retail`, `leopardo_public`), le moteur partagé `leopardo_surface` et les huit apps grand public dédiées par verticale (`leopardo_restaurant_app`, `leopardo_retail_app`, `leopardo_hospitality_app`, `leopardo_trade_app`, `leopardo_travel_app`, `leopardo_pharmacy_app`, `leopardo_mobility_app`, `leopardo_careers_app`), plus `leopardo_core`. Ne pas recopier ce nombre dans un document : il est mesuré depuis `melos.yaml`. Le mobile historique (`front/mobile/`) a été retiré du dépôt.

## i18n

Les traductions vivent dans `shared/i18n/locales/{fr,en,ar,tr}.json`.
Des scripts de synchronisation (`shared/i18n/sync/`) propagent les clés vers le backend Laravel (`api/lang/`) et le mobile (`.arb`).

## CI/CD

Voir `.github/workflows/` et `docs/architecture/ARCHITECTURE_CICD.md`.

Les pipelines principaux :
- `tests.yml` — tests backend PHPUnit/Pest + lint/build `front/admin-dashboard`
- `web-ci.yml` — lint + build `front/admin-dashboard` (Vue.js/Vite, dashboard plateforme)
- `web-marketing-ci.yml` — lint + build `front/web` (Next.js, vitrine publique)
- `mobile-apps-ci.yml` — build Flutter (`front/mobile_apps/*`)
- `deploy-main.yml` — déploiement production

## Infrastructure & résilience (0 €)

> Décisions 2026-08-21 (#5204/#5205/#5206/#5207) — fournisseurs : Upstash (Redis),
> Neon (PostgreSQL), GitHub Actions (worker de secours), Render/Vercel/Cloudflare Pages (hosting).

- **Queue** : driver `database` (table `jobs` en PostgreSQL) — zéro quota. Consommateur :
  le worker en arrière-plan du conteneur web Render. Le drain de secours GitHub Actions a été
  **supprimé** (#7694 — il injectait les credentials DB de prod dans des runners CI toutes les
  5 min) ; la supervision (`queue-supervision.yml`) est une sonde HTTP sans credentials.
- **Cache / Session** : commande `infra:probe-availability` (ping Redis) exécutée par
  `api/docker-entrypoint.sh` **avant** `config:cache` → `redis` si Upstash répond, sinon `file`
  (fallback sans quota). Retour automatique sur Redis au redéploiement.
- **Emails** : transport Mailgun HTTP API (port 443) — l'egress Render bloque le SMTP sortant
  (#5139). En sandbox, livraison limitée aux destinataires whitelistés (phase pilote) ; passage
  prévu sur Resend (natif Laravel, 3 000/mois gratuits) à l'achat du domaine.
- **Domaine** : `leopardo-rh.com` non acheté (état assumé) — URLs gratuites officielles :
  `docs/ops/DEPLOYMENT_URLS.md`.

## Conventions

Voir `CONVENTIONS.md` pour les règles de nommage, commits, branches et PR.

## Résolveur unique des règles pays (MULTI-PAYS #1868)

Le point d'entrée UNIQUE pour résoudre les règles de paie d'un pays est
`App\Modules\Payroll\Infrastructure\Services\CountryRulesResolver`
(registre pays → `CountryRulesInterface` construit par
`CountryRulesResolver::defaultRulesMap()`, y compris les zones CEMAC et
CEDEAO éclatées par État membre).

- `resolve(code, ?companyId, ?asOf)` applique les scopes entreprise
  (`forCompany`) et période d'effet (`asOf`) ; un pays inconnu lève
  `UnsupportedCountryRulesException` (422) — **aucun fallback silencieux
  vers DZ ou une autre juridiction** ; une incohérence de contexte
  (`countryCode()` ≠ code demandé) lève
  `CountryRulesContextMismatchException`.
- `PayrollCalculator` délègue sa résolution au résolveur
  (`getRules()` + `rulesResolver()`).
- Interdit : tables de taux locales dans les contrôleurs/services
  (`COUNTRY_RATES`/`CEMAC_RATES`/fallbacks `?? new AlgeriaPayrollRules`).
