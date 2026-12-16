# Topologie de déploiement Render — dev vs prod

## Contexte

Historiquement, `render.yaml` déployait un unique groupe de services à
chaque push sur `main`, configuré avec `APP_ENV=production` et des clés de
paiement réelles (Stripe/Chargily). Il n'existait aucune séparation entre
un environnement de développement continu et une production stable : tout
merge sur `main` atteignait directement ce qui était nommé (et configuré
comme) la production, et les tags de version (`v4.24.0`, `v4.25.0`, ...)
ne déclenchaient qu'une création de changelog GitHub (`release.yml`),
jamais un déploiement.

Le domaine `leopardo-rh.com` n'étant pas encore acheté au moment de ce
chantier, aucun trafic client réel ne dépendait de cet environnement — ce
qui a permis de le requalifier sans opération de bascule à chaud.

## Nouvelle topologie

| Tier | Déclencheur | Fichier | Workflow | Surfaces | Coût |
|------|-------------|---------|----------|----------|------|
| **dev** (continu) | push sur `main` | `render.yaml` | `deploy-main.yml` | API Render `gestionemployerbackend` + web Vercel `leopardo` (intégration Git) + admin CF Pages `leo-admin` | Plan **free** (réalité API Render vérifiée 2026-09-19, #7648 — upgrade = décision billing #7649) |
| **prod** (stable) | **GitHub Release publiée** (tag `vX.Y.Z` poussé → `release.yml` crée la Release → `deploy-prod.yml` sur `release: published`) | `render.prod.yaml` | `deploy-prod.yml` | API Render `leopardo-prod` + Neon + web Vercel `leopardo-prod` + admin CF Pages `leo-admin-prod` | Phase 1 : tier gratuit (web + Key Value) + Neon Postgres |

> Le déclencheur « Release publiée » (au lieu du push de tag brut) rend la
> livraison prod visible dans l'UI GitHub (une Release = une livraison) et
> évite les doubles runs. Les jobs `deploy-web-prod` (Vercel) et
> `deploy-admin-prod` (Cloudflare Pages) s'exécutent APRÈS le job API : un
> frontend qui cible l'API prod n'est promu que si l'API prod est saine.
>
> ⚠️ **Sémantique du code déployé (limite API Render)** : `POST
> /services/{id}/deploys` déploie la HEAD de `main`, pas le commit du tag. Le
> gate `verify` exige donc **tag == HEAD de `main`** en déclenchement
> automatique ; en `workflow_dispatch` sur un tag plus ancien, un
> avertissement est émis (l'API recevra le code de main, les frontends le
> commit du tag). Toujours créer la Release sur le commit HEAD de `main`.
>
> **Migrations DB au boot (vérifié 2026-09-04)** : `Dockerfile.prod` pose
> `RUN_MIGRATIONS=true` ; `docker-entrypoint.sh` migre `public` puis
> `shared_tenants` au démarrage (bootstrap idempotent, retries 3×, verrou
> `--isolated`, catch-up course 42P07). Avant un tag sur schéma sensible :
> backup Neon (plan payant) puis healthcheck post-déploiement (déjà câblé).
>
> **Rollback** : API → rollback Render vers le deploy live précédent (HTTP
> 400/409 = warning : cible déjà live, non bloquant). Frontends (Vercel/CF
> Pages) : pas de rollback auto — un échec avant promote laisse l'ancien
> déploiement en place ; après promote, re-publier la Release précédente.

### ⚠️ Dérive constatée entre `render.yaml` (dev) et la config réelle

> ✅ **Corrigée le 2026-09-05 (PR #6831)** : `render.yaml` a été réécrit
> pour refléter la réalité (entrée Postgres `leopardo-db` supprimée,
> `DB_URL` sync: false, CACHE/SESSION `file` par défaut avec probe
> d'entrypoint, Redis branché dans le dashboard). Les constats ci-dessous
> sont conservés pour l'historique.

En vérifiant la config live du service dev (`gestionemployerBackend`,
workspace Render `africanovatech`) avant de répliquer son schéma en prod,
constat empirique (pas une supposition) :

- `render.yaml` déclarait un Postgres géré par Render (`databases:
  leopardo-db`) — **ce Postgres n'existe pas** dans le workspace dev
  (`GET /v1/postgres` → liste vide). La base réelle est `DB_URL` pointé
  manuellement vers **Neon** (projet `leopardorh`, host
  `...eu-west-2.aws.neon.tech`).
- `render.yaml` déclarait Redis (`CACHE_STORE=redis`, `SESSION_DRIVER=redis`,
  `fromDatabase: leopardo-redis`) — la config live utilisait en réalité
  `CACHE_STORE=file` et `SESSION_DRIVER=file` (pas de Redis actif),
  bien qu'une instance Key Value existe (`leopardoai`). Re-vérification
  2026-09-05 (healthcheck public) : le check `redis` répond `pong` sur le
  dev → un Redis est configuré côté dashboard (latence ~94 ms, type
  d'instance à confirmer — interne ou externe).

`render.yaml` (dev) n'avait pas été corrigé dans le chantier initial (hors
périmètre), laissant le fichier non fiable comme source de vérité ; c'est
désormais fait (PR #6831).

### Migrations au boot — hôte direct + search_path runtime (2026-09-06, issues #6916/#6924)

Deux correctifs d'`api/docker-entrypoint.sh` issus du pré-flight migrations
2026-09-06 (rattrapage dev/prod), à connaître avant d'ajouter toute migration
tenant :

1. **Hôte direct pour `artisan migrate` (#6916)** — les migrations du boot ne
   passent jamais par le pooler Neon en mode transaction : toute migration DDL
   y est abortée (`SQLSTATE 25P02`) → deploy `update_failed`. L'entrypoint
   utilise `DB_MIGRATE_URL` si posée, sinon dérive l'hôte direct de `DB_URL`
   en retirant le jeton `-pooler` (convention Neon). La prod (DB_URL hôte
   direct) et le local (DB_HOST/...) ne sont pas affectés. Le runtime
   applicatif, lui, **peut** rester sur le pooler (connexions courtes).
2. **Search_path des migrations tenant = `shared_tenants,public` (#6924)** —
   aligné sur le défaut runtime (`config/database.php`). Les `CREATE` restent
   dans `shared_tenants` (1er schéma) ; les `ALTER` résolvent les tables
   héritées placées **historiquement dans `public`**. Un search_path strict
   (`shared_tenants` seul) faisait échouer le boot en `SQLSTATE 42P01` dès
   qu'une migration tenant ALTÉRAIT une table héritée.

**Placement historique des tables billing** (inventaire constaté 2026-09-06) :
des tables de facturation (`invoices`, et voisines du périmètre BC-21) vivent
dans le schéma `public` sur les bases existantes alors que leurs migrations
sont dans `database/migrations/tenant/`. Conséquence pour toute migration
tenant future qui ALTÈRE une telle table : ne pas présumer du schéma — utiliser
les gardes `schemaTableExists()`/`schemaHasColumn()` (helpers #1613, résolution
via search_path) et des `ALTER ... DROP CONSTRAINT IF EXISTS` / `ADD CONSTRAINT`
non qualifiés ; le search_path `shared_tenants,public` de l'entrypoint (fix
#6924) résout la table où qu'elle soit. Ne jamais réintroduire de search_path
strict pour `database/migrations/tenant` dans l'entrypoint.

**Dédoublonnage** : les 3 exemplaires quasi identiques de
`add_pending_to_invoices_status_check` (résidus de merges union, issues
#6248/#6549) ont été réduits au fichier canonique `2026_08_31_000004_6549`
(règle #5431) — les jumelles `2026_08_30_000952_6248` / `2026_08_30_001549_6248`
restent enregistrées sur les envs existants (rejeu inutile, `DROP IF EXISTS`
idempotent) mais n'existent plus dans le dépôt ; un env neuf n'exécute que la
canonique.

### Pourquoi `render.yaml` n'a pas été renommé

Renommer les `name:` de service dans `render.yaml` aurait fait perdre à
Render le mapping avec les services déjà déployés : Render aurait recréé
de nouveaux services au lieu de renommer les existants, laissant les
anciens orphelins (facturés, inutilisés). Le fichier reste donc identique
sur ce point ; seule son rôle (dev/test continu) est désormais documenté
en tête de fichier.

### DEPLOY_TIER — identité de tier explicite (issue #7647)

`APP_ENV=production` était posé sur les DEUX tiers (dette de nommage
assumée — **soldée par #7648** : le tier dev est désormais en
`APP_ENV=staging`, voir la section #7648 ci-dessous) : un garde basé sur
APP_ENV ne pouvait pas distinguer dev et prod, et ne doit plus servir à
ça. Les blueprints posent une variable de tier explicite :
`DEPLOY_TIER=dev` (`render.yaml`, sur les trois services depuis #7648) et
`DEPLOY_TIER=prod`
(`render.prod.yaml`). `api/docker-entrypoint.sh` est **fail-closed**
dessus :

- `RESET_TEST_DB_ONCE=true` (DROP total de la base) exige
  `DEPLOY_TIER=dev` explicite — variable absente, vide ou autre valeur
  ⇒ refus de démarrer, en plus des gardes APP_ENV #6537 (conservées) ;
- `FORCE_SUPER_ADMIN_PASSWORD_RESET` n'est propagée aux seeders
  (`SuperAdminSeeder`) que si `DEPLOY_TIER=dev` ; sinon elle est vidée
  avant `db:seed`, avec warning.

⚠️ Action propriétaire : le blueprint n'étant pas synchronisé
automatiquement, poser `DEPLOY_TIER=dev` dans le dashboard Render du
service dev AVANT le prochain usage de `RESET_TEST_DB_ONCE` (sinon le
refus fail-closed est le comportement voulu).

### #7648 — Topologie honnête : APP_ENV=staging sur le tier dev, blueprint aligné, écart prod visible

**Constats de l'audit 2026-09-19 (API Render, les deux workspaces)** :

1. Le service dev `gestionemployerbackend` tournait en `APP_ENV=production`
   (dette de nommage assumée depuis le chantier initial) — tous les gardes
   `APP_ENV=production` traitaient le dev comme la prod, d'où l'empilement
   de flags compensatoires (`ALLOW_DEMO_SEEDING`, `DISABLE_DEMO_SEEDING`,
   `RESET_TEST_DB_LOCK_KEY`…).
2. `render.yaml` déclarait `plan: starter` alors que l'API Render montre le
   service dev en plan **free** — le blueprint « source de vérité
   déclarative » mentait. (La prod `leopardo-prod` est aussi en free,
   conforme à `render.prod.yaml` Phase 1.)
3. La prod servait un déploiement du **2026-09-14** alors que le dev était
   au 2026-09-18 : 5 jours / des dizaines de PR derrière `main`, sans
   aucune visibilité.

**Décisions (volet repo, PR #7648)** :

- **`render.yaml` dit la vérité** : `plan: free` sur le web service
  (upgrade = décision billing propriétaire, voir #7649). Les deux workers
  déclarés mais **non provisionnés** gardent `plan: starter` : les
  Background Workers sont inéligibles au tier gratuit — c'est le plan
  minimal de leur provisionnement futur, pas la description d'un service
  existant (le ⚠️ « n'existe pas encore » reste en tête de bloc).
- **Le tier dev passe en `APP_ENV=staging`** (web + worker + scheduler),
  avec `DEPLOY_TIER=dev` (#7647) désormais posé sur les trois services.
  Règle d'or : **APP_ENV décrit le comportement applicatif, DEPLOY_TIER
  identifie le tier** — aucun garde ne doit plus utiliser
  `APP_ENV=production` pour dire « je suis la prod ».
- **La sémantique prod est inchangée** : `render.prod.yaml` reste
  `APP_ENV=production` + `DEPLOY_TIER=prod`. Les gardes APP_ENV existantes
  sont conservées ; les conversions vers DEPLOY_TIER sont **additives**
  (voir ci-dessous).

**Gardes converties / durcies (additives, prod inchangée)** :

| Surface | Avant | Après (#7648) |
|---|---|---|
| `docker-entrypoint.sh` — seed démo (`DemoCompanyOnceSeeder`) | sauté si `APP_ENV=production` (donc sauté sur dev) | sauté si `APP_ENV=production` **ou** `DEPLOY_TIER=prod` ; tourne sur le tier dev, verrouillé par les flags (voir ci-dessous) |
| `docker-entrypoint.sh` — warning `SUPER_ADMIN_PASSWORD` absent | seulement si `APP_ENV=production` (le dev l'aurait perdu) | si `APP_ENV=production` **ou** `DEPLOY_TIER` posée (tout tier hébergé) |
| `DemoCompanyOnceSeeder` (`$isProduction`) | `environment('production')` | `environment('production')` **ou** `DEPLOY_TIER=prod` |
| `GuardsPilotSeeding` (seeds pilotes) | refus hors env autorisés, contournable par `ALLOW_PILOT_SEEDING` | refus **catégorique** sur `DEPLOY_TIER=prod`, non contournable |
| Gardes `RESET_TEST_DB_ONCE` (#6537/#7647) | — | inchangées : APP_ENV=production refuse toujours, et `DEPLOY_TIER=dev` explicite reste exigé |

**Flags compensatoires : conservés délibérément (pas supprimés)**. Sous
`APP_ENV=staging`, ce sont eux qui verrouillent la démo sur le tier dev,
et c'est prouvé par lecture du code :

- `DISABLE_DEMO_SEEDING=true` → `DemoCompanyOnceSeeder` ne crée aucune
  société démo (seuls les backfills non destructifs des démos existantes
  tournent) ;
- `DEMO_MODE_ENABLED=false` → `syncDemoSuperAdmin()` retourne immédiatement
  (le hash super-admin n'est PAS remplacé par le mot de passe démo) ;
- `DEMO_PASSWORD` non posée (#7696) → même si le mode démo était activé,
  aucun mot de passe publiable n'existe (seeder no-op, `/demo-users` 503).

Les retirer est une décision produit (« activer la démo sur le tier dev »),
hors périmètre #7648.

**Deltas de comportement ACCEPTÉS sur le tier dev** (conséquence de
`staging` — aucun changement côté prod) :

- Sentry rapporte `environment=staging` (enfin distinguable de la prod) ;
- `AuthService` : le sweep multi-tenant à la connexion (résilience démo,
  #6563) se réactive sur dev — c'était son intention d'origine ;
- `EdgeLicenseService` / `CameraStreamTokenService` : les fallbacks
  « dev/test » (HS256/APP_KEY) redeviennent possibles sur dev (documented
  by design #6560 — la prod reste fail-closed) ;
- `EnsureApiDocsAuthorized` : la doc API dev reste publique (c'était déjà
  le cas via `API_DOCS_PUBLIC=true`) ;
- `config/ai.php` : sans `AI_LLM_DRIVER` explicite, le défaut sur staging
  est `fake` (et non groq/openai) — voir action propriétaire n°4 ;
- `config/queue.php`, `APP_DEBUG`, `LOG_LEVEL` : sans effet (valeurs
  explicites dans le blueprint).

**Plan de migration (ordre recommandé)** :

1. Merger la PR #7656 (#7647, base de celle-ci) puis la PR #7648.
2. Dashboard Render, service dev (le blueprint n'est PAS synchronisé
   automatiquement — cf. en-tête de `render.yaml`) : poser
   `APP_ENV=staging` + `DEPLOY_TIER=dev`. `config:cache` tourne au boot
   depuis l'env (`docker-entrypoint.sh`) : la valeur est prise en compte au
   déploiement suivant, pas besoin d'opération manuelle de cache. Risque
   principal : oublier UNE des deux variables — `DEPLOY_TIER` absente +
   `RESET_TEST_DB_ONCE=true` refuse de démarrer (fail-closed voulu, #7647).
3. Redéployer le dev (push `api/**` ou deploy manuel) et vérifier
   `/api/v1/health` (`environment: staging`) + un login QA.
4. Si l'IA réelle est voulue sur dev : poser `AI_LLM_DRIVER` explicitement
   (groq/openai) dans le dashboard — sinon le driver retombe sur `fake`.

**Écart prod ↔ main désormais visible** : `deploy-drift-guard.yml` publie à
chaque run planifié (2×/heure) un rapport « Écart prod ↔ main (#7648) »
(résumé de job + `::warning`) : version servie par la prod, nombre de
commits de `main` non déployés, âge du commit déployé. Sans secret
supplémentaire (healthcheck public + `github.token` — `RENDER_API_KEY`
inutile). Depuis #8092 le rapport n'est plus purement report-only : si le
retard a plus de `vars.PROD_DRIFT_MAX_AGE_HOURS` heures (défaut 24 h,
mesuré sur le **premier commit non déployé**), le job échoue en rouge —
un `::warning` de run planifié vert n'est lu par personne (constat
2026-09-23 : prod 2 jours derrière `main` sans signal).

**Rattrapage prod automatique (#8092)** : `deploy-main-catchup.yml` porte,
en plus du rattrapage dev, un job `prod-catch-up` (1×/heure) qui compare le
commit du dernier deploy **live** du service prod (API Render,
`secrets.RENDER_PROD_API_KEY` + `secrets.RENDER_PROD_SERVICE_ID`) au dernier
commit `api/**` de `main`, et redéclenche un deploy si la prod est en
retard — gaté par les tests verts du HEAD. Particularités :

- les deploys sont posés avec un **`commitId` explicite** : un
  `POST /deploys` sans corps laisse `commit: null` côté Render, ce qui
  aveugle toute comparaison ultérieure (#8092 §3) ;
- quand le deploy live n'a **pas** de commit lisible (héritage pré-#8092),
  le job se rabat sur l'âge du deploy (`vars.PROD_CATCHUP_MAX_AGE_HOURS`,
  défaut 6 h) ;
- chaque rattrapage réussi (deploy live + healthcheck) est enregistré comme
  GitHub Deployment « Production – leopardo-prod »
  (`register-github-deployment.sh`, même mécanique que les fronts Vercel
  #7994 §5) — le SHA réellement servi est ainsi visible sans secret.

**Actions restées côté propriétaire (hors dépôt)** :

1. Upgrade des plans Render (dev et/ou prod free → starter+) : décision
   billing, suivie dans #7649 — le blueprint sera réaligné à ce moment-là.
2. Poser `APP_ENV=staging` + `DEPLOY_TIER=dev` dans le dashboard Render du
   service dev (étape 2 ci-dessus).
3. Rattraper la prod : publier une Release sur la HEAD de `main` pour
   déclencher `deploy-prod.yml` — ou laisser le job `prod-catch-up` de
   `deploy-main-catchup.yml` la rattraper automatiquement (#8092) ; le
   rapport de drift le rappellera tant que l'écart persiste.
4. Optionnel : `AI_LLM_DRIVER` explicite sur le service dev (voir plan de
   migration, étape 4).

### Phase 1 — tier gratuit pour `render.prod.yaml`

Limite constatée (docs Render 2026) : les services de type **Background
Worker ne sont pas éligibles au tier gratuit** (seuls Web Service, Postgres
et Key Value le sont). `render.prod.yaml` ne provisionne donc, pour cette
phase de validation, que :

- le service web (API)
- Key Value (Redis-compatible, en mémoire uniquement)

La base de données n'est **pas** un Postgres Render : après avoir constaté
que le Postgres gratuit Render expire au bout de 30 jours, et que le dev
utilise déjà Neon en pratique (voir dérive ci-dessus), la prod a été
alignée sur le même schéma — **Neon Postgres** (projet `LEOPARDO`, branche
`production`, région `eu-central-1`), câblé via `DB_URL` (`sync: false`).
Le Postgres Render initialement créé pour Phase 1 a été supprimé après
validation croisée (healthcheck OK sur Neon).

**`leopardo-queue-worker` et `leopardo-scheduler` ne sont pas encore
répliqués en prod** — nuance importante (vérifiée code + healthchecks
2026-09-05) : le conteneur web (Dockerfile.prod → docker-entrypoint.sh)
draine la queue en **mono-conteneur** (`php artisan queue:work` en
arrière-plan, connexion `database`) : les jobs asynchrones (notifications,
emails, PDF, paie) SONT traités en Phase 1, y compris côté prod. Ce qui ne
tourne PAS en Phase 1, faute de service `leopardo-scheduler` (inéligible au
tier gratuit) : les **tâches planifiées** (`schedule:run` — accrual congés,
relances contrat/billing, réconciliation recouvrement…). À provisionner sur
un plan payant (Starter, ~7 $/mois) avant tout trafic client réel.

### Suite recommandée avant un vrai lancement client

1. Valider que `deploy-prod.yml` déclenche correctement le déploiement des
   trois surfaces (API Render + web Vercel + admin CF Pages) et les
   healthchecks sur un tag (le run du 2026-09-04 sur `v4.27.2` sert de
   recette ; ensuite un tag de test `vX.Y.Z-rc*` à chaque évolution).
2. Acheter le nom de domaine et le plan Render payant.
3. Ajouter `leopardo-queue-worker` et `leopardo-scheduler` à
   `render.prod.yaml` sur un plan payant.
4. Passer le projet Neon `LEOPARDO` (actuellement plan gratuit) sur un
   plan payant avant tout trafic réel (sauvegardes, quotas de calcul).
5. Renseigner les secrets réels dans l'environnement Pulumi ESC
   `solarnyxss/leopardo-hr/prod` (`pulumi env set ... --secret`), après
   rotation des clés Render/Stripe/Chargily déjà partagées en clair.
6. Une fois la prod validée en continu, envisager un renommage progressif
   des services `render.yaml` (dev) pour lever toute ambiguïté de nommage.

## Secrets et variables GitHub Actions requis

`deploy-prod.yml` échoue explicitement (fail-closed, cohérent avec le reste
du repo — cf. issues #4524/#4720) si l'un des éléments suivants manque. Rien
n'est pré-rempli automatiquement : ces valeurs doivent être saisies après
rotation des clés Render déjà partagées en clair dans ce chat.

**Secrets** (`Settings > Secrets and variables > Actions > Secrets`) :

| Secret | Rôle |
|---|---|
| `RENDER_PROD_API_KEY` | Clé API Render du workspace prod ("ALI MAHADI's workspace") — utilisée pour déclencher le déploiement, interroger son statut et effectuer un rollback réel via l'API (pas un simple deploy hook) |
| `RENDER_PROD_SERVICE_ID` | (ajout 2026-09-03, #6807) ID du service web `leopardo-prod` — lu en secret (l'onglet Variables ne l'avait pas) |
| `PROD_RENDER_API_BASE_URL` | URL publique du service prod (`https://leopardo-prod.onrender.com`), healthcheck post-déploiement + base `VITE_API_URL` du build admin |
| `VERCEL_PROD_TOKEN` | Jeton API Vercel du compte prod de remplacement (semelsavunma) — CLI `vercel` (pull/build/deploy) |
| `VERCEL_PROD_ORG_ID` | ID d'équipe Vercel prod (`team_6l9J4iJISa6u2f1nQ855i5FO`) |
| `VERCEL_PROD_PROJECT_ID` | Projet Vercel prod (`prj_CVrbk2N5GP4cscazqwxG1cyTXUuG`, `leopardo-prod`) |
| `CLOUDFLARE_PROD_API_TOKEN` | Jeton API Cloudflare du compte prod (Pages:Edit) |
| `CLOUDFLARE_PROD_ACCOUNT_ID` | Compte Cloudflare prod (`30540c0bc96ca1925a0d4d041b98d098`) |
| `CLOUDFLARE_API_TOKEN` / `CLOUDFLARE_ACCOUNT_ID` | (dev, ajout 2026-09-04) compte Cloudflare dev (`28a39f5640d9a5b9a5f0a86ec7ef5111`) — active le chemin GitHub Actions de `deploy-admin-dashboard.yml` (leo-admin) |

Le `DB_URL` (connexion Neon) est configuré directement comme variable
d'environnement `sync: false` sur le service Render (pas un secret GitHub
Actions) — valeur dans Pulumi ESC `solarnyxss/leopardo-hr/prod`
(`neon.databaseUrl`).

**Variables** (`Settings > Secrets and variables > Actions > Variables`) :

| Variable | Rôle |
|---|---|
| `RENDER_PROD_SERVICE_ID` | (doublon historique, lu désormais en secret) ID du service web `leopardo-prod` (`srv-dacsr6gae00c73ddk150`) |
| `PROD_WEB_PROD_URL` | URL web prod (`https://leopardo-prod-chi.vercel.app`) — lien `environment.url` |
| `PROD_ADMIN_PROD_URL` | URL admin prod (`https://leo-admin-prod.pages.dev`) — lien `environment.url` |

Ces noms sont volontairement distincts des secrets/variables déjà utilisés
par `deploy-main.yml` (`RENDER_DEPLOY_HOOK_URL`, `RENDER_ROLLBACK_HOOK_URL`,
`vars.DEV_API_BASE_URL`) pour éviter toute collision avec l'environnement
dev/continu existant.

**Ressources déjà provisionnées (2026-09-03)**, workspace prod Render
(`tea-da9svvpsrm7s73d8o2j0`) et organisation Neon (`org-shiny-snow-15524747`,
"ALI MAHADI") :
- Service web `leopardo-prod` (`srv-dacsr6gae00c73ddk150`, URL
  `https://leopardo-prod.onrender.com`) — recréé sous ce nom pour un
  sous-domaine propre (le slug Render est figé à la création : un simple
  renommage du service `gestionemployerbackend-prod` d'origine
  (`srv-dacr2j6k1f9s73adbj7g`, supprimé) ne changeait pas l'URL)
- Key Value `leopardo-redis-prod` (`red-dacr1rfavr4c739gtan0`)
- Postgres Neon — projet `LEOPARDO` (`rough-cherry-23234590`), branche
  `production` (`br-broad-forest-b18ek61g`), région `eu-central-1`.
  Le Postgres Render `leopardo-db-prod` initialement créé pour Phase 1 a
  été **supprimé** après migration validée vers Neon (healthcheck OK) —
  il n'apparaît plus dans `render.prod.yaml`.

Les clés Render et Neon partagées en clair dans la conversation ont été
utilisées pour cette création initiale ; elles doivent être régénérées
avant tout lancement public, conformément au plan de bascule ci-dessus.

### Surfaces web prod provisionnées (2026-09-04, issue #6808)

- **Web client (Vercel)** — projet `leopardo-prod`
  (`prj_CVrbk2N5GP4cscazqwxG1cyTXUuG`, équipe de remplacement semelsavunma,
  `team_6l9J4iJISa6u2f1nQ855i5FO`, racine `front/web`), migré le 2026-12-16
  depuis le compte ibrahimkoubaye bloqué. Variables posées
  (target production) : `NEXT_PUBLIC_API_URL=https://leopardo-prod.onrender.com/api/v1`,
  `LEOPARDO_API_URL=https://leopardo-prod.onrender.com`,
  `NEXT_PUBLIC_SITE_URL=https://leopardo-prod-chi.vercel.app`,
  `NEXT_PUBLIC_ENVIRONMENT=production`, `NEXT_PUBLIC_ENABLE_BLOG=true`.
  Déploiement piloté par la CLI Vercel dans `deploy-prod.yml` (pull → build
  → deploy `--prebuilt --prod`) — l'intégration Git du projet n'est pas
  utilisée (prod = tags uniquement).
- **Admin dashboard (Cloudflare Pages)** — projet `leo-admin-prod`
  (compte Cloudflare prod `30540c0bc96ca1925a0d4d041b98d098`, domaine
  `leo-admin-prod.pages.dev`), build `VITE_API_URL` → API prod, upload
  direct wrangler dans `deploy-prod.yml` (même mécanique que `leo-admin`
  côté dev).
- **CORS/Sanctum API prod** (posés sur le service Render `leopardo-prod`,
  valeurs `sync: false` côté dashboard) :
  `CORS_EXTRA_ORIGIN`/`ADMIN_DASHBOARD_URL=https://leo-admin-prod.pages.dev`,
  `FRONTEND_URL=https://leopardo-prod.vercel.app`,
  `SANCTUM_STATEFUL_DOMAINS` incluant `leopardo-prod.onrender.com`,
  `leopardo-prod.vercel.app`, `leo-admin-prod.pages.dev` + localhost.

**Source de vérité recommandée :** l'environnement Pulumi ESC
`solarnyxss/leopardo-hr/prod` (créé dans ce chantier) contient déjà la
structure attendue pour ces valeurs et pour les secrets applicatifs
(Stripe, Chargily, Google, Firebase, mail, admin). Un mainteneur ayant
accès à l'organisation Pulumi peut les résoudre avec :

```bash
pulumi env open solarnyxss/leopardo-hr/prod
```

puis les recopier dans les secrets/variables GitHub ci-dessus. Une
synchronisation automatisée ESC → secrets GitHub (script ou action dédiée)
pourra être ajoutée une fois ces valeurs réelles disponibles.

## État vérifié le 2026-09-05 (audit déploiement dev/prod)

Revue indépendante des surfaces live + de la cohérence déclaratif/réel.
Constat : **les deux tiers sont en ligne et sains**, avec des écarts
d'architecture résiduels listés ci-dessous.

### Surfaces vérifiées (HTTP, 2026-09-05 ~18:41 UTC)

| Surface | URL | État |
|---|---|---|
| API dev (continu) | `https://gestionemployerbackend.onrender.com/api/v1/health` | HTTP 200 — DB ok, redis pong (~94 ms), storage ok, queue `database` (driver), version 4.24.0 |
| API prod | `https://leopardo-prod.onrender.com/api/v1/health` | HTTP 200 — DB ok (Neon), redis pong (~3 ms, KeyValue interne), queue vide, `failed_jobs` 0 |
| Web dev | `https://gestionemployer-backend.vercel.app` (+ `https://leopardo.vercel.app`, 200 aussi — doublon Vercel à clarifier) | 200 |
| Web prod | `https://leopardo-prod.vercel.app` | 200 |
| Admin dev | `https://leo-admin.pages.dev` | 200 |
| Admin prod | `https://leo-admin-prod.pages.dev` | 200 |
| Site marketing | `https://kitokoh.github.io/leopardo-hr/` (Pages depuis main, #6827) | 200 |
| Domaine réservé | `https://leopardo-rh.com` | injoignable (non acheté/pointé — attendu Phase 1) |

### Chaîne de déploiement

- **dev** (`deploy-main.yml`) : gate fonctionnel (poll des runs Tests/Web CI
  du SHA + garde anti-SHA-stale). Dernier déploiement API réel : 2026-09-02
  21:20 (commit 760f79d4). Depuis, les merges rapides + tests longs font
  skiper le job `deploy-api` (SHA dépassé par un push plus récent, ou
  pushes sans changement `api/**` → skip légitime). **L'API dev accumule du
  retard sur main** ; rattrapage possible via `workflow_dispatch` de
  `deploy-main.yml` sur main (le gate contourné en dispatch).
- **prod** (`deploy-prod.yml`) : recette validée en workflow_dispatch le
  2026-09-04 06:05 (3 surfaces déployées + healthchecks OK). La chaîne
  automatique « tag vX.Y.Z → release.yml → Release publiée → deploy-prod »
  n'a PAS encore tourné de bout en bout (run release.yml du tag v4.27.2
  annulé le 2026-09-03 21:00, pas de Release créée). À valider sur un
  prochain tag (créer la Release sur HEAD de main, checks requis verts).
- Secrets prod : présents dans l'environnement GitHub `production`
  (8 secrets RENDER_PROD_*/VERCEL_PROD_*/CLOUDFLARE_PROD_* + base URL).

### Écarts résiduels (actions humaines requises)

1. **Sauvegardes DB : désactivées** — `database-backup.yml` tourne chaque
   nuit mais l'étape `pg_dump` est skippée (secrets `DATABASE_URL`,
   `BACKUP_S3_BUCKET`, `AWS_*` absents). Neon étant sur plan gratuit (pas de
   sauvegarde intégrée), la base prod n'a **aucune protection** → poser les
   secrets ou passer Neon en plan payant (backups PITR). P0.
2. **Drain de secours GH** : **supprimé** (#7694 — il injectait les secrets
   DB/APP_KEY de prod dans des runners CI toutes les 5 min). Les workers
   mono-conteneur Render drainent en conditions normales ; worker dédié à
   provisionner (#7649).
3. **Supervision queue prod** (`queue-supervision.yml`) : sonde HTTP sans
   credentials (#7694) sur `GET /api/v1/health` — skip explicite tant que le
   secret `APP_URL` n'est pas posé (seul secret requis).
4. **Plan payant + scheduler prod** : ajouter `leopardo-scheduler` (+
   `leopardo-queue-worker` si on sort du mono-conteneur) sur plan Starter.
5. **Neon prod** : passer le projet `LEOPARDO` en plan payant avant trafic
   réel.
6. **Rotation des clés** Render/Neon/Stripe/Chargily partagées en clair
   dans les conversations (cf. section Secrets) — P0 sécurité.
7. **SUPER_ADMIN_PASSWORD** : vérifier qu'il est posé sur les services
   Render dev et prod (sinon login admin impossible — seeder génère un mot
   de passe aléatoire non récupérable).
8. **Domaine** `leopardo-rh.com` : achat + DNS + plans payants Render/Vercel/
   Cloudflare avant tout lancement client.

---

## Dérive dev ↔ `main` — mesure et runbook (2026-09-15, issue #7304)

**Constat vérifié** : le 2026-09-15 à 03:05 UTC, le service dev
(`gestionemployerbackend`) servait encore le commit `fe2ab9f` (PR #7383,
déployé le 2026-09-14T14:12Z) alors que `main` était à `b491ed3` — soit ~60
merges d'écart, et **12 runs « Deploy - Leopardo RH » `success` consécutifs
sans aucun déploiement réel** (`Deploy API + Web to Render => skipped`,
`Tests=missing` pour le SHA : le gate ne trouve pas le run `Tests - Leopardo RH`
lorsque GitHub n'en a pas créé — leçon #3545). La dérive était donc silencieuse
et « verte ».

**Correctifs appliqués** :

1. déploiement manuel déclenché via l'API Render : `/api/v1/health` (dev)
   renvoie `b491ed3` = HEAD de `main` (vérifié) ;
2. garde de non-régression **`deploy-drift-guard.yml`** (script
   `dev-hub/tools/check-deploy-drift.sh`, toutes les 30 min + manuel) qui échoue
   visiblement quand `/health.version` ≠ SHA attendu ;
3. `autoDeploy` **laissé à `false`** sur le service dev (décision #6700 : un
   auto-deploy rebâtit à chaque push `main`, docs/web-only compris, et consomme
   les build hours gratuites). Le gate de déploiement qui saute
   (`Tests=missing`) est suivi par **#7457**.

**Règle de recette** : ne jamais qualifier un environnement dont
`/health.version` ne correspond pas au SHA de `main` testé — voir le runbook
complet **`docs/ops/RENDER_DEV_ALIGNMENT.md`** (§2 pré-vol, §5 alignement, §6
worker mono-conteneur, §7 `redis` dégradé en dev).
