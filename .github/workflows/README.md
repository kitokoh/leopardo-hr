# CI/CD Workflows — Leopardo HR

## Cartographie des workflows

### 🔁 Composite actions partagées (`.github/actions/`)
Ces actions composites remplacent les anciens workflows reutilisables `_setup-php.yml`
et `_setup-flutter.yml` (supprimés, voir `CHANGELOG.md` v4.23.4). Elles sont appelées
depuis les steps des workflows ci-dessous, pas declenchees directement.

| Action | Rôle |
|---|---|
| `.github/actions/setup-backend-db` | PHP + Composer + bootstrap migrations multi-tenant (public + shared_tenants) contre postgres/redis |
| `.github/actions/setup-flutter-android` | Java 17 + Flutter pour les builds Android (utilisee par `mobile-apps-ci.yml`, `mobile-distribute.yml`, `mobile-distribute-main.yml`) |

---

### 🛡 Gardes anti-régression du job Hygiene Guards (`architecture-check.yml`)

| Garde | Détecte | Issue |
|---|---|---|
| `check-public-routes.sh` | Route publique canonique perdue dans `route:list` (controller non routé) | #5519 |
| `check-duplicate-use-imports.sh` | Double `use` / alias `as` dupliqué dans `routes/**` + `Providers/**` | #5519 |
| `check-providers-syntax.sh` | `*ServiceProvider.php` avec erreur de syntaxe (`php -l`) | #5519 |

---

