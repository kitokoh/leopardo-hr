# DEPLOYMENT_URLS.md — URLs de déploiement actives (source : registre DOMAINS.md)

> Livrable de l'épic #3765 (stabilisation production). Documente les URLs
> **réellement actives** (services gratuits Render/Vercel/Cloudflare Pages),
> les endpoints de santé et la procédure de déploiement.
> Source de vérité des domaines : `docs/ops/DOMAINS.md` (garde
> `check-canonical-domains.sh`).

## Surfaces actives (live)

> ⚠️ **Re-mesure du 2026-12-04 (#10182)** : les surfaces Vercel listées
> ci-dessous en `indisponible` répondent **HTTP 402 `DEPLOYMENT_DISABLED`**
> (déploiement désactivé côté plateforme Vercel, pas une panne transitoire).
> Elles ne doivent pas être présentées comme joignables à un intégrateur ou à
> un testeur tant que le déploiement n'est pas réactivé (action propriétaire).
> Les surfaces réellement joignables sont l'API Render, `leo-admin.pages.dev`
> et `kitokoh.github.io/leopardo-hr/`.

| Surface | URL | Service | Vérifié |
|---|---|---|---|
| API Laravel (base `/api/v1`) | `https://gestionemployerbackend.onrender.com` | Render (Starter) | HTTP 500 au 2026-12-04 (service en erreur — voir #10182) |
| Santé API | `https://gestionemployerbackend.onrender.com/api/v1/health` | Render | 200, DB ok, redis pong, queue database — 2026-09-05 |
| Vitrine / portail web | `https://gestionemployer-backend.vercel.app` | Vercel | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Admin plateforme (super-admin) | `https://leo-admin.pages.dev` | Cloudflare Pages | HTTP 200 2026-12-04 |
| Marketplace grand public « Leopardo Marché » | `https://leopardo-marche.vercel.app` | Vercel (projet `leopardo-marche`, rootDirectory `front/marketplace`, `NEXT_PUBLIC_MARKET_API_BASE` → API Render) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Site marketing | `https://kitokoh.github.io/leopardo-hr/` | GitHub Pages (depuis main, #6827) | HTTP 200 2026-12-04 |
| Travel — site public (dev) | `https://leopardo-travel.vercel.app` | Vercel (projet `leopardo-travel`, compte africanovatech) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Travel — site public (prod) | `https://leopardo-travel-prod.vercel.app` | Vercel (projet `leopardo-travel-prod`, compte ibrahimkoubaye) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |

> ⚠️ `https://leopardo.vercel.app` répond aussi HTTP 200 (2026-09-05) —
> projet Vercel distinct à clarifier/rationaliser avec
> `gestionemployer-backend.vercel.app` (la variable `DEV_WEB_URL` désigne
> ce dernier comme web dev de référence).
> Re-vérification live le **2026-09-09** : 9/9 URLs HTTP 200 (API dev/prod, web
> dev/prod, admin dev/prod, `leopardo-resto`, `leopardo-travel-prod`, gh-pages).

## Travel — `front/travel-web` (issue #7740, conformité P07)

- **dev** : projet Vercel `leopardo-travel` (compte africanovatech) → `https://leopardo-travel.vercel.app`.
  Env : `BACKEND_API_URL=https://gestionemployerbackend.onrender.com/api/v1`,
  `NEXT_PUBLIC_SITE_URL=https://leopardo-travel.vercel.app`.
- **prod** : projet Vercel `leopardo-travel-prod` (compte ibrahimkoubaye) → `https://leopardo-travel-prod.vercel.app`.
  Env : `BACKEND_API_URL=https://leopardo-prod.onrender.com/api/v1`,
  `NEXT_PUBLIC_SITE_URL=https://leopardo-travel-prod.vercel.app`.
- Variables configurées côté Vercel (aucun secret dans le repo) ; le navigateur ne
  parle jamais au backend directement (proxy same-origin allowlist `public/travel/*`).
- Déploiement initial 2026-09-19 via Vercel CLI depuis `front/travel-web` (contenu PR #7781).
  Intégration au pipeline `deploy-prod.yml` : suivi hors périmètre immédiat (voir issue #7740).
- Configuration projets Vercel (2026-09-19, via API) : `framework=nextjs` +
  `rootDirectory=front/travel-web` posés sur les DEUX projets. Le projet **prod**
  `leopardo-travel-prod` est lié au repo GitHub `kitokoh/leopardo-hr` (branche de
  production `main` — les pushes sur `main` déclenchent un déploiement production
  automatique). Le projet **dev** `leopardo-travel` n'a PAS pu être lié via API :
  le compte Vercel africanovatech n'a pas de « Login Connection » GitHub (action
  propriétaire — la lier depuis les settings du compte Vercel) ; en attendant, le
  déploiement dev se fait via Vercel CLI (`vercel deploy --prod` depuis
  `front/travel-web` d'un clone de `main`, project id épinglé localement dans
  `.vercel/project.json`, fichier volontairement NON committé et gitignoré).
- Note de suivi : l'intégration de ces déploiements au workflow `deploy-prod.yml`
  (job Vercel travel-web avec tokens en secrets GitHub) reste hors périmètre de
  cette PR — tracée dans l'issue #7740 / épic #7736.
- Les endpoints `public/travel/marketplace/*` répondent 404 tant que le backend (#7737/#7781)
  n'est pas mergé et redéployé sur Render — attendu, proxy vérifié fonctionnel.

## Volets dev & prod (vue matricielle — registre du protocole P07)

| Volet | Déclencheur | API (Render) | Web (Vercel) | Admin (Cloudflare Pages) | Base de données |
|---|---|---|---|---|---|
| **dev** (continu) | push `main` (`deploy-main.yml`) | `gestionemployerbackend.onrender.com` | workspace dev — `gestionemployer-backend.vercel.app` + verticales `leopardo-<v>.vercel.app` | `leo-admin.pages.dev` | Neon (projet dev) |
| **prod** (stable) | Release taguée `vX.Y.Z` (`deploy-prod.yml`) | `leopardo-prod.onrender.com` | workspace prod — `leopardo-prod.vercel.app` + verticales `leopardo-<v>-prod.vercel.app` | `leo-admin-prod.pages.dev` | Neon (branche `production`) |

Règles (P07) : 1 volet = 1 compte/workspace par fournisseur ; zéro clé prod dans le
volet dev ; la prod ne se déploie que par tag ; la prod n'est jamais un environnement
de test ; toute modif d'infra = même PR que le registre (`DOMAINS.md`). Détail
verticales : `docs/ops/DOMAINS.md` (section « Surfaces verticales »). Desktop :
aucun canal public (#3257).

## Services Render (backend)

- **API + Web** : `gestionemployerbackend` — déployé via webhook
  `RENDER_DEPLOY_HOOK_URL` (secret GitHub, workflow `deploy-main.yml`).
- **Queue worker** : mono-conteneur — le worker tourne en arrière-plan du conteneur web
  (entrypoint, driver `database`). Le drain de secours GitHub Actions a été supprimé
  (#7694 — credentials prod en CI) ; supervision par sonde HTTP (`queue-supervision.yml`).
  #4948 résolu — plus de service séparé attendu.
- **Drivers (boot)** : `QUEUE_CONNECTION=database` fixe ; `CACHE_STORE`/`SESSION_DRIVER`
  automatiques (Redis si Upstash répond, sinon `file`) via `infra:probe-availability` (#5206/#5207).
- **Staging** : `RENDER_STAGING_DEPLOY_HOOK_URL` (fallback hook prod si absent) ;
  URL d'health-check staging : `STAGING_API_URL`
  (défaut `https://gestionemployerbackend.onrender.com`).
- **Rollback** : `RENDER_ROLLBACK_HOOK_URL` (déclenché en cas d'échec de deploy prod).

## Surfaces prod (topologie tag `vX.Y.Z` — `deploy-prod.yml`)

Vraie production, promue uniquement par un tag git validé (checks requis
verts, tag ancêtre de `main`). Registre : `docs/ops/DOMAINS.md`.

| Surface | URL | Service | Déployé par |
|---|---|---|---|
| API Laravel prod (base `/api/v1`) | `https://leopardo-prod.onrender.com` | Render prod (web service `leopardo-prod`, `srv-dacsr6gae00c73ddk150`) + Neon (projet `LEOPARDO`, branche `production`) | HTTP 200, DB ok, redis pong, queue database (0 job, 0 failed) — 2026-09-05 |
| Vitrine / portail web prod | `https://leopardo-prod.vercel.app` | Vercel prod (projet `leopardo-prod`, équipe ibrahimkoubaye-6514) — `front/web-surfaces/web-tenant-showcase` buildé avec `NEXT_PUBLIC_API_URL` → API prod | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Admin plateforme prod | `https://leo-admin-prod.pages.dev` | Cloudflare Pages prod (projet `leo-admin-prod`, compte prod) — `front/web-surfaces/web-admin-dashboard` buildé avec `VITE_API_URL` → API prod | HTTP 200 2026-09-05 |

Dernière livraison prod des 3 surfaces : workflow_dispatch `deploy-prod.yml`
du 2026-09-04 06:05 (recette). La chaîne automatique par Release (tag
vX.Y.Z sur HEAD de main) reste à valider de bout en bout (run release.yml
du tag v4.27.2 annulé). Voir `docs/ops/RENDER_DEV_PROD_TOPOLOGY.md`.

Secrets GitHub requis (fail-closed) : `RENDER_PROD_API_KEY`,
`RENDER_PROD_SERVICE_ID`, `PROD_RENDER_API_BASE_URL`,
`VERCEL_PROD_TOKEN`, `VERCEL_PROD_ORG_ID`, `VERCEL_PROD_PROJECT_ID`,
`CLOUDFLARE_PROD_API_TOKEN`, `CLOUDFLARE_PROD_ACCOUNT_ID`.
Variables GitHub : `RENDER_PROD_SERVICE_ID`, `PROD_WEB_PROD_URL`,
`PROD_ADMIN_PROD_URL` (liens `environment.url`, cosmétique).

Côté API prod, `CORS_EXTRA_ORIGIN`/`ADMIN_DASHBOARD_URL` =
`https://leo-admin-prod.pages.dev`, `FRONTEND_URL` =
`https://leopardo-prod.vercel.app` (posés sur le service Render prod).

## Déclenchement d'un déploiement

**Prod (3 surfaces)** : pousser le tag `vX.Y.Z` sur HEAD de `main` →
`release.yml` crée la GitHub Release → `deploy-prod.yml` (événement
`release: published`) déploie API Render + web Vercel + admin CF Pages avec
healthchecks. Alternative : `workflow_dispatch` de `deploy-prod.yml` avec un
tag existant (gate : checks verts ; tag ≠ HEAD de main → avertissement).


```bash
# Déploiement API/Web (Render) — via le hook secret (depuis GitHub Actions)
curl -X POST "$RENDER_DEPLOY_HOOK_URL"

# Vérification post-déploiement
curl -s https://gestionemployerbackend.onrender.com/api/v1/health
curl -s https://gestionemployerbackend.onrender.com/api/v1/health/ready
```

La version API attendue sur main : `APP_VERSION` = **4.24.0+**
(`api/config/app.php`, défaut `env('APP_VERSION', '4.24.0')`).
Critère de succès #3765 : `/api/v1/health` retourne v4.24.0+.

## Variables d'environnement liées au déploiement

| Variable | Usage | Valeur de référence |
|---|---|---|
| `RENDER_DEPLOY_HOOK_URL` | Webhook deploy prod | secret GitHub |
| `RENDER_STAGING_DEPLOY_HOOK_URL` | Webhook deploy staging | secret GitHub (fallback prod) |
| `RENDER_ROLLBACK_HOOK_URL` | Webhook rollback prod | secret GitHub |
| `STAGING_API_URL` | Health-check staging / lien `environment.url` | `https://gestionemployerbackend.onrender.com` |
| `LEOPARDO_API_URL` | Base API utilisée par la vitrine Next.js | résolue via `resolveBackendBaseUrl()` (défaut Render) |
| `FRONTEND_URL` / `APP_URL` | URLs canoniques CORS/Sanctum | `https://gestionemployer-backend.vercel.app` / `https://gestionemployerbackend.onrender.com` |
| `NEXT_PUBLIC_ENABLE_BLOG` | Activation du blog vitrine (#2906) | `true` (contenu prêt, activé 2026-08-18) |

## Domaines réservés (NXDOMAIN — NE PAS utiliser en default de build)

`leopardo-rh.com`, `www.leopardo-rh.com`, `app.leopardo-rh.com`,
`admin.leopardo-rh.com`, `api.leopardo-rh.com`, `docs.leopardo-rh.com`,
`api.leopardo.app`, `proxy.leopardo-rh.com`, `demo.leopardo-rh.com`…
→ voir `docs/ops/DOMAINS.md` (registre complet) et #3452 (provisionnement DNS).
