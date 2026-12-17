#!/usr/bin/env bash
# ==============================================================================
# deploy-static-pages.sh — Déploiement Cloudflare Pages idempotent (Admin/Kiosk)
# ==============================================================================
# Crée le projet Pages s'il n'existe pas encore, puis déploie le répertoire dist
# via wrangler pages deploy et vérifie que l'URL répond en HTTP 2xx/3xx.
#
# Usage :
#   CLOUDFLARE_API_TOKEN=... CLOUDFLARE_ACCOUNT_ID=... \
#     bash infra/cloudflare/deploy-static-pages.sh <project_name> <dist_dir>

set -euo pipefail

PROJECT_NAME="${1:?Usage: deploy-static-pages.sh <project_name> <dist_dir>}"
DIST_DIR="${2:?Usage: deploy-static-pages.sh <project_name> <dist_dir>}"

: "${CLOUDFLARE_API_TOKEN:?Set CLOUDFLARE_API_TOKEN}"
: "${CLOUDFLARE_ACCOUNT_ID:?Set CLOUDFLARE_ACCOUNT_ID}"

if [[ ! -d "${DIST_DIR}" ]]; then
  echo "::error::Répertoire de build introuvable : ${DIST_DIR}" >&2
  exit 1
fi

echo "[cf-pages] Vérification du projet '${PROJECT_NAME}' sur le compte ${CLOUDFLARE_ACCOUNT_ID}..."
status="$(curl -s -o /dev/null -w '%{http_code}' \
  -H "Authorization: Bearer ${CLOUDFLARE_API_TOKEN}" \
  "https://api.cloudflare.com/client/v4/accounts/${CLOUDFLARE_ACCOUNT_ID}/pages/projects/${PROJECT_NAME}")"

if [[ "${status}" == "404" ]]; then
  echo "[cf-pages] Création du projet Pages '${PROJECT_NAME}'..."
  npx --yes wrangler@4.160.1 pages project create "${PROJECT_NAME}" --production-branch=main
elif [[ "${status}" != "200" ]]; then
  echo "::error::Impossible d'interroger le projet Pages '${PROJECT_NAME}' (HTTP ${status})." >&2
  exit 1
fi

echo "[cf-pages] Déploiement de '${DIST_DIR}' -> '${PROJECT_NAME}' (branch=main)..."
npx --yes wrangler@4.160.1 pages deploy "${DIST_DIR}" \
  --project-name="${PROJECT_NAME}" \
  --branch=main

PAGES_URL="https://${PROJECT_NAME}.pages.dev"
echo "[cf-pages] Vérification HTTP sur ${PAGES_URL}..."
for attempt in $(seq 1 20); do
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "${PAGES_URL}" || echo 000)"
  if [[ "${code}" =~ ^[23] ]]; then
    echo "[cf-pages] ${PAGES_URL} sain (HTTP ${code}, tentative ${attempt}/20)."
    exit 0
  fi
  sleep 8
done

echo "::error::${PAGES_URL} n'a pas répondu correctement après déploiement." >&2
exit 1