### ✅ Workflows principaux (déclenchés sur PR/push)

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `tests.yml` | PR → main + push (api/**, front/admin-dashboard/**) | Tests backend (PHPUnit/Pest, sécurité, qualité, gouvernance) — aucun job front/mobile |
| `coverage-gate.yml` | PR + merge_group (required check — filtre `paths` retiré, PA2-OPS-003) | Seuil de couverture PHP (65 %) |
| `backend-jobs-ci.yml` | PR → Jobs/Listeners | Tests des Jobs/Queues Laravel |
| `web-ci.yml` | PR → front/admin-dashboard | Lint + test + E2E Vue.js |
| `web-marketing-ci.yml` | PR → front/web | Lint + test + E2E Next.js |
| `mobile-apps-ci.yml` | PR → `front/mobile_apps/**`, setup Android/Flutter ou `MobileExperienceService` | Build + lint + tests Flutter (3 matrices : 22 packages analysés, 21 apps `Build Debug` avec 4 builds Android simultanés, 9 apps `Build Web`); cache Gradle exact par app |
| `mobile-smoke.yml` | PR → DTO/routes API partagés | Build APK `leopardo_employee` pour les changements API qui ne lancent pas la matrice mobile; cache Gradle exact, retry réservé aux HTTP 429 |
| `architecture-check.yml` | PR → api | Vérifie les règles d'architecture DDD |
| `openapi-ci.yml` | PR → openapi | Validation spec OpenAPI + preuve de génération miroir/SDK (#7654 : artefacts non committés) |
| `repo-hygiene-guard.yml` | PR/push main | Refuse le retour des artefacts générés committés (#7654) |
| `codeql.yml` | Hebdomadaire + PR | Analyse de sécurité CodeQL |
| `secret-scan.yml` | Push | Détection de secrets commités |
| *(Dependabot)* | Automatique | Config `.github/dependabot.yml` — pas un workflow |

---

### 🚀 Workflows de déploiement

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `deploy-main.yml` | Push → main (gate seulement) + `workflow_dispatch` (livraison) | Vérifie CI sur le SHA; seul un lancement manuel après validation déclenche le déploiement dev/test sur Render (hooks **fan-out #8659** : stacks configurées — voir `docs/ops/DEV_STACK_ROTATION.md`) |
| `dev-keepalive.yml` | Cron fenêtré (06–23 UTC) + push (≤ 1/h) + manuel | Keepalive **quota-aware** de la stack dev active (#8659 — le ping 24/7 a suspendu la stack « a » le 2026-09-20) + **watchdog de bascule automatique** (3 sondes KO → switch si une stack `ready`, cooldown 24 h, issue `[dev-switch]`) |
| `dev-stack-switch.yml` | Manuel + `workflow_call` | Bascule du tier dev vers une stack du registre `deploy/dev-stacks.json` (jamais vers une stack malade ; reseed one-shot optionnel ; rapport d'issue) |
| `deploy-prod.yml` | Push d'un tag `vX.Y.Z` sur HEAD de `main` (API seule) + `workflow_dispatch` (cible choisie) | API Laravel + PostgreSQL/Redis/worker/scheduler sur VDS Ubuntu; fronts web, dashboard et vitrines sur Cloudflare Pages/Workers — voir `docs/ops/PRODUCTION_VPS_CLOUDFLARE.md` |
| `deploy-staging.yml` | **Supprimé** (#7846) | Workflow mort supprimé le 2026-09-20 : aucun staging n'a jamais existé (#7256/#1485), le déclenchement sur push produisait des runs verts qui ne déployaient rien, puis plus aucun run depuis le passage en dispatch-only (2026-09-13). À recréer depuis l'historique git (`git log -- .github/workflows/deploy-staging.yml`) quand un environnement staging sera provisionné |
| `e2e-staging.yml` | **Manuel** (dispatch) — #7846 | Smoke Playwright contre la **prod** (nom de fichier historique ; contenu : `E2E - Playwright Prod Smoke`). Le déclencheur `workflow_run` post-deploy est désactivé (#7846) : il martelait la prod free-tier à chaque push main faute de staging réel |
| `mobile-distribute.yml` | Manuel + tags | Distribution APK/IPA |
| `release.yml` | Tags v*.*.* | Création de release GitHub |

---

### 🔍 Workflows de qualité / observabilité

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `phpstan-baseline.yml` | Manuel | Régénère phpstan-baseline.neon |
| `lighthouse.yml` | PR/push → front/web + hebdomadaire | Audit Lighthouse (perf, a11y, SEO) + budget d'assets (`front/web/budget.json`), non bloquant (PA2-QA-008) |
| `owasp-zap.yml` | Manuel + `workflow_run` de « Deploy - Leopardo » | Scan OWASP ZAP (sécurité API) |
| `k6-load-smoke.yml` | Manuel | Load test k6 |
| `i18n-enterprise.yml` | PR → shared/i18n | Validation et sync traductions |
| `database-backup.yml` | Schedule | Backup PostgreSQL |
| `post-merge-conventions-audit.yml` | Push → main | Audit non bloquant CHANGELOG/openapi.yaml/i18n après chaque merge (CONVENTIONS.md §4.3/§7) |
| `fix-feat-ratio-report.yml` | Schedule (lundi 07:00 UTC) + manuel | Rapport hebdomadaire du ratio fix/feat, KPI gouvernance (issue #5634) |

---

### 🛠️ Workflows de maintenance

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `fix-composer-lock.yml` | Manuel | Régénère composer.lock |

---

### 🔖 Gouvernance PR/issue

Le processus interne multi-agents issu de `docs/PLAN_ACTION2` (issue #1731) est clos depuis le
2026-07-26 — la gestion de projet active passe exclusivement par **GitHub Issues et GitHub
Projects** (le dossier racine `docs/PLAN_ACTION2/` a été supprimé le 2026-09-20, #7843 — archive :
`docs/archive/PLAN_ACTION2/`). Les 4 workflows `plan-action2-*.yml` qui existaient encore ont
été nettoyés (2026-08-29) : ce qui restait spécifique au backlog PA2-* (collision de claim
multi-agent, signalement d'ID PA2-*, rapport de backlog, sync GitHub Projects) a été supprimé ;
ce qui était déjà une règle générale (indépendante de PLAN_ACTION2) a été renommé et conservé
ci-dessous.

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `pr-issue-guard.yml` | PR du dépôt (opened/edited/synchronize) — sauté sur fork | Anti-doublon « une issue = une PR » (#5442) + exige que chaque PR référence une issue qu'elle ferme (PA2-OPS-008, **bloquant**, rappelé dans `PULL_REQUEST_TEMPLATE.md`) |

---

### Workflows smoke (Manuel)

| Fichier | Rôle |
|---|---|
| `launch-api-profile-smoke.yml` | Smoke test API profil prod |
| `launch-observability-smoke.yml` | Health check toutes les URLs prod |

---

---

### 📋 Autres workflows (liste exhaustive — audit Vague 3 #6606)

| Fichier | Déclencheur | Rôle |
|---|---|---|
| `accounting-ci.yml` | PR → api (Accounting) | Tests + qualité du BC Accounting |
| `actionlint.yml` | PR/push | Valide les workflows (actionlint + shellcheck) — check requis |
| `admin-pages-deploy-guard.yml` | PR/push → admin | Garde déploiement Cloudflare Pages admin |
| `bc-batch-branch-protocol.yml` | PR bc/* | Vérifie le protocole de branche par lot BC |
| `branch-hygiene.yml` | PR/push | Hygiène des branches (noms, markers) |
| `branch-protection-guard.yml` | Schedule (quotidien) + PR → main | Vérifie la cohérence de la protection de branche (fail-loud si `BRANCH_PROTECTION_TOKEN` absent — #7270) |
| `ci-observability.yml` | Schedule (horaire — #7846) + manuel | Observabilité des runs CI |
| `ci-secrets-doc-guard.yml` | PR/push → `.github/workflows/**`, `docs/CI_CD_SECRETS.md` | Parité doc/secrets : échoue si un `secrets.*`/`vars.*` d'un workflow n'est pas documenté (issue #7271) |
| `cleanup-orphan-runs.yml` | Schedule + PR close | Annule les runs orphelins (cf. `dev-hub/tools/cancel-orphan-runs.sh`) |
| `country-catalog-check.yml` | PR → api | Garde catalogue pays (double du check dans `architecture-check.yml`) |
| `crm-branch-protocol.yml` | PR bc/crm* | Protocole de branche du BC CRM |
| `deploy-admin-dashboard.yml` | Push → main (chemin DEV — projet `leo-admin`, compte Cloudflare dev) | Déploie l'admin dashboard sur Cloudflare Pages ; la PROD (projet `leo-admin-prod`) passe par `deploy-prod.yml` (tag) |
| `e2e-isolated.yml` | PR → web/admin | E2E isolés (sandbox) |
| `edge-ci.yml` | PR → edge/** | Tests bridge Edge (Caddy/supervisord/install) |
| `pages-deploy.yml` | Push → main + manuel | Déploiement GitHub Pages (`site/gh-pages`) |
| `fix-feat-ratio-guard.yml` | PR → main | Ratio fix/feat (signal fort, non requis) |
| `issue-governance-guard.yml` | Issues | Garde de gouvernance des issues |
| `kiosk-ci.yml` | PR → front/zkteco-kiosk | Lint + tests kiosk (JS + Python) |
| `merge-health-ci.yml` | PR → main | Santé des merges |
| `merge-quota-guard.yml` | PR → main | Quota de merges quotidiens |
| `mobile-distribute-main.yml` | Push → main | Distribution Android/iOS sur push main |
| `onboarding-smoke.yml` | PR/push | Smoke d'onboarding (bootstrap) |
| `payroll-ci.yml` | PR → api (Payroll) | Tests + qualité du BC Payroll |
| `queue-supervision.yml` | Schedule | Supervision des files (sonde HTTP `/api/v1/health`, sans credentials — #7694) |
| `secret-history-scan.yml` | Schedule | Scan d'historique git pour secrets |
| `web-offline-ci.yml` | PR → front/web-offline | Lint + test + build PWA offline + manifest |

## Règles de contribution CI

1. **Ne pas dupliquer la config PHP/Flutter** — utiliser les composite actions `.github/actions/setup-backend-db` et `.github/actions/setup-flutter-android`
2. **Nommer clairement** : `<scope>-<action>.yml` (exemples : `api-lint.yml`, `mobile-test.yml` — ces fichiers n'existent pas, ce sont des modèles)
3. **path filters** obligatoires sur les PRs pour éviter de déclencher tout sur chaque push
4. **`concurrency`** obligatoire avec `cancel-in-progress: ${{ github.event_name == 'pull_request' }}` — sur `main`, un push ne doit jamais annuler le run du commit précédent (sinon CodeQL/scans n'uploadent jamais leurs résultats pendant les vagues de merges — issues #2131, #3532)
5. **`FORCE_JAVASCRIPT_ACTIONS_TO_NODE24: true`** requis sur tous les workflows actifs
