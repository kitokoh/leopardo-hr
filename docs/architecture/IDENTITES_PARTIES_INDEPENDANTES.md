# Identités des parties indépendantes — état mesuré

> **Mise à jour 2026-12-22 :** les noms publics retenus sont Zeat (restaurant) et Gvoyage (voyage). Les libellés des apps Flutter et leurs tests d'identité sont synchronisés; les identifiants techniques Android/iOS restent inchangés. Les domaines clients et la publication des apps restent à valider.

> Répond à la question : « avant, le site était un seul site avec des routes.
> Est-ce corrigé pour le web ? Et le mobile présente-t-il les mêmes problèmes,
> ou est-il déjà totalement indépendant avec sa propre identité ? »
>
> Décisions liées : [ADR-0034](adr/0034-public-surfaces-norme-front-public.md)
> (norme du front grand public), [ADR-0035](adr/0035-public-surfaces-norme-apps-mobiles-grand-public.md)
> (même doctrine côté mobile), [ADR-0039](adr/0039-cloisonnement-domaines-vitrines-et-scission-dashboard.md)
> (cloisonnement par hôte et trajectoire de scission).
> Garde exécutable : `dev-hub/tools/check-independent-identities.sh` (#10270).

## 1. La réponse courte

| Partie | Indépendante ? | Identité propre ? |
|---|---|---|
| **Web — 8 vitrines grand public** | **Oui** — routage, domaine, manifeste, cloisonnement par hôte | **Oui** depuis #10268 (l'icône d'installation était le dernier résidu partagé) |
| **Web — portail `/decouvrir`** | Oui — surface à part, manifeste propre | Oui |
| **Web — vitrine B2B `/business`** | Oui — hors périmètre des vitrines (ADR-0034 §1) | Oui |
| **Web — espace authentifié `(dashboard)`** | **Non, par conception aujourd'hui** — même application Next.js, même origine | Non — c'est l'objet de l'étape 1 d'ADR-0039 |
| **Mobile — 8 apps dédiées** | **Oui** — une app par verticale, `applicationId` et bundle id uniques | **Oui** depuis #10269 (l'icône de lancement était le dernier élément partagé) |
| **Mobile — `leopardo_public`** | Multi-verticales **par conception** | Identité de surface par verticale, thème public neutre au niveau app |

**En une phrase :** le web était bien « un seul site avec des routes » ; la
séparation est faite pour les surfaces publiques (routage, domaine, manifeste,
cloisonnement) et l'icône d'installation était le dernier élément non séparé —
corrigé par #10268. Le mobile ne présentait **pas** le même problème : il était
déjà indépendant sur toute la structure (une app par verticale, identifiants de
store uniques) ; seul le visuel de lancement restait partagé — corrigé par
#10269.

## 2. Web — ce qui est séparé

Chaque vitrine est un bounded context dans
`front/web/src/modules/public-surfaces/<vertical>/` avec sa couche
`identity/` :

| Marque | Verticale | `basePath` | Domaine cible | Palette | Icône |
|---|---|---|---|---|---|
| Zeat | `restaurant` | `/restaurants` | `restaurants.leopardo.app` | `#C2410C` | `/surfaces/restaurant/icon.svg` |
| Tijaroq | `retail` | `/boutiques` | `marche.leopardo.app` | `#4338CA` | `/surfaces/retail/icon.svg` |
| Rouvana | `hospitality` | `/stay` | `sejours.leopardo.app` | `#0F766E` | `/surfaces/hospitality/icon.svg` |
| Daryli | `trade` | `/entreprises` | `entreprises.leopardo.app` | `#1E3A8A` | `/surfaces/trade/icon.svg` |
| Gvoyage | `travel` | `/billets` | `voyages.leopardo.app` | `#6D28D9` | `/surfaces/travel/icon.svg` |
| Pharmax | `pharmacy` | `/pharmacies` | `pharmax.leopardo.app` | `#047857` | `/surfaces/pharmacy/icon.svg` |
| Rimaya | `vtc` | `/operateurs` | `mobilite.leopardo.app` | `#1F2937` | `/surfaces/vtc/icon.svg` |
| Khedma | `careers` | `/emploi` | `carrieres.leopardo.app` | `#166534` | `/surfaces/careers/icon.svg` |

Ce qui est **opposé par un test** :

- `__tests__/surface-isolation-identities.test.ts` — cloisonnement strict par
  hôte : une vitrine refuse en 404 les routes du dashboard, du SaaS et des sept
  autres verticales ;
- `__tests__/surface-composition-guard.test.ts` — chaque vitrine monte sa
  propre composition, jamais la fabrique générique ;
- `__tests__/layer-guard.test.ts` — `domain/` n'importe aucun framework ;
- `dev-hub/tools/check-public-surfaces-deploy-parity.sh` — le registre, le
  détecteur de déploiement et les identités ne peuvent pas diverger.

Déploiement cible : un projet Vercel par vitrine
(`.github/workflows/public-surfaces-deploy.yml`), sélectionné par
`dev-hub/tools/detect-changed-surfaces.sh`. Les huit racines sont désormais
`front/web/<vertical>-app/`. Les labels natifs web et mobiles sont générés depuis
le même registre d'identité ; les fiches de store restent à mettre à jour au
moment de la publication. Tous les domaines restent au statut `target` tant que
DNS, projets Vercel et secrets ne sont pas configurés.

## 3. Web — ce qui ne l'était pas (corrigé par #10268)

Le routage et les métadonnées étaient séparés, **l'icône d'installation ne
l'était pas** :

- `src/app/layout.tsx` et `portal/data/surface-metadata.ts` déclaraient
  `apple-touch-icon` = `/apple-touch-icon.png` — l'icône du produit RH — sur
  *toutes* les vitrines ;
- `portal/data/surface-manifest.ts` déclarait les PNG du manifeste PWA en
  `/icon-192.png` et `/icon-512.png`, là encore les PNG du produit RH. Seule
  l'icône SVG était propre à la verticale, or Android et iOS privilégient le
  PNG à l'installation.

Correction : `surfaceIconAssets(identity)` (kernel) **dérive** les cinq icônes
du dossier de `iconPath`. Une verticale ne peut plus déclarer une icône SVG et
installer une autre image. Les 40 PNG (8 × 5) sont générés depuis les SVG
existants et sont distincts deux à deux.

## 4. Mobile — ce qui est séparé

`front/mobile_apps` contient 8 applications dédiées, une par verticale :

| App | `applicationId` / bundle id | Nom visible | Verticale |
|---|---|---|---|
| `leopardo_restaurant_app` | `com.leopardo.restaurant` | Zeat | `restaurant` |
| `leopardo_retail_app` | `com.leopardo.retail` | Tijaroq | `retail` |
| `leopardo_hospitality_app` | `com.leopardo.hospitality` | Rouvana | `hospitality` |
| `leopardo_trade_app` | `com.leopardo.trade` | Daryli | `trade` |
| `leopardo_travel_app` | `com.leopardo.travel` | Gvoyage | `travel` |
| `leopardo_pharmacy_app` | `com.leopardo.pharmacy` | Pharmax | `pharmacy` |
| `leopardo_mobility_app` | `com.leopardo.mobility` | Rimaya | `vtc` |
| `leopardo_careers_app` | `com.leopardo.careers` | Khedma | `careers` |

Chaque app n'assemble que son identité, son routeur (`buildSurfaceRouter` avec
**une seule** `SurfaceVertical`) et son `main.dart` ; le moteur vit dans
`leopardo_surface`, partagé. Ce qui est **opposé par un test** :

