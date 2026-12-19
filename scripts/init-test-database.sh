#!/usr/bin/env bash
# init-test-database.sh — initialise (ou répare) la base de test locale
# `leopardo_test` attendue par api/phpunit.xml :
#   DB_HOST=127.0.0.1  DB_DATABASE=leopardo_test
#   DB_USERNAME=leopardo_user  DB_PASSWORD=leopardo_pass_test
#
# Pourquoi ce script : le script d'init de l'image postgres
# (api/docker/postgres/init/01-create-testing-database.sql) ne tourne qu'à la
# création d'un volume pgdata neuf. Sur un volume existant, il manquait :
#   - l'extension PostGIS dans leopardo_test (migration enable_postgis_extension) ;
#   - un rôle leopardo_user superutilisateur comme en CI, sinon les tests
#     Restaurant échouent sur les politiques RLS
#     (SQLSTATE 42501 new row violates row-level security policy).
#
# Idempotent : réexécutable sans perte de données (ne supprime jamais la base).
#
# Usage :
#   ./scripts/init-test-database.sh
#   docker compose exec api php artisan test tests/Feature/Restaurant/RestaurantIsolationTest.php
#
# Variables surchargeables : PG_SERVICE, PG_OWNER, TEST_DB, TEST_ROLE, TEST_PASSWORD.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if docker compose version >/dev/null 2>&1; then
    DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then
    DC="docker-compose"
else
    echo "ERREUR : Docker Compose (v2 ou standalone) est requis." >&2
    exit 1
fi

PG_SERVICE="${PG_SERVICE:-postgres}"
PG_OWNER="${PG_OWNER:-leopardo}"
TEST_DB="${TEST_DB:-leopardo_test}"
TEST_ROLE="${TEST_ROLE:-leopardo_user}"
TEST_PASSWORD="${TEST_PASSWORD:-leopardo_pass_test}"

# Démarre PostgreSQL s'il ne tourne pas, puis attend qu'il réponde.
$DC up -d "$PG_SERVICE" >/dev/null
for _ in $(seq 1 30); do
    if $DC exec -T "$PG_SERVICE" pg_isready -U "$PG_OWNER" -d postgres >/dev/null 2>&1; then
        break
    fi
    sleep 1
done
if ! $DC exec -T "$PG_SERVICE" pg_isready -U "$PG_OWNER" -d postgres >/dev/null 2>&1; then
    echo "ERREUR : PostgreSQL ($PG_SERVICE) ne répond pas." >&2
    exit 1
fi

psql_super() {
    $DC exec -T "$PG_SERVICE" psql -U "$PG_OWNER" -v ON_ERROR_STOP=1 -X -q "$@"
}

# 1) Rôle de test : SUPERUSER comme en CI (le conteneur de tests.yml se connecte
#    avec le rôle POSTGRES_USER, superutilisateur). Sur ce postgres local, seul
#    `leopardo` est superutilisateur à l'initdb : le rôle de test doit l'être
#    aussi, sinon les politiques RLS bloquent les insertions des tests.
psql_super -d postgres -v test_role="$TEST_ROLE" -v test_password="$TEST_PASSWORD" -v test_db="$TEST_DB" <<'SQL'
SELECT format('CREATE ROLE %I LOGIN SUPERUSER PASSWORD %L', :'test_role', :'test_password')
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'test_role')
\gexec
SELECT format('ALTER ROLE %I LOGIN SUPERUSER PASSWORD %L', :'test_role', :'test_password')
\gexec
-- Timeouts de verrou posés au niveau du rôle (cf. .github/actions/setup-backend-db) :
-- évite qu'un test bloque indéfiniment un verrou.
SELECT format('ALTER ROLE %I SET lock_timeout = ''150s''', :'test_role')
\gexec
SELECT format('ALTER ROLE %I SET idle_in_transaction_session_timeout = ''120s''', :'test_role')
\gexec
SELECT format('ALTER ROLE %I SET statement_timeout = ''300s''', :'test_role')
\gexec

-- 2) Base de test (créée si absente, jamais supprimée).
SELECT format('CREATE DATABASE %I OWNER %I', :'test_db', :'test_role')
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = :'test_db')
\gexec
SELECT format('ALTER DATABASE %I OWNER TO %I', :'test_db', :'test_role')
\gexec
SELECT format('GRANT ALL PRIVILEGES ON DATABASE %I TO %I', :'test_db', :'test_role')
\gexec
SQL

# 3) Extensions dans la base de test (PostGIS est obligatoire ; les autres sont
#    utilisées par les migrations). Créées en superutilisateur.
psql_super -d "$TEST_DB" <<'SQL'
CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
SQL

# 4) Schémas et dépôts de migration attendus par le harnais de test
#    (cf. DEVELOPMENT.md §4 et .github/actions/setup-backend-db).
$DC exec -T "$PG_SERVICE" psql -U "$TEST_ROLE" -d "$TEST_DB" -v ON_ERROR_STOP=1 -X -q <<'SQL'
CREATE SCHEMA IF NOT EXISTS shared_tenants;
CREATE TABLE IF NOT EXISTS public.migrations (
    id serial PRIMARY KEY,
    migration varchar(255) NOT NULL,
    batch integer NOT NULL
);
CREATE TABLE IF NOT EXISTS shared_tenants.migrations (
    id serial PRIMARY KEY,
    migration varchar(255) NOT NULL,
    batch integer NOT NULL
);
SQL

# 5) Vérification non tautologique : lire l'état réel, pas la sortie des commandes.
ROLE_SUPER="$($DC exec -T "$PG_SERVICE" psql -U "$PG_OWNER" -d postgres -tAX -c "SELECT rolsuper FROM pg_roles WHERE rolname = '$TEST_ROLE'")"
HAS_POSTGIS="$($DC exec -T "$PG_SERVICE" psql -U "$PG_OWNER" -d "$TEST_DB" -tAX -c "SELECT count(*) FROM pg_extension WHERE extname = 'postgis'")"
DB_EXISTS="$($DC exec -T "$PG_SERVICE" psql -U "$PG_OWNER" -d postgres -tAX -c "SELECT count(*) FROM pg_database WHERE datname = '$TEST_DB'")"

if [ "$DB_EXISTS" != "1" ] || [ "$ROLE_SUPER" != "t" ] || [ "$HAS_POSTGIS" != "1" ]; then
    echo "ECHEC : db=$TEST_DB($DB_EXISTS) role=$TEST_ROLE(super=$ROLE_SUPER) postgis($HAS_POSTGIS)" >&2
    exit 1
fi

echo "OK : base $TEST_DB prête (rôle $TEST_ROLE superutilisateur, extension PostGIS active)."
echo "Lancer un test : docker compose exec api php artisan test tests/Feature/Restaurant/"
