#!/bin/bash
set -e

echo "🚀 Bootstrapping Leopardo RH Environment..."

# Check dependencies — Docker v2 (plugin compose) avec fallback v1
command -v docker >/dev/null 2>&1 || { echo >&2 "Docker is required but not installed. Aborting."; exit 1; }
if docker compose version >/dev/null 2>&1; then
    DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    DC="docker-compose"
else
    echo >&2 "Docker Compose (v2 plugin or standalone) is required but not installed. Aborting."
    exit 1
fi

# Initialize .env for API
if [ ! -f api/.env ]; then
    echo "Creating .env for API..."
    cp api/.env.example api/.env
fi

# Start infrastructure
echo "Starting infrastructure..."
$DC up -d

# Wait for DB to be ready
echo "Waiting for database..."
sleep 5

# Install Composer dependencies — le volume ./api masque le vendor/ de l'image :
# sans cette étape le conteneur boucle sur « Waiting for composer install » et
# key:generate/migrate échouent à froid (vendor/autoload.php absent) — #7978.
echo "Installing Composer dependencies..."
docker exec leopardo-api composer install --no-interaction --prefer-dist

# Run migrations and seeders
echo "Running migrations and seeds..."
docker exec leopardo-api php artisan key:generate --force
# The long-running processes load APP_KEY at startup (#10825).
$DC restart api queue scheduler
# NB: --fresh exige --force hors interaction (garde #7974) — contexte docker dev local uniquement
docker exec leopardo-api php artisan leopardo:migrate --fresh --seed --force

echo "✅ Leopardo RH is ready!"
echo "API: http://localhost:8000"
echo "Admin Dashboard: http://localhost:3000"