- `dev-hub/tools/check-mobile-app-identities.sh` — identifiants uniques,
  Android = iOS pour une même app, présence dans les registres et les matrices
  CI ;
- `leopardo_surface/test/architecture/layer_guard_test.dart` — `domain/` pur ;
- `leopardo_surface/test/surface_identity_test.dart` — registre fail-closed,
  domaines et `basePath` alignés sur le registre web.

## 5. Mobile — ce qui ne l'était pas (corrigé par #10269)

Huit identités de store, **une seule icône de lancement** :

```
md5 mipmap-xxxhdpi/ic_launcher.png  → d616acd64bed159038476c60d77962b8  (identique sur les 8)
md5 web/icons/Icon-192.png          → ac9a721a12bbc803b44f645561ecb1e1  (identique sur les 8)
```

L'utilisateur ne pouvait pas distinguer les apps sur son écran d'accueil.
Correction : les icônes natives sont générées depuis l'icône SVG de la
verticale (`front/web/public/surfaces/<v>/icon.svg`) — **source unique déjà
utilisée par le web**, donc web et mobile ne peuvent plus diverger. Android
(5 densités, `ic_launcher` + `launch_image`), iOS (15 tailles, opaques) et web
(192/512 + maskable) sont couverts.

## 6. Ce qui reste volontairement non séparé

| Zone | Raison |
|---|---|
| ~~`(dashboard)/*` (espace authentifié)~~ | **Fait** (#10311, ADR-0039 étape 1) : extrait dans `front/dashboard`, servi sur `app.leopardo-rh.com`, avec son propre `package.json`, son propre build et sa propre origine. `front/web` ne contient plus `(dashboard)` ; ses anciens chemins y répondent par une redirection 307 vers l'app dédiée. |
| `leopardo_public` (mobile) | Multi-verticales **par conception** : elle sert le visiteur qui ne sait pas encore ce qu'il cherche. Elle applique l'identité de la verticale sur les fiches, pas au niveau de l'app. |
| Apps mobiles professionnelles | Portent la marque de leur tenant (`TenantTheme`), pas une identité de surface publique (ADR-0035 §Périmètre). |
| `Modules/Showcase` (BC-27), `Modules/Platform`, `front/zkteco-kiosk`, `front/web-offline` | Hors périmètre, laissés intacts. |

## 7. La garde

`dev-hub/tools/check-independent-identities.sh` (#10270) échoue si :

1. deux vitrines web partagent un `iconPath` ou un `ogImagePath` ;
2. une vitrine n'a pas ses cinq PNG d'installation dans le dossier de son
   `iconPath` ;
3. une surface réutilise `/apple-touch-icon.png` ou `/icon-192.png` ;
4. deux apps mobiles dédiées partagent leur `ic_launcher.png` ou leur
   `Icon-192.png` (Android et web comparés séparément : une même app doit avoir
   la même icône sur ses deux cibles).

`--self-test` soumet une duplication injectée à son propre analyseur et échoue
si elle n'est pas signalée — une regex cassée passerait sinon au vert pour
toujours. Branchée dans `.github/workflows/mobile-layer-guard.yml`.
