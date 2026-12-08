# ADR 0039 — Cloisonnement strict des domaines vitrines & trajectoire de scission du dashboard pro

## Statut

**Acceptee** — 2026-12-02 (socle de cloisonnement par hôte appliqué)

**Etape 1 LIVREE** — 2026-12-05 (#10311) : `(dashboard)/*` est extrait dans
`front/web-surfaces/web-tenant-dashboard`, servi sur `app.leopardo-rh.com`, avec son propre
`package.json`, son propre build et sa propre origine. `front/web-surfaces/web-tenant-showcase` ne contient
plus `(dashboard)` ; ses anciens chemins y répondent par une redirection 307
vers l'application dédiée. L'étape 2 (extraction de `modules/vitrine`) reste
optionnelle et non planifiée.

**Complète** : ADR-0034 (`public-surfaces` norme du front grand public) et ADR-0035 (règle de couche et identités mobiles).

---

## Contexte

`front/web-surfaces/web-tenant-showcase` héberge actuellement dans une seule application Next.js :
1. Les **8 vitrines grand public** (`modules/public-surfaces`), avec routage par domaine canonique (`*.leopardo.app`) ;
2. Le **portail grand public** (`/`, `/decouvrir`) ;
3. La **vitrine commerciale SaaS B2B** (`/business/*`, `modules/vitrine`) ;
4. L'**espace entreprise authentifié** (`(dashboard)/*` : RH, paie, comptabilité, santé, CRM, POS, etc.).

Bien que `public-surfaces-deploy.yml` déploie déjà 1 projet Vercel par verticale, tous utilisent `rootDirectory: front/web-surfaces/web-tenant-showcase`. Sans cloisonnement strict côté proxy ni séparation physique à terme :
- une requête hors périmètre sur `restaurants.leopardo.app/dashboard` pouvait être réécrite en `/restaurants/dashboard` (traitée comme un slug) ou déclencher une redirection vers `/auth/login` ;
- sur l'origine partagée, pages publiques et espace authentifié partagent le même bundle, le même layout racine et la même origine navigateur ;
- un bug TypeScript/Next dans `(dashboard)` bloque le build des vitrines publiques.

---

## Décisions

### 1. Cloisonnement immédiat fail-closed par hôte (livrable immédiat)

`evaluateSurfaceHostRequest()` dans `front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/application/resolve-surface-by-host.ts` et `src/proxy.ts` imposent une frontière stricte dès qu'un host correspond à une vitrine verticale (`resolveVerticalByHost !== null`) :
- Seules sont servies : `/`, les routes de `identity.allowedPrefixes`, les pages légales partagées (`/privacy`, `/terms`, `/mentions-legales`), les endpoints métadonnées (`robots.txt`, `sitemap.xml`, `manifest.webmanifest`) et les slugs propres à la verticale.
- Toute route de `PROTECTED_PREFIXES`, `/auth/*`, `/admin/*`, `/business/*`, `/signup`, `/decouvrir`, `/vitrine`, `/kiosk`, `/guardian-portal` ou d'une **autre** verticale reçoit un **`404` strict** (`x-robots-tag: noindex, nofollow`), **sans jamais** évaluer de cookie de session ni rediriger vers `/auth/login` ou `/dashboard`.
- Le proxy nettoie systématiquement les en-têtes internes `x-surface-vertical` et `x-surface-host` sur toute requête entrante afin d'empêcher tout spoofing client.

### 2. Identités complètes et localisées par verticale

Chaque vitrine porte désormais dans `SurfaceIdentity` + `surfaces-copy.ts` :
- `displayName`, `shortName`, `tagline`, `description`, `keywords`, `footerTagline` localisés dans les 4 langues (`fr`, `en`, `tr`, `ar`) ;
- `palette` (6 couleurs WCAG AA), `typographyStyle`, `schemaType` ;
- `iconPath`, `ogImagePath` et manifeste PWA dédié par verticale ;
- `sitemap.xml`, `layout` et chrome adaptés lorsque la requête arrive sur le domaine canonique de la verticale.

### 3. Trajectoire de scission physique en 3 apps web (moyen terme)

À mesure que le trafic et les équipes par verticale grandissent, la séparation physique recommandée sur le modèle Flutter (`leopardo_surface` + coquilles dédiées) suit 2 étapes :
1. **Étape 1 (Prioritaire — Frontière de confiance) — ✅ FAITE (#10311)** : `(dashboard)/*` est extrait dans une application dédiée (`front/web-surfaces/web-tenant-dashboard` sur `app.leopardo-rh.com`), afin que l'espace entreprise authentifié (données RH/paie/santé, cookies Sanctum) ne partage plus jamais le même build, ni le même `package.json`, ni la même origine qu'une surface publique ou marketing. La nouvelle app a sa propre CI (`dashboard-ci.yml`) et son propre `vercel.json` ; `front/web-surfaces/web-tenant-showcase` redirige les anciens chemins protégés vers elle.
2. **Étape 2 (Optionnelle par volume)** : extraire `modules/vitrine` (`/business`) et, si une verticale grand public (ex. `retail` ou `travel`) nécessite un cycle de release ou des dépendances propres, l'extraire en micro-app Next.js consommant un module partagé `@leopardo/public-surfaces`.

---

## Conséquences

- **Sécurité** : zéro fuite de routes privées ou B2B depuis les domaines `*.leopardo.app` ; zéro spoofing d'en-tête `x-surface-*`.
- **Évolutivité** : les déploiements conditionnels Vercel existants restent 100 % compatibles aujourd'hui tout en préparant proprement l'extraction de `(dashboard)`.

---

## Addendum — 2026-12-08 : regroupement sous `front/web-surfaces/` (#10465)

Les chemins cités plus haut ont été **déplacés** ; les décisions de cet ADR sont
inchangées (aucune réécriture de l'historique, seul le rangement du dépôt change) :

| Avant | Après |
|---|---|
| `front/admin-dashboard/` | `front/web-surfaces/web-admin-dashboard/` |
| `front/dashboard/` | `front/web-surfaces/web-tenant-dashboard/` |
| `front/web/` | `front/web-surfaces/web-tenant-showcase/` |
| `front/web-offline/` | `front/web-surfaces/web-offline/` |

Le regroupement **ne fusionne rien** : les quatre applications gardent chacune leur
`package.json`, leur build, leurs tests, leur CI et leur déploiement, et les
frontières public/privé décrites ci-dessus restent identiques. Les domaines, routes,
origines, cookies et politiques de sécurité ne changent pas.
