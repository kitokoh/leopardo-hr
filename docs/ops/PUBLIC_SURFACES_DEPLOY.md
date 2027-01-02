# Déploiement des vitrines publiques verticales

Issue #9591. Ce document décrit le déploiement **conditionnel par vitrine** des
surfaces grand public, et la procédure d'ajout d'une verticale.

> **Production actuelle : Cloudflare Workers.** Le déploiement de production
> des huit vitrines est porté par `deploy-prod.yml`, lancé manuellement après
> création et validation d’un tag de release, et
> appelle `infra/cloudflare/deploy-nextjs-cf.mjs`. Le workflow Vercel décrit
> plus bas reste un canal distinct de preview/dispatch ; ses entrées
> `PENDING_VERCEL_SURFACES` ne bloquent pas le déploiement Cloudflare.

## Gvoyage : une source, un site public, une route de compatibilité

Le Worker public de référence pour les voyageurs est
[Gvoyage — Worker](https://leopardo-travel-prod.leopardo-prod.workers.dev/).
Le portail global expose encore
[`/billets`](https://leopardo-web-prod.leopardo-prod.workers.dev/billets)
comme entrée de compatibilité et de découverte. Ces deux URLs ne doivent pas
devenir deux implémentations : le code métier et les composants de voyage ont
une source unique dans `front/web/src/modules/public-surfaces/travel/`, et
l'app autonome qui porte le Worker est `front/web/travel-app/`.

Le domaine prévu, `https://voyages.leopardo.app/`, n'est pas encore raccordé.
Ne pas rediriger `/billets` vers ce domaine avant vérification de DNS et HTTPS.
Les anciens projets Vercel `leopardo-travel*` et le répertoire
`front/travel-web` sont historiques; ils ne constituent plus une cible de
publication.

Mesure HTTP en lecture seule du 2026-12-26 : le Worker Gvoyage renvoie 200,
mais son HTML publié contient deux navigations et deux pieds de page; l'entrée
du portail renvoie 200 avec le titre ancien « Rihlo | Leopardo » et deux
repères `<main>`. Le correctif de source traite les shells et la structure,
mais ces constats publiés ne changent qu'après une publication approuvée.

Comptage des balises dans le HTML servi (scripts exclus; les `<header>` de
contenu sont comptés comme tels) :

| Worker | `<header>` | `<footer>` | HTTP |
|---|---:|---:|---:|
| `leopardo-resto-prod` | 2 | 1 | 200 |
| `leopardo-retail-prod` | 3 | 2 | 200 |
| `leopardo-hospitality-prod` | 3 | 2 | 200 |
| `leopardo-trade-prod` | 3 | 2 | 200 |
| `leopardo-travel-prod` | 3 | 2 | 200 |
| `leopardo-pharmacy-prod` | 3 | 2 | 200 |
| `leopardo-vtc-prod` | 3 | 2 | 200 |
| `leopardo-careers-prod` | 3 | 2 | 200 |
| `leopardo-web-prod` (racine `/`) | 1 | 1 | 200 |

Le comptage brut confirme les pieds de page dupliqués sur sept Workers
verticaux. Les totaux `<header>` incluent aussi des en-têtes sémantiques de
contenu : Gvoyage et Khedma servent chacun deux navigations globales identiques,
plus leur en-tête de page. Le source actuel monte le layout global une fois.
Le smoke Khedma distingue la navigation et le pied de page partagés avec
`data-public-portal-nav` et `data-public-portal-footer`; il autorise les
`<header>` / `<footer>` de contenu tout en refusant un second élément de chrome.
Le smoke du Worker professionnel applique le même contrat aux sept vitrines.
Le smoke local de `travel-app`, exécuté sur le build candidat, contrôle `/` et
`/billets` avant publication pour qu’un second shell Gvoyage bloque la CI. Le
HTML publié devra être recontrôlé après la prochaine version autorisée.

## Publication ciblée Zeat / Gvoyage (#10644)

1. Choisir la révision candidate avec ses vérifications CI réussies. Dans
   **Deploy Production - Leopardo**, sélectionner `zeat-only`,
   `gvoyage-only` ou `zeat-gvoyage`. Indiquer **soit** un tag existant
   **soit** le SHA complet d'un commit intégré à `main`. Le mode SHA
   ne crée pas de tag et ne déclenche pas le VDS. Ne pas lancer le mode
   `all` pour publier ces deux produits.
2. Laisser `dry_run` coché pour obtenir le plan (SHA, Workers, URLs),
   sans build ni publication. Le portail, le Pro Dashboard, les autres
   vitrines, l'API et le mobile ne sont pas redéployés dans ces modes.
3. Depuis `main`, le workflow capture les versions effectivement actives
   de chaque Worker et leurs parts de trafic dans le résumé, et refuse de
   publier si la preuve initiale manque. Décocher
   `dry_run` uniquement pour la publication approuvée. L'étape liée à
   l'environnement GitHub `production` conserve ses protections.
4. Valider le résumé par vitrine : titre, deux liens réellement servis,
   hôtes, paramètres métier, formulaire réellement présent dans le HTML
   et profil de connexion affiché. Les GET de contrôle sont en français.
   Le workflow échoue s'il manque une preuve. Ce contrôle ne soumet
   aucune donnée et ne remplace pas la recette isolée #10645.
5. Après toute tentative, le workflow relit les versions actives même
   en cas d’échec du contrôle public, dans la mesure où le job a pu finir.
   Une absence de reçu GitHub ne prouve pas un Worker inchangé. En cas de
   régression, consulter l’historique par Worker et faire
   restaurer la version précédente par l'opérateur Cloudflare habilité.
   Rejouer les GET de validation ; ne pas republier l'ensemble de la
   matrice ni changer de DNS pour un retour arrière.

Les plans ciblés et les plans groupés (`all`, `fronts-only`, `surfaces-only`)
utilisent les mêmes adresses `workers.dev` pour les huit vitrines, le portail et
le tableau de bord. Pour une future bascule, les variables
`PROD_ZEAT_SITE_URL`, `PROD_GVOYAGE_SITE_URL`,
`PROD_SURFACES_PORTAL_ORIGIN` et `PROD_SURFACES_DASHBOARD_ORIGIN` dans
GitHub permettent de choisir des origines HTTPS sans chemin. Le workflow
ne crée aucun domaine, aucun enregistrement DNS ni rattachement Cloudflare.

Avant la publication, vérifier le plan du commit retenu, depuis la racine
du dépôt et avec les mêmes variables que dans le workflow.

```sh
node infra/cloudflare/plan-surface-release.mjs fronts-only --candidate "$(git rev-parse HEAD)"
```

La prévisualisation GitHub lit les fichiers du commit sélectionné. Elle vérifie
le pack de chaque vitrine professionnelle dans `surface-smoke-contracts.mjs`
et les routes candidat de Khedma. Elle ne contacte aucun Worker. En cas de
publication groupée, les tests des vitrines attendent le déploiement du
portail et du tableau de bord dont ils vérifient les formulaires.

## Khedma : contrat candidat et chrome unique (#10764)

La cible `khedma-only` publie uniquement le Worker `leopardo-careers-prod`.
Son préflight GET lit `/emploi?lang=fr` et
`/emploi/suivi?company=smoke-check&lang=fr` : il vérifie l'identité, exactement
un en-tête, un repère principal, un pied de page et le champ e-mail de suivi.
Il ne soumet pas le formulaire, n'envoie aucune adresse réelle et ne demande pas de compte candidat.
Un CTA d'inscription professionnelle rend le contrôle rouge. Les plans
`all`, `fronts-only` et `surfaces-only` comprennent maintenant les huit
contrats, y compris Khedma; le contrôle du plan passe avant la première étape
de publication.

## Principe

Un front n'est redéployé que si du code qui le concerne a changé — même règle
que la Vitrine, l'API et les apps mobiles. Pour les vitrines verticales, la
sélection est faite par `dev-hub/tools/detect-changed-surfaces.sh`.

| Ce qui change | Vitrines déployées |
|---|---|
| `modules/public-surfaces/pharmacy/**` | pharmacie seule |
| `app/pharmacies/**` | pharmacie seule |
| `modules/public-surfaces/*/identity/**` | toutes les vitrines : `surfaceRegistry` importe ces identités pour définir les frontières de routes par hôte |
| `modules/public-surfaces/kernel/**`, `copy/**`, `portal/**` | toutes les vitrines (socle public partagé) |
| `front/web/src/lib/**`, `JsonLd`, API publique, CSS globale | toutes les vitrines (runtime partagé) |
| `front/web/src/modules/vitrine/**` | toutes les vitrines (composants et contenus partagés, dont les pages légales importées par Restaurant) |
| `front/web/package.json`, `package-lock.json` | toutes les vitrines (dépendances du workspace partagé) |
| `front/web/restaurant-app/**` | Restaurant seul (app autonome) |
| `front/web/src/app/shop/**`, `order/**` | Restaurant seul |
| `api/**`, `front/admin-dashboard/**` | aucune |

Le noyau et la copie sont partagés : les modifier change le rendu de chaque
surface, donc toutes les vitrines déployables partent. Le nier produirait des
vitrines désynchronisées.

## Topologie

En production, `deploy-prod.yml` publie `front/web`, `front/dashboard` et les
huit apps `front/web/*-app` comme Workers Cloudflare. Les apps partagent le
lockfile du workspace `front/web` et importent le code métier commun depuis
`front/web/src`. Le helper Cloudflare central injecte les URL d'API et de site
du workflow dans le build et la configuration Worker temporaire ; ne pas
committer de valeurs propres à un environnement dans une config Wrangler
d'application. Les commandes Cloudflare de `restaurant-app` délèguent à ce
même helper.

Le workflow Vercel décrit dans cette page est indépendant du déploiement de
production Cloudflare. Il peut servir aux previews et aux déploiements lancés
manuellement lorsque les projets et secrets Vercel sont configurés. Les huit
racines Next restent compatibles avec ce canal, mais la production officielle
ne dépend pas de Vercel.

**Exception à réconcilier avant le déploiement Travel.** `docs/ops/DOMAINS.md`
consigne deux anciens projets Travel avec `rootDirectory: front/travel-web`,
mais ce répertoire et son workflow dédié sont absents du checkout courant.
Les réglages Vercel de ces projets n'ont pas été vérifiés dans cette session :
leur présence dans le registre ne prouve donc ni que le code source existe
encore, ni que ces projets utilisent le modèle du workspace courant. Vérifier
les anciens projets et leur dépôt au moment de configurer le déploiement Travel.

Pour chaque projet Vercel, activer **Include source files outside of the Root
Directory** : les apps importent encore le noyau, les pages et les composants
partagés depuis `front/web/src`. La CI couvre les huit builds et leurs tests de
frontière; le détecteur relance les surfaces concernées quand du code partagé
change.

Indépendamment des secrets Vercel, `.github/workflows/surface-apps-ci.yml`
installe le lockfile du workspace web, compile chaque app et vérifie ses routes
sans API sur les PR et les pushes `main` concernés. Le workflow
`web-marketing-ci.yml` vérifie aussi en HTTP `/business` et `/decouvrir` après le
build de l'app globale. Ces contrôles permettent de suivre les deux expériences
avant le raccordement des projets verticaux et de leurs domaines.

Après chaque futur déploiement, `public-surfaces-deploy.yml` vérifiera aussi
sur l'URL unique de la nouvelle instance que `/shop` et `/order` répondent en
HTTP 200, et que `/business` et `/boutiques` répondent en HTTP 404. Si cette URL
est protégée par Vercel SSO, le workflow marque la frontière distante comme
« non vérifiée » au lieu de confondre le contrôle d'accès avec un résultat de
route ; les smoke tests locaux sont exécutés par `surface-apps-ci.yml`.

L'app globale `front/web` reste la vitrine marketing — **Leopardo Découvrir** —
avec `/decouvrir` et `/business`. Elle ne remplace pas les domaines propres aux
identités verticales.

| Verticale | Nom public FR | Domaine canonique | Route de base | App / port local |
|---|---|---|---|---|
| Restaurant | Leopardo Restaurants | `restaurants.leopardo.app` | `/restaurants`, `/shop`, `/order` | `restaurant-app`, `3010` |
| Retail | Leopardo Marché | `marche.leopardo.app` | `/boutiques`, `/produits`, `/panier`, `/commande`, `/compte` | `retail-app`, `3011` |
| Hospitality | Leopardo Séjours | `sejours.leopardo.app` | `/stay` | `hospitality-app`, `3012` |
| Trade | Leopardo Entreprises | `entreprises.leopardo.app` | `/entreprises` | `trade-app`, `3013` |
| Travel | Leopardo Voyages | `voyages.leopardo.app` | `/billets`, `/travel/contact` | `travel-app`, `3014` |
| Pharmacy | Pharmax | `pharmax.leopardo.app` | `/pharmacies` | `pharmacy-app`, `3015` |
| VTC | Leopardo Mobilité | `mobilite.leopardo.app` | `/operateurs` | `vtc-app`, `3016` |
| Careers | Leopardo Carrières | `carrieres.leopardo.app` | `/emploi` | `careers-app`, `3017` |

### Démarrer une vitrine en local

Depuis `front/web`, exécuter `npm ci` une seule fois. Copier le `.env.example`
de l'application choisie en `.env.local`, puis lancer son workspace, par
exemple `npm run dev --workspace=leopardo-travel-web`. Les noms des workspaces
sont `leopardo-<verticale>-web`. Les apps utilisent l'API locale sur le port
8000 par défaut. Le build Vercel se fait depuis chaque répertoire d'app; sa
commande d'installation `cd .. && npm ci` rejoint le lockfile workspace commun.

Les domaines sont surchargeables par `NEXT_PUBLIC_SURFACE_DOMAIN_<VERTICAL>` et
déclarés dans `docs/ops/DOMAINS.md` (garde `check-canonical-domains.sh`).

## Secrets à provisionner (action propriétaire, une fois par vitrine)

Pour chaque verticale, trois secrets de dépôt :

```
VERCEL_SURFACE_RESTAURANT_TOKEN / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_RETAIL_TOKEN     / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_HOSPITALITY_TOKEN/ _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_TRADE_TOKEN      / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_TRAVEL_TOKEN     / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_PHARMACY_TOKEN   / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_VTC_TOKEN       / _ORG_ID / _PROJECT_ID
VERCEL_SURFACE_CAREERS_TOKEN   / _ORG_ID / _PROJECT_ID
```

Comportement en l'absence de secrets :

- **PR / dispatch** : `::warning::` + entrée dans le step summary, job vert.
- **push sur `main`** : **échec explicite**. Un push qui touche une vitrine sans
  déploiement possible doit être visible, pas silencieux (#7994 §4).

## Verticales sans projet Vercel dédié (#9638)

Toutes les verticales disposent maintenant d'une racine d'application dédiée.
Cette section n'est conservée que pour l'historique de la décision précédente;
`NO_VERCEL_SURFACES` est vide.

Ces verticales sont déclarées dans `NO_VERCEL_SURFACES` de
`dev-hub/tools/detect-changed-surfaces.sh`. Elles restent dans `SURFACES` — la
garde de parité et la détection les connaissent, un diff qui les touche est bien
signalé — mais elles sont retirées de `deployable`, la liste que le workflow
transforme en matrice.

Conséquence : aucune verticale n'est écartée parce qu'elle partagerait le build
marketing. Les huit projets restent toutefois en attente de configuration.

Ajouter une verticale à cette liste est un acte explicite : une verticale
oubliée ferait échouer `push main` faute de secrets, ce qui est visible — c'est
le comportement voulu par #7994 §4.

## Verticales sans déploiement Vercel automatique

Les huit verticales figurent dans `PENDING_VERCEL_SURFACES` tant que leur
déploiement Vercel automatique n'est pas vérifié : projets Vercel, racines,
variables, domaines et secrets doivent être configurés. Cet état ne désactive
pas les Workers Cloudflare du workflow de release `deploy-prod.yml`.

Ces verticales sont déclarées dans `PENDING_VERCEL_SURFACES` de
`dev-hub/tools/detect-changed-surfaces.sh`. Elles restent dans `surfaces` (le
diff est bien signalé) mais sortent de `deployable` : **aucun job n'est lancé**,
donc `main` ne reste pas rouge en permanence.

Pourquoi ne pas les laisser échouer : la règle #7994 §4 rend `main` rouge dès
qu'un push touche une vitrine non déployable. Un `main` rouge en permanence ne
rend plus visible la régression qu'il devait signaler — le signal se noie. Le
retard reste néanmoins **visible** : le job `detect` émet un `::warning::` et une
entrée de step summary qui nomme les verticales concernées.

| Vitrine | Verticale | Condition de sortie de l'attente |
|---|---|---|
| Restaurant | `restaurant` | Vérifier le projet existant, sa racine `front/web/restaurant-app`, les variables, les secrets CI et le domaine |
| Retail | `retail` | Créer/configurer le projet à la racine `front/web/retail-app` |
| Hospitality | `hospitality` | Créer/configurer le projet à la racine `front/web/hospitality-app` |
| Trade | `trade` | Créer/configurer le projet à la racine `front/web/trade-app` |
| Travel | `travel` | Réconcilier les projets historiques, puis choisir `front/web/travel-app` comme racine |
| Pharmacy | `pharmacy` | Créer/configurer le projet à la racine `front/web/pharmacy-app` |
| VTC | `vtc` | Créer/configurer le projet à la racine `front/web/vtc-app` |
| Careers | `careers` | Créer/configurer le projet à la racine `front/web/careers-app` |

**Anti-pourrissement.** `check-public-surfaces-deploy-parity.sh` (job requis)
échoue si une entrée de `PENDING_VERCEL_SURFACES` n'est pas une verticale connue
du détecteur, ou si elle n'est pas documentée dans ce tableau. Quand les secrets
d'une verticale sont posés et, pour Restaurant, que la racine et le domaine
autonomes sont vérifiés, il faut la **retirer** de cette liste : sinon elle ne
serait plus jamais déployée, silencieusement.

## Ajouter une septième vitrine

1. Créer `front/web/src/modules/public-surfaces/<vertical>/` (domain,
   application, infrastructure, identity, components) et l'ajouter à
   `SURFACE_VERTICALS`.
2. Créer la route `front/web/src/app/<basePath>/page.tsx`.
3. Ajouter la ligne `$'<vertical>\t<basePath>'` dans la table `SURFACES` de
   `detect-changed-surfaces.sh`.
4. Ajouter le domaine dans `docs/ops/DOMAINS.md`.
5. Ajouter les `paths:` du workflow `public-surfaces-deploy.yml` et les trois
   secrets Vercel.

**Oublier l'étape 3 fait échouer la CI** (`check-public-surfaces-deploy-parity.sh`,
job requis) : sans elle, la nouvelle vitrine ne se déploierait jamais —
silencieusement, et seulement en production.

## Vérifier localement

```bash
# Quelles vitrines un diff touche-t-il ?
git diff --name-only origin/main...HEAD | bash dev-hub/tools/detect-changed-surfaces.sh --stdin

# Parité vitrines ↔ déploiement
bash dev-hub/tools/check-public-surfaces-deploy-parity.sh
```

Pour prévisualiser l'app Restaurant sur Cloudflare depuis `front/web`, passer
les paramètres explicitement afin d'éviter un déploiement avec une cible
implicite :

```bash
npm run preview:cloudflare --workspace=leopardo-restaurant-web -- \
  --worker-name leopardo-resto-prod \
  --api-base-url https://api.example.com/api/v1 \
  --site-url https://restaurants.example.com
```

La commande `deploy:cloudflare` utilise le même helper pour un déploiement
effectif. En production, utiliser le workflow `deploy-prod.yml` depuis un tag
validé sur `main` afin que le verdict, les identifiants de déploiement et les
autres composants publiés restent cohérents.

## Publication côté tenant

Une vitrine n'affiche que ce que le tenant a explicitement publié :

| Verticale | Opt-in |
|---|---|
| Restaurant | `is_published_online` sur les produits |
| Retail | `retail_online_settings.enabled` |
| Hôtellerie | opt-in du profil d'hébergement |
| B2B | `trade_company_profiles.is_public` |
| Billets | trajets publiés au marketplace |
| Pharmacie | `pharmacy_public_profiles.enabled` (défaut `false`) |

Tous sont **fail-closed** : sans opt-in, l'entité n'apparaît nulle part côté
public. Un profil à moitié rempli n'est jamais publié.

## Gestion des fichiers et sécurité

### Sources et ressources de marque

- Garder le shell Next et ses réglages dans `front/web/<vertical>-app/`.
  Le code métier reste dans `front/web/src/modules/public-surfaces/` : ne pas
  recopier les composants ou les règles métier dans chaque app.
- Ranger chaque icône installable dans `front/web/public/surfaces/<vertical>/`
  et chaque image de partage dans `front/web/public/og/surfaces/`. Le script
  `sync-public-assets.mjs` copie les ressources dédiées au build; ne pas faire
  pointer une marque vers l'icône d'une autre verticale.
- Ne jamais versionner `.next`, les rapports de test, les clés ou les fichiers
  locaux. Les fichiers d'environnement committés sont des modèles `.env.example`
  sans valeurs secrètes.

### Fichiers envoyés par les utilisateurs

Les surfaces web publiques ne doivent pas rendre un upload public par défaut.
Le backend doit le stocker en quarantaine privée, vérifier taille, extension,
type MIME et signature réelle du contenu, puis appliquer l'analyse antivirus
appropriée avant publication. Générer une clé de stockage aléatoire et la
scoper au tenant; ne jamais construire un chemin à partir du nom fourni par le
client. Les liens de téléchargement privés doivent expirer rapidement et
respecter l'accès du tenant à chaque lecture. Définir une politique de
rétention et d'effacement avec le produit avant d'activer un nouveau flux.

### Secrets et contrôles

- Ne jamais placer un secret dans une variable `NEXT_PUBLIC_*`, un asset de
  `public/`, un exemple d'environnement ou un log navigateur.
- Garder les secrets côté serveur et les limiter au projet, à l'environnement
  et à la verticale qui en ont besoin. Un nom de domaine ou un secret déclaré
  dans un registre ne prouve pas qu'il est configuré.
- Conserver le lockfile npm commun, `npm ci`, l'analyse des secrets et les
  scans d'images dans les checks CI; traiter toute exception comme temporaire,
  justifiée et suivie d'une issue.
- Pour toute nouvelle route de fichiers, vérifier l'autorisation tenant,
  l'isolation des réponses, le type/poids acceptés et l'absence de fuite dans
  les erreurs; les tests ne doivent jamais dépendre de données privées réelles.
