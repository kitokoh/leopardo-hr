# ADR 0039 — Cloisonnement strict des domaines vitrines & trajectoire de scission du dashboard pro

## Statut

**Acceptee** — 2026-12-02 (socle de cloisonnement par hôte appliqué)

**Etape 1 LIVREE** — 2026-12-05 (#10311) : `(dashboard)/*` est extrait dans
`front/dashboard`, servi sur `app.leopardo-rh.com`, avec son propre
`package.json`, son propre build et sa propre origine. `front/web` ne contient
plus `(dashboard)` ; ses anciens chemins y répondent par une redirection 307
vers l'application dédiée.

**Etape 2 EN COURS** — 2026-12-11 : séparation progressive des identités web
publiques, avec Restaurant comme pilote dans `front/web/restaurant-app`. La
vitrine globale garde `/business` et `/decouvrir`. Le build autonome et le
contrôle HTTP de frontière des routes passent. Le proxy local répond pour les
contrôles de santé et le menu public ; la suite backend `RestaurantPublicSlugOrder`
passe sur la base dédiée avec 8 tests et 34 assertions (création, idempotence et
suivi). La configuration Vercel, le domaine et le parcours sur le déploiement
réel restent à valider avant d'extraire une autre identité.

**Complète** : ADR-0034 (`public-surfaces` norme du front grand public) et ADR-0035 (règle de couche et identités mobiles).

---

## Contexte

`front/web` héberge actuellement dans une seule application Next.js :
1. Les **8 vitrines grand public** (`modules/public-surfaces`), avec routage par domaine canonique (`*.leopardo.app`) ;
2. Le **portail grand public** (`/`, `/decouvrir`) ;
3. La **vitrine commerciale SaaS B2B** (`/business/*`, `modules/vitrine`) ;
4. L'**espace entreprise authentifié** (`(dashboard)/*` : RH, paie, comptabilité, santé, CRM, POS, etc.).

Bien que `public-surfaces-deploy.yml` déploie déjà 1 projet Vercel par verticale, tous utilisent `rootDirectory: front/web`. Sans cloisonnement strict côté proxy ni séparation physique à terme :
- une requête hors périmètre sur `restaurants.leopardo.app/dashboard` pouvait être réécrite en `/restaurants/dashboard` (traitée comme un slug) ou déclencher une redirection vers `/auth/login` ;
- sur l'origine partagée, pages publiques et espace authentifié partagent le même bundle, le même layout racine et la même origine navigateur ;
- un bug TypeScript/Next dans `(dashboard)` bloque le build des vitrines publiques.

---

## Décisions

### 1. Cloisonnement immédiat fail-closed par hôte (livrable immédiat)

`evaluateSurfaceHostRequest()` dans `front/web/src/modules/public-surfaces/kernel/application/resolve-surface-by-host.ts` et `src/proxy.ts` imposent une frontière stricte dès qu'un host correspond à une vitrine verticale (`resolveVerticalByHost !== null`) :
- Seules sont servies : `/`, les routes de `identity.allowedPrefixes`, les pages légales partagées (`/privacy`, `/terms`, `/mentions-legales`), les endpoints métadonnées (`robots.txt`, `sitemap.xml`, `manifest.webmanifest`) et les slugs propres à la verticale.
- Toute route de `PROTECTED_PREFIXES`, `/auth/*`, `/admin/*`, `/business/*`, `/signup`, `/decouvrir`, `/vitrine`, `/kiosk`, `/guardian-portal` ou d'une **autre** verticale reçoit un **`404` strict** (`x-robots-tag: noindex, nofollow`), **sans jamais** évaluer de cookie de session ni rediriger vers `/auth/login` ou `/dashboard`.
- Le proxy nettoie systématiquement les en-têtes internes `x-surface-vertical` et `x-surface-host` sur toute requête entrante afin d'empêcher tout spoofing client.

### 2. Identités complètes et localisées par verticale

Chaque vitrine porte désormais dans `SurfaceIdentity` + `surfaces-copy.ts` :
- `displayName`, `shortName`, `tagline`, `description`, `keywords`, `footerTagline` localisés dans les 4 langues (`fr`, `en`, `tr`, `ar`) ;
- `palette` (6 couleurs WCAG AA), `typographyStyle`, `schemaType` ;
- `iconPath`, `ogImagePath` et manifeste PWA dédié par verticale ;
- `sitemap.xml`, `layout` et chrome adaptés lorsque la requête arrive sur le domaine canonique de la verticale.

### 3. Séparer les apps sans perdre l'expérience globale

La topologie cible comprend l'espace authentifié, la vitrine marketing globale
et une app déployable par identité publique. La séparation des vitrines est
progressive : `front/web` reste l'expérience multi-identités et conserve
`/business` et `/decouvrir`, tandis que les identités extraites obtiennent un
build, une racine de déploiement et un domaine propres.

1. **Étape 1 (frontière de confiance) — ✅ LIVRÉE (#10311)** : `(dashboard)/*`
   est extrait dans `front/dashboard` sur `app.leopardo-rh.com`. Il a son propre
   `package.json`, son build, sa CI (`dashboard-ci.yml`) et son `vercel.json` ;
   `front/web` redirige les anciens chemins protégés vers cette app.
2. **Étape 2 (identités publiques) — EN COURS, pilote Restaurant** :
   `front/web/restaurant-app` porte son shell Next, son proxy fail-closed, ses
   routes, son build autonome et son smoke test HTTP. Il réutilise encore le
   moteur et certains composants depuis `front/web/src`, avec le lockfile du
   workspace `front/web` : cette dépendance transitoire est suivie par les
   déclencheurs CI et de déploiement. Le projet `leopardo-resto-prod` est déjà
   répertorié dans `docs/ops/DOMAINS.md`; sa racine Vercel, ses variables et son
   raccordement de domaine restent à vérifier.
3. **Porte de sortie du pilote** : la validation locale du build, des frontières
   HTTP, du menu via le proxy et des tests backend de commande (8/8) est acquise.
   Il reste à vérifier les réglages du projet Vercel sous
   `front/web/restaurant-app`, ses variables et secrets CI, le domaine attendu,
   puis les parcours sur ce déploiement réel. Ne commencer l'extraction de
   l'identité suivante qu'après ces preuves.
4. **Répétition** : pour chaque identité suivante, créer une app Next dédiée
   avec les mêmes frontières de routes, une CI de build et un smoke test des
   routes permises/interdites ; déclarer explicitement ses sources partagées,
   variables, domaine et projet Vercel. Garder chaque extraction indépendante
   afin que le marketing global continue de fonctionner durant la migration.

---

## Conséquences

- **Sécurité** : zéro fuite de routes privées ou B2B depuis les domaines `*.leopardo.app` ; zéro spoofing d'en-tête `x-surface-*`.
- **Évolutivité** : chaque identité extraite a un cycle de build et de rollback
  indépendant ; les identités non extraites continuent de fonctionner dans
  `front/web`, qui garde aussi la vitrine marketing globale.
- **Migration progressive** : l'app Restaurant dépend encore de sources partagées
  dans `front/web/src`. Les modifications de ces sources déclenchent les builds
  concernés jusqu'à ce que les frontières de packages soient davantage
  autonomes.
