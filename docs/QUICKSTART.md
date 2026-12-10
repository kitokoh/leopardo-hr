# Démarrage rapide — Leopardo

Le parcours recommandé utilise Docker Compose et fonctionne depuis un clone
neuf sous Windows, macOS ou Linux. Le portail local [`LOCAL_DEV.html`](../LOCAL_DEV.html)
rassemble ensuite les liens des surfaces et les commandes Flutter.

## Prérequis

- Docker Desktop ou Docker Engine avec Docker Compose v2.
- Git.
- Node.js >= 22.13 et npm >= 10 pour lancer les fronts sur l'hôte.
- Flutter/Dart et Melos uniquement pour lancer les applications Flutter.

## Démarrer toute la stack

Depuis PowerShell à la racine du dépôt :

```powershell
git clone https://github.com/kitokoh/leopardo-hr.git
Set-Location leopardo-hr

if (-not (Test-Path 'api/.env')) {
    Copy-Item 'api/.env.example' 'api/.env'
}

docker compose --profile full up -d --build
docker compose exec api composer install --no-interaction --prefer-dist --optimize-autoloader
docker compose exec api php artisan key:generate --force
docker compose restart api queue scheduler
docker compose exec api php artisan leopardo:migrate --seed --demo
docker compose ps
```

Le bind-mount de `api/` ne contient pas `vendor/` sur un nouveau clone. C'est
pourquoi `composer install` est une étape obligatoire avant les migrations.
La clé générée est locale et ne doit pas être partagée.

| Surface | URL |
|---|---|
| API — readiness | <http://localhost:8000/api/v1/health/ready> |
| Site public / vitrines | <http://localhost:3000> |
| Console admin | <http://localhost:3001> |
| Portail tenant | <http://localhost:3002/dashboard> |
| Mailpit | <http://localhost:8025> |

Compose publie les ports sur `127.0.0.1` uniquement. L'émulateur Android peut
joindre l'API sur `10.0.2.2:8000`. Pour les routes publiques disponibles,
ouvrir `LOCAL_DEV.html` ou consulter le [README web](../front/web/README.md).

## Démarrer uniquement l'API

Pour travailler sans les conteneurs front :

```powershell
docker compose up -d postgres redis api queue scheduler
docker compose exec api composer install --no-interaction --prefer-dist --optimize-autoloader
docker compose exec api php artisan key:generate --force
docker compose restart api queue scheduler
docker compose exec api php artisan leopardo:migrate --seed --demo
```

L'API répond sur <http://localhost:8000/api/v1/health/ready>.

## Démarrer les fronts sur l'hôte

Après avoir démarré l'API, installer les dépendances une fois :

```powershell
npm ci --prefix front/web
npm ci --prefix front/admin-dashboard
npm ci --prefix front/dashboard
if (-not (Test-Path 'front/web/.env.local')) {
    Copy-Item 'front/web/.env.local.example' 'front/web/.env.local'
}
if (-not (Test-Path 'front/dashboard/.env.local')) {
    Copy-Item 'front/dashboard/.env.local.example' 'front/dashboard/.env.local'
}
```

Lancer chaque front dans son propre terminal, depuis la racine :

```powershell
npm run web:dev       # http://localhost:3000
npm run admin:dev     # http://localhost:3001
npm run tenant:dev    # http://localhost:3002
```

Ne pas lancer les fronts natifs et le profil Compose `full` simultanément :
ils utilisent les mêmes ports locaux.

## Applications Flutter

Installer Flutter, activer le support Web et Melos, puis préparer une fois les
dépendances et les fichiers générés :

```powershell
dart pub global activate melos
Set-Location front/mobile_apps
melos bootstrap
melos run gen
melos run l10n
```

Ensuite lancer l'app choisie avec la commande affichée dans le portail local.
Les aperçus web sont optionnels et peuvent dépendre du support Web de chaque
plugin. `leopardo_accounting` est Android uniquement. Sous Windows, activer le
**Developer Mode** si Flutter signale que les liens symboliques sont requis.
Un SDK/émulateur Android n'est nécessaire que pour les apps ou plugins natifs.

## Migrations tenant

Utiliser `leopardo:migrate`, et non `artisan migrate` : la commande orchestre
les migrations publiques et tenant dans le bon ordre et avec le bon
`search_path`. Voir [l'architecture multi-tenant](../docs/architecture/MULTITENANCY.md).
