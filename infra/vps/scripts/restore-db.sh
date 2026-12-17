#!/usr/bin/env bash
# ==============================================================================
# restore-db.sh — Restauration contrôlée sur le VDS Ubuntu
# ==============================================================================
# Usage : CONFIRM_RESTORE=YES bash infra/vps/scripts/restore-db.sh <fichier.dump[.age]> [age_key_file]

set -euo pipefail

DUMP_INPUT="${1:?Usage: restore-db.sh <fichier.dump[.age]> [age_key_file]}"
AGE_KEY="${2:-}"

if [[ "${CONFIRM_RESTORE:-}" != "YES" ]]; then
  echo "::error::Refus de restauration : définissez CONFIRM_RESTORE=YES explicitement." >&2
  exit 1
fi

BASE_DIR="/opt/leopardo"
ENV_FILE="${BASE_DIR}/.env"
set -a
# shellcheck disable=SC1090
source "${ENV_FILE}"
set +a

PG_CID="$(docker ps --filter 'label=com.docker.compose.project=leopardo' --filter 'label=com.docker.compose.service=postgres' --format '{{.ID}}' | head -n1)"
[[ -n "${PG_CID}" ]] || { echo "::error::Conteneur postgres leopardo introuvable." >&2; exit 1; }

RAW_DUMP="${DUMP_INPUT}"
TEMP_DUMP=""
if [[ "${DUMP_INPUT}" == *.age ]]; then
  [[ -n "${AGE_KEY}" && -f "${AGE_KEY}" ]] || { echo "::error::Clé privée age requise pour déchiffrer ${DUMP_INPUT}" >&2; exit 1; }
  TEMP_DUMP="$(mktemp /tmp/leopardo-restore-XXXXXX.dump)"
  trap 'rm -f "${TEMP_DUMP}"' EXIT
  age --decrypt --identity "${AGE_KEY}" --output "${TEMP_DUMP}" "${DUMP_INPUT}"
  RAW_DUMP="${TEMP_DUMP}"
fi

echo "[restore] Restauration dans ${POSTGRES_DB}..."
docker exec -i -e PGPASSWORD="${POSTGRES_PASSWORD}" "${PG_CID}" \
  pg_restore -U "${POSTGRES_USER}" -d "${POSTGRES_DB}" --clean --if-exists --no-owner --no-privileges \
  < "${RAW_DUMP}"

echo "[restore] Restauration terminée."
