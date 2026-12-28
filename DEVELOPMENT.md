# Development Guide — Leopardo

Guide pour les nouveaux contributeurs. Pour les regles agent/CI, voir `AGENTS.md`.

## Prerequisites

- **Docker** >= 24 + **Docker Compose** v2
- **Node.js** >= 20 (pour le dashboard admin et la vitrine Next.js)
- **PHP** >= 8.4.1 + Composer >= 2.6 (pour le backend Laravel — le lock Composer contient des composants Symfony 8.x qui exigent PHP 8.4.1+, cf. issue #3819)
- **Flutter** >= 3.22 (pour l'application mobile)
- **PostGIS** (obligatoire pour le backend) — la migration `enable_postgis_extension`
  active l'extension `postgis` : colonnes `geography(Point, 4326)`, index GIST et
  fonctions `ST_*` du core geospatial. Une image `postgres:16` nue **ne la fournit
  pas** et la migration echoue. Utilisez l'image `postgis/postgis:16-3.5-alpine`
  (celle de `docker-compose.yml`) ou, sur un PostgreSQL hote Debian/Ubuntu :
  `sudo apt install postgresql-16-postgis-3`.

### Session d'agent sans root (image sans PHP) — issue #7585

L'image d'agent ne porte ni PHP ni composer. Sans eux, les checks requis
`PHPStan — Strict` et les gardes PHP ne peuvent pas être rejoués localement :
chaque itération coûte un cycle CI de 10 à 20 min. Un script les reconstitue,
**sans root** et sans rien installer dans `/` :

```bash
# 1. installer (idempotent — relancer ne re-télécharge rien)
bash dev-hub/tools/bootstrap-local-php.sh

# 2. activer dans la session courante
source "${XDG_CACHE_HOME:-$HOME/.cache}/leopardo/php/env.sh"

# 3. rejouer la commande EXACTE du check requis
cd api && composer install --no-interaction --prefer-dist --optimize-autoloader
cd api && vendor/bin/phpstan analyse --configuration=phpstan-strict.neon --memory-limit=1G --no-progress
```

Diagnostic à tout moment : `bash dev-hub/tools/bootstrap-local-php.sh --check`.

Deux points valent d'être connus avant de déboguer ce script :

- **`PHPRC` est indispensable.** Composer relance PHP pour ses scripts
  (`@php artisan package:discover`) via `PHP_BINARY`, **sans propager le `-c`**
  qui l'a lancé. Sans `PHPRC`, l'enfant démarre sans `php.ini` : ni `tokenizer`
  ni `mbstring`, et l'échec est trompeur (`Call to undefined function
  NunoMaduro\Collision\token_get_all()`, enveloppé dans Whoops). Le `env.sh`
  généré pose donc `PHPRC`, et les shims `php`/`composer` le posent eux-mêmes.
- **`zip` peut manquer** (`libzip.so.4` absent du système) — ce n'est pas
  bloquant : `api/composer.json` n'exige aucune `ext-*`, et composer retombe sur
  la commande `unzip`. Le script écarte l'extension et le dit.

## Quick Start (Docker)

```bash
# 1. Clone the repo
git clone https://github.com/kitokoh/leopardo-hr.git
cd leopardo-hr

# 2. Copy environment
cp api/.env.example api/.env

# 3. Start all services
make install      # = docker compose up -d --build + migrate + seed
# OR manually:
docker compose up -d --build
docker compose exec api composer install --no-interaction --prefer-dist
docker compose exec api php artisan key:generate --force
docker compose restart api queue scheduler
docker compose exec api php artisan leopardo:migrate --seed

# 4. Access
# Backend API:      http://localhost:8000/api/v1/health
# Admin dashboard:  http://localhost:5173 (after npm run dev)
# Vitrine Next.js:  http://localhost:3000 (after npm run dev)
```

### API locale : distinguer le moteur Docker, le port TCP et l’application prête (#10775)

Le `healthcheck` de `api` dans `docker-compose.yml` est une **sonde TCP** :
`fsockopen('127.0.0.1', 8000)`. Il confirme qu’un processus accepte les
connexions sur le port; il ne lance pas Laravel et ne prouve pas que la base
est accessible. Sa configuration est `start_period: 30s`, `interval: 30s`,
`timeout: 5s`, `retries: 3`.

| État | Contrôle en lecture seule | Ce que le résultat prouve |
|---|---|---|
| Moteur absent ou injoignable | `docker info` | Si cette commande échoue, aucun état de conteneur ni d’application n’a été mesuré. |
| Conteneur API arrêté / en démarrage | `docker compose ps --all api` | `running` décrit le conteneur, pas la disponibilité HTTP. |
| Port du serveur ouvert | statut `healthy` de `docker compose ps --all api` ou `docker inspect --format '{{.State.Health.Status}}' leopardo-api` | La sonde TCP passe; la readiness métier reste à vérifier. |
| Application prête | `GET http://localhost:8000/api/v1/health/ready` renvoie HTTP 200 et `status: ok` | L’application répond et son contrôle de dépendance DB passe. |

`GET /up` est un contrôle HTTP Laravel, pas le `healthcheck` Docker et pas
la readiness métier. Sur le poste Windows avec bind mount, le relevé du
26 décembre 2026 (voir le [plan Verinox](docs/architecture/VERINOX_DEVELOPMENT_PLAN.md))
a mesuré trois réponses HTTP 200 à `/up` en **32,157 s, 22,702 s et 20,975 s**;
`/api/v1/health/ready` n’a pas répondu dans la fenêtre de 50 s. Ces valeurs
décrivent ce relevé, pas une garantie de démarrage ni un budget de timeout :
le port TCP pouvait être ouvert alors que la readiness HTTP restait lente.

Pour refaire la mesure sans écrire ni réinitialiser de données, vérifier
d’abord que `docker info` et `docker compose ps --all api` répondent, puis exécuter
uniquement ces GET (trois essais par route, le premier représentant le
démarrage à froid si le serveur vient de démarrer) :

```powershell
$routes = @('/up', '/api/v1/health/ready')
foreach ($route in $routes) {
  1..3 | ForEach-Object {
    curl.exe --silent --show-error --max-time 60 -o NUL `
      -w "$route attempt=$_ http=%{http_code} duration_s=%{time_total}`n" `
      "http://localhost:8000$route"
  }
}
```

Ne pas utiliser `make destroy`, `docker compose down -v` ni une migration
`--fresh` pour ce diagnostic. Ne pas remplacer la sonde TCP par une sonde HTTP
ni élargir ses délais sur la seule base d’un relevé isolé.

> **Recette sur un environnement déployé (issue #7304)** : un environnement peut
> répondre `200` en servant un commit vieux de 50 PR. Avant toute campagne QA,
> vérifiez que la version **réellement servie** est celle de `main` :
>
> ```bash
> dev-hub/tools/check-deploy-drift.sh --url "$DEV_API_BASE_URL" --expect origin/main --label dev
> ```
>
> `0` = aligné, `1` = dérive (le script nomme les deux SHAs), `2` = environnement
> injoignable. Runbook : `docs/ops/RENDER_DEV_ALIGNMENT.md`.

### Santé de l’API locale (issue #10775)

La santé Docker et la readiness HTTP répondent à deux questions différentes :

- `docker compose ps api` indique si le conteneur est **healthy** selon une
  connexion TCP au port 8000. Le contrôle Compose appelle `fsockopen` avec un
  délai de 5 secondes, toutes les 30 secondes, après une période initiale de
  30 secondes. Il ne lance pas Laravel et ne vérifie ni PostgreSQL ni Redis.
- `GET /up` passe par le point de santé Laravel et peut mesurer le coût du
  démarrage de l’application.
- `GET /api/v1/health/live` vérifie que l’application répond.
- `GET /api/v1/health/ready` vérifie la disponibilité des dépendances critiques
  avant d’envoyer du trafic métier.

Le démarrage du conteneur attend `api/vendor/autoload.php`, puis lance
`php artisan serve`. Sur un nouveau clone, installez d’abord Composer avec le
parcours de [QUICKSTART.md](docs/QUICKSTART.md). Le TCP peut alors passer à
**healthy** avant que les contrôles HTTP aient fini leur premier démarrage.

Pour diagnostiquer sans confondre ces états, lisez d’abord les informations
locales, puis mesurez les routes HTTP **l’une après l’autre** :

```powershell
docker info --format '{{.ServerVersion}}'
docker compose ps --all api postgres redis
docker compose logs --tail=100 api
docker compose exec api sh -lc 'test -f vendor/autoload.php && echo "Composer prêt" || echo "Composer absent"'

curl.exe -sS -o NUL -w "HTTP %{http_code}; durée %{time_total}s" --max-time 60 http://localhost:8000/up
curl.exe -sS -w "\nHTTP %{http_code}; durée %{time_total}s" --max-time 60 http://localhost:8000/api/v1/health/ready
```

Si `docker info` échoue, vérifier le moteur et le contexte Docker. Si un service
est absent, arrêté ou en cours de reprise, régler ce point avant les GET.
N’exécutez pas ces deux requêtes en parallèle et évitez de relancer `/up` en
boucle : le serveur de développement peut n’avoir qu’un worker PHP, que le
bootstrap Laravel occupe pendant un premier appel lent. Une réponse TCP
**healthy** n’est donc pas la preuve que l’API métier est prête. Si la readiness
expire, conservez les durées et les logs; ne remplacez pas la sonde TCP Compose
par une sonde HTTP sans nouvelle mesure.

Mesure historique sur Docker Desktop Windows (26 décembre 2026) : après que le
healthcheck TCP indiquait **healthy**, trois appels `/up` ont pris 32,157 s,
22,702 s et 20,975 s; `/api/v1/health/ready` n’a pas répondu avant le délai
client de 50 s. Ce sont des observations d’incident, pas un délai de démarrage
garanti ni une cible acceptable.

Nouvelle mesure en lecture seule (28 décembre 2026) sur le conteneur partagé
`leopardo-api`, déjà démarré — ce n’était pas un démarrage à froid du checkout
courant : Docker l’indiquait `running/healthy`; le premier `/up` a répondu 200
en 37,335 s, le suivant en 21,424 s, et `/api/v1/health/ready` a expiré après
60,003 s sans réponse HTTP. L’inspection Compose a ensuite montré que les
conteneurs PostgreSQL et Redis requis étaient arrêtés : **healthy TCP sur l’API
ne veut pas dire ready quand ses dépendances sont arrêtées**.

Après le démarrage des deux dépendances, PostgreSQL a mis environ 20 minutes
à accepter les connexions. Le premier GET readiness a encore expiré à 60 s.
Le serveur a journalisé 5 min 11 s pour cette requête. Une fois le worker
libre, les GET séquentiels readiness, `/up`, readiness ont répondu 200 en
23,311 s, 19,093 s et 7,525 s. Aucune migration ni relance de l’API partagée
n’a été nécessaire. Un délai client expiré ne libère pas forcément le serveur.

Pour un checkout existant où `docker compose ps --all api postgres redis`
montre les dépendances arrêtées, démarrez seulement les services manquants avec
`docker compose start postgres redis`, attendez l’état **healthy** de
PostgreSQL, puis reprenez la mesure HTTP. N’utilisez pas `down -v` pour ce
diagnostic.

#### Vérifier la file réellement utilisée en local (#10825)

La réponse de `/api/v1/health/ready` doit avoir `failed_checks: []`,
`checks.redis.status: "pong"` et `checks.queue.driver: "redis"` pour la
configuration Compose du dépôt. Un HTTP 200 avec `driver: "database"` indique
que le serveur peut déposer les tâches sur une autre file que le worker Redis.
Ce contrôle ne prouve pas la livraison d’un message.

La commande Compose utilise `artisan serve --no-reload` pour transmettre
l’environnement au processus HTTP. Pour adopter la nouvelle commande sur un
poste existant, une fois les dépendances saines et l’API libre, exécuter
`docker compose up -d --no-deps api` depuis le projet Compose concerné.
Un simple restart reprendrait l’ancienne commande. Après une modification
ultérieure de `api/.env`, redémarrer les processus concernés pour relire les
valeurs. Les tâches déjà en base ne sont pas transférées automatiquement.

### Migration d'un poste dev existant (issues #7996 / #8018)

Trois pièges après le passage des images dev en non-root et des ports en
loopback (#7847 / #7996) :

- **`POSTGRES_PASSWORD` ne s'applique qu'au PREMIER `initdb`.** Le mot de passe
  est écrit dans le volume `pgdata` à sa création : le changer dans
  `.env`/le compose ne le met pas à jour sur un volume existant, et le service
  `api` tente alors le NOUVEAU mot de passe → `password authentication failed`
  (le conteneur postgres, lui, n'écoute pas la variable après l'initdb). Volume
  déjà initialisé avec l'ancien `secret` : soit garder ce mot de passe
  (`POSTGRES_PASSWORD=secret` dans l'environnement ou dans un `.env` racine, non
  versionné), soit recréer le volume et repartir d'une base neuve
  (`make destroy` = `docker compose down -v`, puis `make install`).
- **`api/vendor` et `api/storage` appartiennent à root.** Si la stack a tourné
  avant #7996 (images root), les fichiers créés dans le bind-mount `./api` sont
  root-owned et l'utilisateur non-root `leopardo` (uid 1000) de l'image ne peut
  plus écrire (composer, logs, cache). Remède :
  `sudo chown -R $(id -u):$(id -g) api/`. Si l'uid de l'hôte n'est pas 1000,
  alignez aussi l'image : `APP_UID=$(id -u) APP_GID=$(id -g) docker compose up -d --build`.
- **Perte de l'accès LAN.** Depuis #7847/#7996, TOUS les ports de dev (api 8000,
  dashboard 3000, web 3001, postgres, redis, mailpit) sont publiés sur
  `127.0.0.1` uniquement : un téléphone ou une tablette du réseau local ne peut
  plus joindre la stack via l'IP de la machine (c'est volontaire — les mots de
  passe de dev sont publics sur ce compose). Workaround local et non versionné,
  `docker-compose.override.yml` à la racine du dépôt :

  ```yaml
  # Republie le port sur toutes les interfaces. `!override` (Compose >= 2.24)
  # REMPLACE la liste `ports` du compose principal ; avec un Compose plus ancien
  # (listes concaténées), utilisez un port hôte distinct, ex. "8001:8000"
  # (joignable via http://<ip-de-la-machine>:8001).
  services:
    api:
      ports: !override
        - "8000:8000"
  ```

  Dupliquez le bloc pour les autres services utiles (dashboard, web…). À
  réserver aux réseaux de confiance : cette stack de dev n'a pas de secrets.

## Setup natif (sans Docker) — issue #10079

Le parcours Docker ci-dessus est le chemin recommandé. Cette section décrit le
parcours **natif** (PHP sur l'hôte, PostgreSQL et Redis locaux), pour les postes
où Docker n'est pas disponible ou coûte trop cher.

### 1. Prérequis système

| Composant | Version | Pourquoi |
|---|---|---|
| PHP | **>= 8.4.1** | le `composer.lock` contient des composants Symfony 8.x (#3819) |
| Extensions PHP | `pdo_pgsql`, `pgsql`, `mbstring`, `zip`, `gd`, `bcmath`, `intl`, `redis` | `composer install` échoue sans elles |
| PostgreSQL | **16** | version de référence (`postgis/postgis:16-3.5` en CI) |
| **PostGIS** | **3.x — OBLIGATOIRE** | la migration `enable_postgis_extension` crée des colonnes `geography(Point, 4326)` et des index GIST. Une `postgres:16` nue **ne la fournit pas** et la migration échoue |
| Redis | 7 | cache, sessions, files d'attente |
| Binaires | `pdftotext` (poppler-utils), `antiword`, `catdoc`, `psql` | extraction de CV (ATS) et test de bascule RLS — sans eux, des tests se **sautent silencieusement** |

Sur Debian/Ubuntu :

```bash
sudo apt install -y php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-zip \
  php8.4-gd php8.4-bcmath php8.4-intl postgresql-16 postgresql-16-postgis-3 \
  redis-server poppler-utils antiword catdoc postgresql-client
```

> Le paquet `postgresql-16-postgis-3` est celui de la **distribution**. Si votre
> dépôt n'en propose pas, utilisez le dépôt PGDG
> (`postgresql.org/download/linux/debian/`) — c'est la seule façon d'obtenir
> PostGIS pour PostgreSQL 16 sur une Debian stable ancienne.

### 2. Rôles et bases PostgreSQL

Le dépôt utilise **deux rôles distincts**, et cette séparation n'est pas
cosmétique : `leopardo_user` est le rôle **applicatif** sur lequel les politiques
RLS sont évaluées, `leopardo` est le propriétaire des objets.

```bash
sudo -u postgres psql <<'SQL'
-- Rôle propriétaire (migrations, DDL)
CREATE ROLE leopardo LOGIN PASSWORD 'leopardo-dev-local-only';

-- Rôle applicatif (RLS) — voir RlsAppRoleBootstrapTest
CREATE ROLE leopardo_user LOGIN PASSWORD 'leopardo_pass_test';

-- Base de développement
CREATE DATABASE leopardo OWNER leopardo;

-- Base de test (phpunit.xml attend exactement ces valeurs)
CREATE DATABASE leopardo_test OWNER leopardo_user;
SQL
```

Extensions — les migrations les créent elles-mêmes (`CREATE EXTENSION IF NOT
EXISTS`), mais le rôle doit en avoir le droit. Sur une base de dev, le plus
simple est de les activer une fois en superutilisateur :

```bash
sudo -u postgres psql -d leopardo      -c 'CREATE EXTENSION IF NOT EXISTS postgis;'
sudo -u postgres psql -d leopardo      -c 'CREATE EXTENSION IF NOT EXISTS "uuid-ossp";'
sudo -u postgres psql -d leopardo      -c 'CREATE EXTENSION IF NOT EXISTS pgcrypto;'
sudo -u postgres psql -d leopardo      -c 'CREATE EXTENSION IF NOT EXISTS pg_trgm;'
# idem sur leopardo_test
```

### 3. Paramètres PostgreSQL que la suite de tests exige

Deux réglages ne peuvent **pas** être posés par une requête : ils sont alloués
au démarrage du postmaster. Sans eux, la suite Feature échoue en
`SQLSTATE[53200] Out of shared memory` (#8004) ou pend indéfiniment (#7660).

```bash
sudo -u postgres psql -c "ALTER SYSTEM SET max_locks_per_transaction = 512;"
sudo systemctl restart postgresql
# Vérification NON tautologique : la valeur effective, pas la commande
sudo -u postgres psql -tAc 'SHOW max_locks_per_transaction;'   # doit afficher 512
```

Les timeouts de verrou sont posés au niveau du **rôle** (ils s'appliquent alors
aussi aux bases par worker créées par paratest) :

```bash
sudo -u postgres psql -d postgres <<'SQL'
ALTER ROLE leopardo_user SET lock_timeout = '150s';
ALTER ROLE leopardo_user SET idle_in_transaction_session_timeout = '120s';
ALTER ROLE leopardo_user SET statement_timeout = '300s';
SQL
```

### 4. Schémas de migration

`leopardo:migrate` crée `shared_tenants` lui-même. Pour la base de **test**, le
dépôt s'attend à ce que les deux dépôts de migration existent déjà (c'est ce que
fait l'action CI `setup-backend-db`) :

```bash
psql -U leopardo_user -d leopardo_test <<'SQL'
CREATE SCHEMA IF NOT EXISTS shared_tenants;
CREATE TABLE IF NOT EXISTS public.migrations (
  id serial PRIMARY KEY, migration varchar(255) NOT NULL, batch integer NOT NULL);
CREATE TABLE IF NOT EXISTS shared_tenants.migrations (
  id serial PRIMARY KEY, migration varchar(255) NOT NULL, batch integer NOT NULL);
SQL
```

### 5. Démarrer l'API

```bash
cd api
cp .env.example .env          # valeurs de dev local, aucune édition nécessaire
composer install
php artisan key:generate
php artisan leopardo:migrate --seed --demo

php artisan serve             # http://localhost:8000
curl -s http://localhost:8000/api/v1/health   # {"status":"ok",...}
```

> `.env.example` est un exemple de **développement local** : `APP_ENV=local`,
> `APP_DEBUG=true`, `DB_HOST=127.0.0.1`, `REDIS_HOST=127.0.0.1`,
> `SESSION_SECURE_COOKIE=false`. La production n'utilise jamais ce fichier —
> chaque tier Render injecte ses propres variables (`render.yaml`).

### 6. Lancer les tests

```bash
cd api
php artisan test --testsuite=Unit
php artisan test --testsuite=FeatureMvpFixture --parallel --processes=4
php artisan test --testsuite=FeatureRest --parallel --processes=4
```

`phpunit.xml` fixe déjà `DB_HOST=127.0.0.1`, `DB_DATABASE=leopardo_test`,
`DB_USERNAME=leopardo_user`, `DB_PASSWORD=leopardo_pass_test` : si vous avez suivi
l'étape 2, rien d'autre à configurer.

### 7. Diagnostic

| Symptôme | Cause | Remède |
|---|---|---|
| `could not open extension control file ".../postgis.control"` | PostGIS absent | étape 1 |
| `SQLSTATE[53200] Out of shared memory` | `max_locks_per_transaction` trop bas | étape 3 |
| `password authentication failed for user "leopardo"` | rôle absent ou mot de passe différent | étape 2 |
| `relation "public.companies" does not exist` | migrations non jouées | `php artisan leopardo:migrate` |
| tests qui « passent » sans rien tester | `pdftotext`/`psql` absents → tests sautés | étape 1 |

## Project Structure

```
leopardo-hr/
├── api/                    # Backend Laravel 12 (^12.60)
│   ├── app/
│   ├── config/
│   ├── database/migrations/
│   ├── routes/
│   └── tests/
├── front/
│   ├── admin-dashboard/    # Vue.js 3.4 + Pinia + Tailwind (plateforme admin)
│   ├── web/                # Next.js 16 (vitrine + blog + SEO)
│   └── mobile_apps/        # Apps Flutter (leopardo_core, leopardo_employee, leopardo_manager, leopardo_hr, leopardo_marketing, leopardo_accounting, leopardo_platform_admin, leopardo_travel_agent)
├── docker-compose.yml
├── Makefile
├── .devcontainer/          # VS Code DevContainer
└── docs/
    ├── archive/PLAN_ACTION/ # Plans d'action historiques (clos, voir PLAN_ACTION2/)
    └── api/                # Documentation OpenAPI
```

## Backend (Laravel)

```bash
cd api

# Install dependencies
composer install

# Run migrations (public + tenant schemas — see note below)
php artisan leopardo:migrate --seed

# Run tests
php artisan test
# Or specific suite:
php artisan test --filter=PayrollControllerTest

# Static analysis
./vendor/bin/phpstan analyse --memory-limit=512M

# Code style
./vendor/bin/pint --test
./vendor/bin/pint  # fix
```

> **Pourquoi `leopardo:migrate` et pas `artisan migrate` ?**
> Leopardo utilise un modele multi-tenant hybride a deux schemas PostgreSQL : `public`
> (tables partagees) et `shared_tenants` (tables metier : employes, contrats, paie, presence...).
> `artisan migrate` seul ne lit que `database/migrations/` a la racine et **ne cree jamais le
> schema `shared_tenants`**. La commande custom `leopardo:migrate` (voir `api/routes/console.php`)
> bascule le `search_path` et joue les migrations `database/migrations/public/` puis
> `database/migrations/tenant/` dans le bon ordre. Utilisez toujours `leopardo:migrate` (avec
> `--fresh`/`--seed`/`--demo` au besoin) en local, jamais `migrate`/`migrate:fresh` nu — voir
> `docs/architecture/MULTITENANCY.md` pour le detail du modele.

### Environment Variables

Key variables for `api/.env`:

| Variable | Description | Default |
|----------|-------------|---------|
| `DB_CONNECTION` | Database driver | `pgsql` |
| `DB_HOST` | Database host | `127.0.0.1` |
| `SENTRY_LARAVEL_DSN` | Sentry APM DSN | _(optional)_ |
| `SENTRY_TRACES_SAMPLE_RATE` | Performance trace rate | `0.2` |
| `LOG_SLACK_WEBHOOK_URL` | Slack alerting webhook | _(optional)_ |
| `LOG_DISCORD_WEBHOOK_URL` | Discord alerting webhook | _(optional)_ |

## Admin Dashboard (Vue.js)

```bash
cd front/admin-dashboard

npm install
npm run dev       # http://localhost:5173
npm run build     # Production build
npm run lint      # ESLint
```

### Conventions

- Vue 3 Composition API with `<script setup>`
- Tailwind CSS for styling
- `@heroicons/vue/24/outline` for icons
- Axios via `src/services/api.js` (auto token injection)
- Pinia stores in `src/stores/`
- Views in `src/views/`, components in `src/components/`

## Vitrine (Next.js)

```bash
cd front/web

npm install
npm run dev       # http://localhost:3000
npm run build
```

### Blog Articles

Blog articles are MDX files in `src/content/blog/`. Each file needs frontmatter:

```md
---
title: "Mon article"
date: "2026-01-15"
author: "Nom Auteur"
excerpt: "Description courte"
tags: ["rh", "paie"]
---

Content here...
```

## Mobile (Flutter)

Voir [`front/mobile_apps/README.md`](front/mobile_apps/README.md) pour le detail par app
(`leopardo_core`, `leopardo_employee`, `leopardo_manager`, `leopardo_hr`, `leopardo_marketing`, `leopardo_platform_admin`).

```bash
cd front/mobile_apps/leopardo_employee

flutter pub get
flutter analyze
flutter test
flutter build apk --release
```

### Architecture

- **Riverpod** for state management (`FutureProvider`, `StateNotifier`)
- **GoRouter** for navigation
- **Dio** HTTP client via `core/api/api_client.dart`
- Feature-based structure: `features/{name}/data/`, `providers/`, `screens/`

## Running Tests

```bash
# Backend (from repo root)
make test
# Or: cd api && php artisan test

# Admin dashboard
cd front/admin-dashboard && npm test

# Mobile (par app, ex. leopardo_employee)
cd front/mobile_apps/leopardo_employee && flutter test
```

## CI/CD

GitHub Actions workflows:

| Workflow | Trigger | Checks |
|----------|---------|--------|
| `tests.yml` | `api/**` changes | PHPUnit/Pest, PHPStan, Pint, sécurité backend (pas de job front — admin-dashboard couvert par `web-ci.yml`) |
| `coverage-gate.yml` | `api/**` changes | Coverage >= threshold — informatif, **non requis au merge** depuis #6928 (reste exigé à la release, voir `BRANCH_PROTECTION_REQUIRED.md`) |
| `mobile-apps-ci.yml` | `front/mobile_apps/**` changes | Flutter analyze + test + APK |
| `web-ci.yml` | `front/admin-dashboard/**` changes | ESLint + Vite build |
| `web-marketing-ci.yml` | `front/web/**` changes | Lint + Next.js build |
| `deploy-staging.yml` | Merge to `main` | Auto deploy staging |
| `e2e-staging.yml` | `workflow_run` après « Deploy - Leopardo » (`deploy-main.yml`) | Smoke E2E Playwright (nom historique ; contenu « Prod Smoke ») |
| `release.yml` | Git tag `v*` | GitHub Release (mobile APKs are built/distributed separately by `mobile-distribute.yml`) |

> Il n'existe pas de fichier `backend.yml` distinct dans `.github/workflows/` : les checks backend PHPUnit/PHPStan/Pint sont dans `tests.yml`.

## Contributing

1. Fork the repo
2. Create a branch from `main`: `git checkout -b feat/my-feature`
3. Make changes, add CHANGELOG entry
4. Push and create a PR
5. Wait for CI checks to pass
6. Request review

### Good First Issues

Look for issues labeled [`good first issue`](https://github.com/kitokoh/leopardo-hr/labels/good%20first%20issue) for beginner-friendly tasks.

## Architecture Decisions

- **Multi-tenant** : Each company gets its own PostgreSQL schema
- **RBAC** : Role-based access with `admin`, `super_admin`, `manager` (principal/rh/departement/superviseur), `employee`
- **Payroll** : Country-specific rules via `AbstractCountryRules` (DZ, MA, SN, TR supported)
- **AI** : `App\AI\Orchestrator` for LLM routing (not `AIOrchestrator` — see AGENTS.md)
