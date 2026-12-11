# Leopardo Restaurants — application web dédiée

Cette application Next.js possède son propre `package.json`, son build et son
déploiement. Elle partage le lockfile et les dépendances installées du workspace
`front/web` pour que les imports depuis `front/web/src` résolvent les mêmes
versions de React et des bibliothèques UI. `front/web` reste l’expérience
générale Leopardo avec Découvrir, Business et les parcours multi-verticales.

Le shell Restaurant réutilise les pages et le moteur public dans `../src` afin
que l’application dédiée et l’expérience générale gardent les mêmes parcours,
identité, règles métier et contrat API pendant cette première extraction.

## Démarrer localement

Pour lancer le pilote avec l’API, PostgreSQL et Redis du compose racine :

```powershell
docker compose --profile restaurant up -d --build restaurant-web
```

L’app dédiée est alors disponible sur `http://localhost:3010` et son proxy
API communique avec le service `api` sur le réseau Docker. Pour arrêter ce
profil : `docker compose --profile restaurant stop restaurant-web`.
Les courriels locaux sont capturés par Mailpit sur `http://localhost:8025`.
Le profil Restaurant fixe `API_PROXY_TIMEOUT_MS` à 45 secondes pour absorber
l’amorçage lent de Laravel sur certains bind-mounts Windows ; le proxy garde
son délai par défaut de 15 secondes dans les autres environnements.
Le healthcheck Docker de `api` vérifie volontairement le port TCP, pas la
disponibilité complète de Laravel : `docker compose ps` peut donc afficher
l’API saine avant la fin de son premier bootstrap. Après le démarrage, contrôler
le parcours HTTP réel avec `Invoke-RestMethod
http://localhost:3010/api/v1/health/ready` ; le premier appel peut prendre
quelques dizaines de secondes sur Windows.

Pour lancer uniquement le serveur Next.js sur l’hôte (sans démarrer les
dépendances) :

```powershell
Copy-Item .env.example .env.local
Push-Location ..
npm ci
Pop-Location
npm run dev
```

L’application démarre sur `http://localhost:3010`. Configure
`NEXT_PUBLIC_API_URL` pour pointer vers l’API locale ou l’environnement voulu.
Le script de démarrage synchronise automatiquement les icônes et l’image Open
Graph Restaurant depuis `../public`.

Après un build, `npm run smoke` démarre temporairement l'application et vérifie
que `/` sert l'identité Restaurant, que `/shop` et `/order` répondent, tandis
que `/business` et `/boutiques` restent absentes. La CI exécute ce contrôle
sans API ni base de données.

## Projet Vercel

- Projet de production déjà répertorié : `leopardo-resto-prod` (`prj_YMFmR1mJlS1ZjzBQ7Dx8GAzRdgx3`, voir `docs/ops/DOMAINS.md`). Vérifier et reconfigurer ce projet avant d'envisager d'en créer un autre.
- Root Directory : `front/web/restaurant-app`.
- Activer **Include source files outside of the Root Directory** : l’app importe
  le moteur partagé situé dans `front/web/src`.
- L’installation `npm ci`, lancée depuis ce dossier, utilise le lockfile
  workspace de `front/web`; le build Next reste défini par l’app Restaurant.
- Domaine : `restaurants.leopardo.app` après raccordement DNS.
- Secrets de déploiement : `VERCEL_SURFACE_RESTAURANT_TOKEN`,
  `VERCEL_SURFACE_RESTAURANT_ORG_ID`, `VERCEL_SURFACE_RESTAURANT_PROJECT_ID`.
- Variables API : `NEXT_PUBLIC_API_URL` et, si nécessaire,
  `BACKEND_API_URL` ou `API_PROXY_TARGET`.
- Renseigner aussi `NEXT_PUBLIC_SITE_URL` dans Vercel ; la production doit
  utiliser `https://restaurants.leopardo.app` pour ses canonicals et son sitemap.

Le workflow racine détecte Restaurant seul quand son code ou ses parcours
changent. Il reste en attente de déploiement tant que la configuration du projet
Vercel existant, les variables et le domaine de l'app autonome ne sont pas vérifiés ; la CI compile
déjà l'app sans dépendre de cette vérification. Les sources partagées
déclenchent les builds des surfaces concernées.

## Modèle partagé par les huit apps

Restaurant est le pilote. Les sept autres shells sont créés ou mis à jour par
`front/web/scripts/create-surface-apps.mjs`.

| Identité | Répertoire | Port local |
|---|---|---:|
| Restaurant | `restaurant-app` | 3010 |
| Retail | `retail-app` | 3011 |
| Hospitality | `hospitality-app` | 3012 |
| Trade | `trade-app` | 3013 |
| Travel | `travel-app` | 3014 |
| Pharmacy | `pharmacy-app` | 3015 |
| VTC | `vtc-app` | 3016 |
| Careers | `careers-app` | 3017 |

Depuis le dossier d'une app, `npm run dev` la démarre, `npm run build` la
compile et `npm run smoke` vérifie une route métier et le refus de `/business`.
Le build nécessite `NEXT_PUBLIC_SITE_URL` avec son domaine canonique. Chaque
app réutilise les modules métier de `front/web/src`; `front/web` conserve les
parcours marketing Découvrir et Business.

Chaque application autonome doit ensuite avoir :

1. Un shell et des layouts qui n'importent que les parcours de sa verticale.
2. Une configuration de marque, d'URL publique, de canonical, de robots et de
   sitemap propre à son domaine.
3. Un proxy API same-origin partageant le contrat backend et les protections
   de session déjà éprouvées.
4. Un smoke test avec des routes attendues en `200` et des routes d'autres
   identités attendues en `404`.
5. Un workflow CI ciblé sur l'application et ses dépendances partagées, qui
   installe le lockfile commun, compile l'application depuis sa racine puis
   exécute son smoke test.
6. Un projet et un domaine de déploiement indépendants, avec ses propres
   variables publiques et serveur-à-serveur ; les secrets ne sont jamais
   partagés via le bundle navigateur.
7. Un port local dédié qui réutilise l'API et les services locaux communs.

La configuration des domaines et les déploiements de production des huit apps
restent pour la phase suivante.
