# DEPLOYMENT_URLS.md — URLs de déploiement actives (source : registre DOMAINS.md)

> Livrable de l'épic #3765 (stabilisation production). Documente les URLs
> **réellement actives** (services gratuits Render/Vercel/Cloudflare Pages),
> les endpoints de santé et la procédure de déploiement.
> Source de vérité des domaines : `docs/ops/DOMAINS.md` (garde
> `check-canonical-domains.sh`).

## Annuaire sur GitHub Pages

La page [Liens de déploiement](https://kitokoh.github.io/leopardo-hr/gitops/) réunit les adresses publiques de production, de développement, historiques et réservées. Ses états HTTP sont datés : ils ne valident pas les parcours authentifiés. Les services gratuits à quota ne font pas l’objet d’un ping périodique.

Pour modifier une observation partagée, proposer une PR sur [le registre public](../../site/gh-pages/gitops/liens.json) et conserver des identifiants stables pour les notes locales. Ne pas ajouter de secrets, d’identifiants, de données clients ou d’adresses privées.


## Surfaces actives (live)

> ⚠️ **Re-mesure du 2026-12-04 (#10182)** : les surfaces Vercel listées
> ci-dessous en `indisponible` répondent **HTTP 402 `DEPLOYMENT_DISABLED`**
> (déploiement désactivé côté plateforme Vercel, pas une panne transitoire).
> Elles ne doivent pas être présentées comme joignables à un intégrateur ou à
> un testeur tant que le déploiement n'est pas réactivé (action propriétaire).
> Les surfaces réellement joignables sont l'API Render, `leo-admin.pages.dev`
> et `kitokoh.github.io/leopardo-hr/`. Les Workers publics Gvoyage et du portail
> sont également joignables; leur état de présentation est suivi ci-dessous.

| Surface | URL | Service | Vérifié |
|---|---|---|---|
| API Laravel (base `/api/v1`) | `https://gestionemployerbackend.onrender.com` | Render (Starter) | HTTP 500 au 2026-12-04 (service en erreur — voir #10182) |
| Santé API | `https://gestionemployerbackend.onrender.com/api/v1/health` | Render | 200, DB ok, redis pong, queue database — 2026-09-05 |
| Vitrine / portail web | `https://gestionemployer-backend.vercel.app` | Vercel | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Gvoyage — Worker public | `https://leopardo-travel-prod.leopardo-prod.workers.dev/` | Cloudflare Workers (`leopardo-travel-prod`) | HTTP 200 en GET 2026-12-26; HTML publié avec chrome dupliqué, correction source en cours |
| Portail — route Billets | `https://leopardo-web-prod.leopardo-prod.workers.dev/billets` | Cloudflare Workers (`leopardo-web-prod`) | HTTP 200 en GET 2026-12-26; ancien titre « Rihlo | Leopardo », réalignement source en cours |
| Admin plateforme (super-admin) | `https://leo-admin.pages.dev` | Cloudflare Pages | HTTP 200 2026-12-04 |
| Marketplace grand public « Leopardo Marché » | `https://leopardo-marche.vercel.app` | Vercel (projet `leopardo-marche`, rootDirectory `front/marketplace`, `NEXT_PUBLIC_MARKET_API_BASE` → API Render) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Site marketing | `https://kitokoh.github.io/leopardo-hr/` | GitHub Pages (depuis main, #6827) | HTTP 200 2026-12-04 |
| Travel — ancien site public (dev) | `https://leopardo-travel.vercel.app` | Vercel (projet retiré, racine `front/travel-web` supprimée) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Travel — ancien site public (prod) | `https://leopardo-travel-prod.vercel.app` | Vercel (projet retiré, racine `front/travel-web` supprimée) | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |

> ⚠️ `https://leopardo.vercel.app` répond aussi HTTP 200 (2026-09-05) —
> projet Vercel distinct à clarifier/rationaliser avec
> `gestionemployer-backend.vercel.app` (la variable `DEV_WEB_URL` désigne
> ce dernier comme web dev de référence).
> Re-vérification live le **2026-09-09** : 9/9 URLs HTTP 200 (API dev/prod, web
> dev/prod, admin dev/prod, `leopardo-resto`, `leopardo-travel-prod`, gh-pages).

## Historique — anciens projets Travel sur Vercel

> Cette section ne décrit pas la publication actuelle. Les URLs Vercel Travel
> répondent HTTP 402 `DEPLOYMENT_DISABLED` depuis la mesure du 2026-12-04 et
> leur racine `front/travel-web` n'existe plus. Le code actuel est
> `front/web/travel-app/`, publié comme Worker Cloudflare. Voir
> [`PUBLIC_SURFACES_DEPLOY.md`](PUBLIC_SURFACES_DEPLOY.md) pour la source, les
> deux entrées publiques encore servies et la procédure de publication.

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
| Vitrine / portail web prod | `https://leopardo-prod.vercel.app` | Vercel prod (projet `leopardo-prod`, équipe ibrahimkoubaye-6514) — `front/web` buildé avec `NEXT_PUBLIC_API_URL` → API prod | **indisponible** — HTTP 402 `DEPLOYMENT_DISABLED` 2026-12-04 (#10182) |
| Admin plateforme prod | `https://leo-admin-prod.pages.dev` | Cloudflare Pages prod (projet `leo-admin-prod`, compte prod) — `front/admin-dashboard` buildé avec `VITE_API_URL` → API prod | HTTP 200 2026-09-05 |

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

---

## Environnement DEV — fiche de test v2 (2026-12-20)

> Reprise de la fiche de test dev v2 (branche `main`, commit `5cb3806`, version v2).
> v2 : front web republié avec le correctif de redirection post-login, dashboard et
> kiosque intégrés, parcours de connexion vérifié de bout en bout, clés
> d'administration révoquées. **Aucun secret d'administration n'est recopié ici** :
> les valeurs sensibles (APP_KEY, DB_URL/DB_PASSWORD, tokens) vivent dans le
> gestionnaire de secrets du VDS / les secrets GitHub, pas dans le dépôt.

### Liens à jour

#### API (back)

| Rôle | URL |
|---|---|
| **API dev — stack C (recommandée)** | `https://leopardo-dev-c.onrender.com/api/v1` |
| Health check | `https://leopardo-dev-c.onrender.com/api/v1/health` |
| Documentation API (Blade) | `https://leopardo-dev-c.onrender.com/api/v1/docs` |
| API dev — stack A (historique, quota épuisé) | `https://gestionemployerbackend.onrender.com/api/v1` |

#### Fronts

| Front | URL | Statut |
|---|---|---|
| **Web / vitrine + espace employé** | `https://leopardo-dev.vercel.app` | ✅ 200 |
| Connexion (vitrine) | `https://leopardo-dev.vercel.app/auth/login` | ✅ 200 |
| **Dashboard entreprise** | `https://leopardo-dashboard-dev.vercel.app` | ✅ 200 (`/auth/login`, `/dashboard`) |
| Connexion (dashboard) | `https://leopardo-dashboard-dev.vercel.app/auth/login` | ✅ 200 |
| **Admin plateforme (super-admin)** | `https://leo-admin-dev.pages.dev` | ✅ 200 |
| **Kiosque pointage (ZKTeco)** | `https://leopardo-kiosk-dev.pages.dev` | ✅ 200 |

#### Proxy API du front web

`https://leopardo-dev.vercel.app/api/v1/*` → relaie vers l'API C (vérifié : `/health` = 200).

### Comptes de test

Mot de passe commun : **`password123`** (sauf mention contraire).

| Email | Mot de passe | Rôle |
|---|---|---|
| `ahmed.benali@techcorp-algerie.dz` | `password123` | Manager principal — TechCorp Algérie SARL (compte principal) |
| `admin@leopardo-rh.com` | `password123` | Super-admin (cockpit `leo-admin-dev.pages.dev`) |

Entreprise 1 — TechCorp Algérie SARL (`techcorp-algerie`) : `ahmed.benali@…` (manager),
`fatima.meziane@…` (RH), `samir.boukhalfa@…` (chef de département), `lina.haddad@…`
(comptable), `nassim.cheriet@…` (superviseur), `karim.aouad@…` et `amina.brahimi@…`
(employés) — tous `@techcorp-algerie.dz`, mot de passe `password123`.

Entreprise 2 — PharmaPlus Casablanca (`pharmaplus-casablanca`) : `amina.tahiri@pharmaplus.ma`.
Entreprise 3 — DigitalFlow Tunis (`digitalflow-tunis`) : voir `shared_tenants.employees`.

> ⚠️ Comptes **suspendus / archivés** volontairement dans la démo (ne pas utiliser) :
> `youcef.kaddour@…` (suspended), `mehdi.saadi@…` (archived).

### Parcours de connexion vérifié (2026-12-20)

Test navigateur réel (Chromium headless) depuis `https://leopardo-dev.vercel.app/auth/login` :

1. Saisie de `ahmed.benali@techcorp-algerie.dz` / `password123` sur la vitrine → **POST `/api/v1/auth/login` 200**.
2. Le correctif de redirection post-login s'applique : l'utilisateur est envoyé vers
   `https://leopardo-dashboard-dev.vercel.app/dashboard` (origine absolue, plus de blocage sur `/offline`).
3. **Le dashboard demande une seconde connexion** : la vitrine et le dashboard sont deux origines
   distinctes (`leopardo-dev.vercel.app` ≠ `leopardo-dashboard-dev.vercel.app`) et le cookie de session
   `leopardo_token` est `httpOnly` + `SameSite=Strict`, donc non partagé entre les deux.
   → Saisir à nouveau le même email / mot de passe sur `https://leopardo-dashboard-dev.vercel.app/auth/login`.
4. Après cette seconde connexion : arrivée sur `https://leopardo-dashboard-dev.vercel.app/dashboard`,
   données réelles affichées (TechCorp Algerie SARL, Ahmed Benali, tableau de bord Présents / Prochaines étapes).

**Résultat :** ✅ login de bout en bout fonctionnel. Le double login est une limite connue de la
configuration dev (deux domaines), pas un bug — en production les deux espaces partagent le même domaine.

### Dashboard entreprise

- URL : `https://leopardo-dashboard-dev.vercel.app`
- Connexion : `https://leopardo-dashboard-dev.vercel.app/auth/login`
- Session : cookie `leopardo_token` (httpOnly, Secure, SameSite=Strict, 30 jours), posé par le route
  handler same-origin `/api/v1/auth/login` du dashboard.
- Vérifié le 2026-12-20 : login `ahmed.benali@techcorp-algerie.dz` → `/dashboard` avec données réelles.

### Kiosque de pointage (ZKTeco)

- URL : `https://leopardo-kiosk-dev.pages.dev` (Cloudflare Pages, statique)
- Code appareil : `ZTBTWQAPKC`
- Test effectué : check-in / check-out de `DZ-EMP-001` enregistré avec le statut `synced`.
- Le kiosque appelle directement l'API C (`https://leopardo-dev-c.onrender.com/api/v1`).
- Le token appareil n'est pas recopié ici (voir le gestionnaire de secrets / la fiche de test).

### Test rapide de l'API (curl)

```bash
API=https://leopardo-dev-c.onrender.com/api/v1

# 1. Santé
curl -s $API/health

# 2. Connexion employé → renvoie un token
TOKEN=$(curl -s -X POST $API/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"ahmed.benali@techcorp-algerie.dz","password":"password123","device_name":"qa"}' \
  | python3 -c "import json,sys;print(json.load(sys.stdin)['token'])")

# 3. Données métier
curl -s -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/employees
curl -s -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/absences
curl -s -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/payrolls
curl -s -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/attendance

# 4. Super-admin
curl -s -X POST $API/platform/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@leopardo-rh.com","password":"password123"}'
```

Résultats vérifiés le 2026-12-20 : `health` 200 (version `5cb3806`).

### Options de repli (si un composant tombe)

- **Option A — API C (par défaut, recommandée)** : `https://leopardo-dev-c.onrender.com/api/v1`.
  Workspace Render `MESMAK's workspace` (quota 750 h neuf), plan free, Frankfurt.
  Base : Neon `ep-lively-resonance-bgp5bpxe` (eu-central-1).
- **Option B — API A (historique)** : `https://gestionemployerbackend.onrender.com/api/v1`.
  Fonctionne encore mais **quota épuisé** : peut être suspendue à tout moment. À n'utiliser qu'en secours immédiat.
- **Option C — Redéployer une stack neuve** : le dépôt contient `render.yaml` (blueprint) et
  `deploy/dev-stacks.json` (registre). Créer un service web Docker (`api/Dockerfile.prod`, contexte `.`)
  sur un workspace Render au quota libre, puis poser les variables de la stack C.
- **Option D — Front web** : si `leopardo-dev.vercel.app` tombe, le dashboard
  (`leopardo-dashboard-dev.vercel.app`) et l'admin (`leo-admin-dev.pages.dev`) restent autonomes :
  ils appellent directement l'API C, sans passer par le proxy Vercel.

### Variables d'environnement de la stack C

Variables non sensibles (les secrets — `APP_KEY`, `DB_URL`, `DB_PASSWORD` — sont dans le
gestionnaire de secrets, jamais dans ce dépôt) :

```
APP_ENV=staging
APP_DEBUG=false
DEPLOY_TIER=dev
APP_URL=https://leopardo-dev-c.onrender.com
API_DOCS_PUBLIC=true
LOG_CHANNEL=stderr
LOG_LEVEL=info
DB_CONNECTION=pgsql
DB_SEARCH_PATH=shared_tenants,public
DB_SSLMODE=require
DB_PORT=5432
DB_DATABASE=neondb
QUEUE_CONNECTION=database
CACHE_STORE=file
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
WEB_QUEUE_SLEEP=10
DISABLE_DEMO_SEEDING=false
DEMO_MODE_ENABLED=true
DEMO_PASSWORD=password123
SUPER_ADMIN_PASSWORD=password123
FORCE_SUPER_ADMIN_PASSWORD_RESET=true
FRONTEND_URL=https://leopardo-dev.vercel.app
ADMIN_DASHBOARD_URL=https://leo-admin-dev.pages.dev
MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@<domaine-produit>  # voir render.prod.yaml (adresse non recopiée : dépôt public)
MAIL_FROM_NAME=Leopardo RH
```

> `DB_PASSWORD` est **obligatoire séparément** : le garde-fou `InsecureConfigurationGuard`
> refuse le démarrage si elle est vide, même quand `DB_URL` est correcte.

### Anti-épuisement / anti-blocage

- **Keepalive Cloudflare** `leopardo-dev-keepalive` : cron `4,14,24,34,44,54 6-22 * * *` (UTC),
  cible `https://leopardo-dev-c.onrender.com/api/v1/health`.
  Fenêtre ~17 h/jour ≈ 527 h/mois + déploiements ≈ 620 h < 750 h de quota gratuit.
  Test manuel : `curl https://leopardo-dev-keepalive.africa-novatech.workers.dev/`
- **Ne pas pinger 24/7** : cela consommerait tout le quota et rejouerait l'incident initial.
- **Rotation** : `deploy/dev-stacks.json` + `scripts/dev-stack-switch.sh` (registre des stacks).
  Après bascule, mettre à jour `KEEPALIVE_URL` du worker et les variables Vercel du front web.

### Clés d'administration — état au 2026-12-20

| Service | État |
|---|---|
| Vercel (token `vcp_…`) | ✅ révoqué (API Vercel : 401) |
| Cloudflare (token `cfat_…`) | ✅ révoqué (API Cloudflare : 401) |
| Neon (clé `napi_…`) | ✅ révoquée (API Neon : 401) |
| GitHub (PAT `ghp_…`) | ⚠️ à révoquer manuellement : https://github.com/settings/tokens |
| Render (clé `rnd_…`) | ⚠️ à révoquer manuellement : https://dashboard.render.com/u/settings#api-keys |

### Points restants / limites connues

1. **Double login en dev** : vitrine et dashboard sont sur deux domaines distincts → le cookie de session
   n'est pas partagé. En production, même domaine = un seul login.
2. **Kiosque** : déployé et testé (check-in/check-out `DZ-EMP-001` → `synced`).
3. **Clés** : Vercel, Cloudflare et Neon révoquées ; GitHub et Render à révoquer manuellement.
