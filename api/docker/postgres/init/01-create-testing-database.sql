-- Base de test locale (phpunit.xml : leopardo_test / leopardo_user / leopardo_pass_test).
-- Joué uniquement à la création d'un volume pgdata neuf ; sur un volume existant,
-- utiliser scripts/init-test-database.sh (idempotent).
--
-- Le rôle de test est SUPERUSER comme en CI (le service container PostgreSQL de
-- tests.yml crée `leopardo_user` via POSTGRES_USER, donc superutilisateur) : les
-- tests insèrent des lignes dans des tables sous RLS sans contexte tenant.
DO
$$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_roles
        WHERE rolname = 'leopardo_user'
    ) THEN
        CREATE ROLE leopardo_user LOGIN SUPERUSER PASSWORD 'leopardo_pass_test';
    ELSE
        ALTER ROLE leopardo_user LOGIN SUPERUSER PASSWORD 'leopardo_pass_test';
    END IF;
END
$$;

SELECT 'CREATE DATABASE leopardo_test OWNER leopardo_user'
WHERE NOT EXISTS (
    SELECT 1
    FROM pg_database
    WHERE datname = 'leopardo_test'
)\gexec

GRANT ALL PRIVILEGES ON DATABASE leopardo_test TO leopardo_user;

\connect leopardo_test

-- PostGIS est obligatoire (migration enable_postgis_extension : geography(Point, 4326),
-- index GIST, fonctions ST_*). Les autres extensions sont utilisées par les migrations.
CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
