#!/usr/bin/env bash
# Run from any directory with Docker. Never forward a host URL or mount a host database.
set -euo pipefail
drill="$(cd "$(dirname "$0")/../../scripts" && pwd)/backup_drill.sh"
docker run --rm -i --network none --user postgres --entrypoint bash \
  --mount "type=bind,src=$drill,dst=/drill.sh,readonly" \
  postgres:16-bookworm -seu -o pipefail <<'BASH'
# A private Unix socket is the only way into this disposable cluster.
work="$(mktemp -d)"
export PGHOST="$work" PGDATA="$work/data" PGUSER=postgres
initdb -D "$PGDATA" --auth-local=trust --auth-host=reject --no-locale >/dev/null
pg_ctl -D "$PGDATA" -l "$work/server.log" -o "-k $work -c listen_addresses=''" -w start
trap 'pg_ctl -D "$PGDATA" -m fast -w stop' EXIT
createdb drill_source
createdb drill_target
psql -X -v ON_ERROR_STOP=1 -d drill_source <<'SQL'
CREATE SCHEMA shared_tenants;
CREATE TABLE public.companies (id integer PRIMARY KEY);
CREATE TABLE public.plans (id integer PRIMARY KEY);
CREATE TABLE public.super_admins (id integer PRIMARY KEY);
CREATE TABLE shared_tenants.employees (id integer PRIMARY KEY, company_id integer REFERENCES public.companies);
CREATE TABLE shared_tenants.attendance_logs (id integer PRIMARY KEY);
CREATE TABLE shared_tenants.user_invitations (id integer PRIMARY KEY);
INSERT INTO public.companies VALUES (1), (2);
INSERT INTO public.plans VALUES (3);
INSERT INTO public.super_admins VALUES (4);
INSERT INTO shared_tenants.employees VALUES (10,1), (11,2), (12,1);
INSERT INTO shared_tenants.attendance_logs SELECT generate_series(1,5);
INSERT INTO shared_tenants.user_invitations VALUES (7);
SQL
# A stale table must disappear even if the scratch database is reused.
psql -X -v ON_ERROR_STOP=1 -d drill_target -c 'CREATE TABLE public.stale (id integer)'
snapshot_source() {
  pg_dump --data-only --inserts drill_source | grep '^INSERT INTO ' | LC_ALL=C sort
}
snapshot_source > "$work/before"
export DATABASE_URL=postgresql:///drill_source RESTORE_DB_URL=postgresql:///drill_target
export BACKUP_DIR="$work/backups" CONFIRM_RESTORE=YES
bash /drill.sh

log="$BACKUP_DIR/last-drill.log"
sed 's/^\[[^]]*\] *//' "$log" > "$work/results"
for pair in public.companies:2 public.plans:1 public.super_admins:1 \
            shared_tenants.employees:3 shared_tenants.attendance_logs:5 shared_tenants.user_invitations:1; do
  grep -Fxq "OK ${pair%:*} : ${pair#*:}" "$work/results"
done
grep -Fxq 'DRILL PASSED' "$work/results"
pg_restore --list "$BACKUP_DIR"/*.dump > "$work/contents"
grep -Fq 'FK CONSTRAINT shared_tenants employees' "$work/contents"
snapshot_source > "$work/after"
diff -u "$work/before" "$work/after"
clean="$(psql -XAt -v ON_ERROR_STOP=1 -d drill_target <<'SQL'
SELECT to_regnamespace('public') IS NOT NULL
   AND to_regnamespace('shared_tenants') IS NULL
   AND NOT EXISTS (SELECT 1 FROM pg_class WHERE relnamespace = 'public'::regnamespace);
SQL
)"
[[ "$clean" == t ]]
echo 'PostgreSQL 16 restore verified, source intact and scratch schemas cleaned.'
BASH
