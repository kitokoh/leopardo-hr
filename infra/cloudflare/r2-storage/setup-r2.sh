#!/usr/bin/env bash
# ==============================================================================
# setup-r2.sh — Provisionnement idempotent des buckets Cloudflare R2 (Fichiers)
# ==============================================================================
# Compte Cloudflare dédié Fichiers (ex: 28a39f5640d9a5b9a5f0a86ec7ef5111).
# Prérequis :
#   1. Activer R2 une fois dans le dashboard Cloudflare du compte Fichiers
#      (R2 Object Storage -> Get Started).
#   2. Exporter CLOUDFLARE_R2_ACCOUNT_ID et CLOUDFLARE_R2_API_TOKEN (avec
#      permission "Workers R2 Storage:Edit").
#
# Usage :
#   CLOUDFLARE_R2_ACCOUNT_ID=... CLOUDFLARE_R2_API_TOKEN=... bash infra/cloudflare/r2-storage/setup-r2.sh

set -euo pipefail

ACCOUNT_ID="${CLOUDFLARE_R2_ACCOUNT_ID:?Set CLOUDFLARE_R2_ACCOUNT_ID}"
API_TOKEN="${CLOUDFLARE_R2_API_TOKEN:?Set CLOUDFLARE_R2_API_TOKEN}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

BUCKETS=(
  "leopardo-prod-files"
  "leopardo-prod-library"
  "leopardo-prod-backups"
)

API="https://api.cloudflare.com/client/v4/accounts/${ACCOUNT_ID}/r2/buckets"

for bucket in "${BUCKETS[@]}"; do
  echo "[r2] Vérification du bucket '${bucket}'..."
  code="$(curl -s -o /tmp/r2-out.json -w '%{http_code}' \
    -H "Authorization: Bearer ${API_TOKEN}" \
    "${API}/${bucket}")"

  if [[ "${code}" == "200" ]]; then
    echo "[r2] Bucket '${bucket}' déjà présent."
  elif [[ "${code}" == "403" ]] && grep -q '10042' /tmp/r2-out.json; then
    echo "::error::R2 n'est pas encore activé sur le compte ${ACCOUNT_ID}. Ouvrez dash.cloudflare.com -> R2 Object Storage pour activer le palier gratuit (10 Go)." >&2
    exit 1
  else
    create_code="$(curl -s -o /tmp/r2-create.json -w '%{http_code}' -X POST \
      -H "Authorization: Bearer ${API_TOKEN}" \
      -H "Content-Type: application/json" \
      -d "{\"name\":\"${bucket}\",\"locationHint\":\"weur\"}" \
      "${API}")"
    if [[ "${create_code}" != "200" && "${create_code}" != "201" ]]; then
      echo "::error::Échec création bucket '${bucket}' (HTTP ${create_code}) : $(cat /tmp/r2-create.json)" >&2
      exit 1
    fi
    echo "[r2] Bucket '${bucket}' créé (région weur / Europe)."
  fi

  # Appliquer la politique CORS sur les buckets applicatifs (pas sur backups).
  if [[ "${bucket}" != "leopardo-prod-backups" ]]; then
    cors_payload="$(python3 -c "import json,sys; print(json.dumps({'rules': [{'allowed': {'origins': r['AllowedOrigins'], 'methods': r['AllowedMethods'], 'headers': r['AllowedHeaders']}, 'exposeHeaders': r['ExposeHeaders'], 'maxAgeSeconds': r['MaxAgeSeconds']} for r in json.load(open(sys.argv[1]))]}))" "${SCRIPT_DIR}/cors-policy.json")"
    cors_code="$(curl -s -o /tmp/r2-cors.json -w '%{http_code}' -X PUT \
      -H "Authorization: Bearer ${API_TOKEN}" \
      -H "Content-Type: application/json" \
      -d "${cors_payload}" \
      "${API}/${bucket}/cors")"
    if [[ "${cors_code}" == "200" ]]; then
      echo "[r2] Politique CORS appliquée sur '${bucket}'."
    else
      echo "::warning::CORS sur '${bucket}' retourné HTTP ${cors_code} : $(cat /tmp/r2-cors.json)"
    fi
  fi
done

echo "[r2] Endpoint S3 à poser dans /opt/leopardo/.env :"
echo "  R2_ENDPOINT=https://${ACCOUNT_ID}.r2.cloudflarestorage.com"
