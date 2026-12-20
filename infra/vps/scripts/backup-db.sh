#!/usr/bin/env bash
# ==============================================================================
# backup-db.sh — Sauvegarde PostgreSQL VDS (locale + chiffrée R2/B2)
# ==============================================================================
# Usage : bash infra/vps/scripts/backup-db.sh [--local-only]

set -euo pipefail

LOCAL_ONLY=0
[[ "${1:-}" == "--local-only" ]] && LOCAL_ONLY=1

BASE_DIR="${LEOPARDO_BASE_DIR:-/opt/leopardo}"
ENV_FILE="${BASE_DIR}/.env"
BACKUP_DIR="${BASE_DIR}/backups"

[[ -f "${ENV_FILE}" ]] || { echo "::error::${ENV_FILE} manquant" >&2; exit 1; }
set -a
# shellcheck disable=SC1090
source "${ENV_FILE}"
set +a

mkdir -p "${BACKUP_DIR}"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
LABEL="${LEOPARDO_BACKUP_LABEL:-daily}"
DUMP_FILE="${BACKUP_DIR}/leopardo-prod-${LABEL}-${STAMP}.dump"

UPLOAD_FILE="${DUMP_FILE}"
if [[ -n "${DB_URL:-}" ]]; then
  # Production can use the existing managed Neon primary or standby. Use a
  # PostgreSQL 18 client (the current server major version) and encrypt the
  # stream directly so no plaintext dump touches the VDS filesystem.
  [[ -n "${BACKUP_AGE_RECIPIENT:-}" ]] || { echo "::error::BACKUP_AGE_RECIPIENT requis pour dumper la base de production." >&2; exit 1; }
  command -v age >/dev/null 2>&1 || { echo "::error::age requis pour chiffrer la sauvegarde." >&2; exit 1; }
  echo "[backup] Dump chiffré de la base PostgreSQL de production -> ${DUMP_FILE}.age"
  printf '%s\n' "${DB_URL}" | docker run --rm -i \
    -e PGSSLMODE="${DB_SSLMODE:-require}" postgres:18-alpine \
    sh -ceu 'IFS= read -r database_url; pg_dump "${database_url}" --format=custom --no-owner --no-privileges' \
    | age --recipient "${BACKUP_AGE_RECIPIENT}" --output "${DUMP_FILE}.age" -
  UPLOAD_FILE="${DUMP_FILE}.age"
else
  PG_CID="$(docker ps --filter 'label=com.docker.compose.project=leopardo' --filter 'label=com.docker.compose.service=postgres' --format '{{.ID}}' | head -n1)"
  [[ -n "${PG_CID}" ]] || { echo "::error::Conteneur postgres leopardo introuvable." >&2; exit 1; }
  echo "[backup] Dump du PostgreSQL local -> ${DUMP_FILE}"
  docker exec -e PGPASSWORD="${POSTGRES_PASSWORD}" "${PG_CID}" \
    pg_dump -U "${POSTGRES_USER}" -d "${POSTGRES_DB}" --format=custom --no-owner --no-privileges \
    > "${DUMP_FILE}"
  if [[ -n "${BACKUP_AGE_RECIPIENT:-}" ]]; then
    command -v age >/dev/null 2>&1 || { echo "::error::age requis pour chiffrer la sauvegarde." >&2; exit 1; }
    age --recipient "${BACKUP_AGE_RECIPIENT}" --output "${DUMP_FILE}.age" "${DUMP_FILE}"
    rm -f "${DUMP_FILE}"
    UPLOAD_FILE="${DUMP_FILE}.age"
  fi
fi

chmod 600 "${UPLOAD_FILE}"
echo "[backup] Fichier de sauvegarde prêt -> ${UPLOAD_FILE}"

# Rotation locale (conserver 7 jours)
find "${BACKUP_DIR}" -type f -name 'leopardo-prod-*' -mtime +7 -delete || true

if [[ "${LOCAL_ONLY}" -eq 1 ]]; then
  echo "[backup] Mode --local-only terminé."
  exit 0
fi

# Stockage externe S3 ou Backblaze B2 via le même helper que les sauvegardes GitHub.
RELEASE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
BACKUP_STORE_SCRIPT="${RELEASE_DIR}/dev-hub/scripts/backup-store.sh"
if [[ -f "${BACKUP_STORE_SCRIPT}" && ( -n "${B2_BUCKET_NAME:-}" || -n "${BACKUP_S3_BUCKET:-}" ) ]]; then
  OBJECT_KEY="postgres/daily/$(date -u +%Y/%m/%d)/$(basename "${UPLOAD_FILE}")"
  bash "${BACKUP_STORE_SCRIPT}" put "${UPLOAD_FILE}" "${OBJECT_KEY}"
  echo "[backup] Sauvegarde chiffrée téléversée vers le stockage objet."
  exit 0
fi

# Envoi externe S3 (compatibilité historique)
S3_BUCKET="${BACKUP_S3_BUCKET:-}"
S3_KEY="${BACKUP_ACCESS_KEY_ID:-${R2_ACCESS_KEY_ID:-}}"
S3_SECRET="${BACKUP_SECRET_ACCESS_KEY:-${R2_SECRET_ACCESS_KEY:-}}"
S3_ENDPOINT="${BACKUP_S3_ENDPOINT:-${R2_ENDPOINT:-}}"
S3_REGION="${BACKUP_S3_REGION:-${R2_REGION:-auto}}"

if [[ -z "${S3_BUCKET}" || -z "${S3_KEY}" || -z "${S3_SECRET}" ]]; then
  echo "::error::Stockage externe de sauvegarde absent; le dump chiffré reste local mais la sauvegarde n'est pas complète." >&2
  exit 1
fi

if ! command -v aws >/dev/null 2>&1; then
  echo "::error::awscli requis pour l'upload R2/B2 (apt-get install awscli)." >&2
  exit 1
fi

DEST="s3://${S3_BUCKET}/postgres/daily/$(date -u +%Y/%m/%d)/$(basename "${UPLOAD_FILE}")"
ENDPOINT_ARGS=()
[[ -n "${S3_ENDPOINT}" ]] && ENDPOINT_ARGS=(--endpoint-url "${S3_ENDPOINT}")

AWS_ACCESS_KEY_ID="${S3_KEY}" \
AWS_SECRET_ACCESS_KEY="${S3_SECRET}" \
AWS_DEFAULT_REGION="${S3_REGION}" \
  aws s3 cp "${UPLOAD_FILE}" "${DEST}" "${ENDPOINT_ARGS[@]}" --only-show-errors

echo "[backup] Upload S3 terminé -> ${DEST}"
