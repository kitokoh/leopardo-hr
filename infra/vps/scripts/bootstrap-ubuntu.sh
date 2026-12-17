#!/usr/bin/env bash
# ==============================================================================
# bootstrap-ubuntu.sh — Préparation initiale d'un VPS Ubuntu pour Leopardo Prod
# ==============================================================================
# Exécution idempotente (n'affecte aucune autre stack comme /opt/semel).
# Usage sur le VDS : sudo bash bootstrap-ubuntu.sh [ssh_user]

set -euo pipefail

DEPLOY_USER="${1:-${SUDO_USER:-$USER}}"
BASE_DIR="/opt/leopardo"

echo "[bootstrap] Vérification de Docker & Docker Compose..."
if ! command -v docker >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sh
fi
docker compose version >/dev/null 2>&1 || {
  echo "::error::Docker Compose v2 requis (docker compose plugin)." >&2
  exit 1
}

echo "[bootstrap] Création de l'arborescence ${BASE_DIR}..."
mkdir -p "${BASE_DIR}/releases" "${BASE_DIR}/backups"
chown -R "${DEPLOY_USER}:${DEPLOY_USER}" "${BASE_DIR}"
chmod 750 "${BASE_DIR}"

if ! id -nG "${DEPLOY_USER}" | grep -qw docker; then
  usermod -aG docker "${DEPLOY_USER}" || true
  echo "[bootstrap] Utilisateur ${DEPLOY_USER} ajouté au groupe docker."
fi

if [[ ! -f "${BASE_DIR}/.env" ]]; then
  echo "[bootstrap] ATTENTION : ${BASE_DIR}/.env n'existe pas encore."
  echo "  1. Copiez infra/vps/production.env.example vers ${BASE_DIR}/.env"
  echo "  2. Renseignez APP_KEY, POSTGRES_PASSWORD, REDIS_PASSWORD, R2_*, etc."
  echo "  3. Protégez le fichier : chmod 600 ${BASE_DIR}/.env"
else
  chmod 600 "${BASE_DIR}/.env"
  echo "[bootstrap] ${BASE_DIR}/.env présent et sécurisé (600)."
fi

echo "[bootstrap] Vérification optionnelle d'outils de sauvegarde (awscli / age)..."
if command -v apt-get >/dev/null 2>&1; then
  apt-get update -qq
  DEBIAN_FRONTEND=noninteractive apt-get install -y -qq age awscli jq curl >/dev/null || true
fi

echo "[bootstrap] Installation du cron quotidien de sauvegarde PostgreSQL (02:25 UTC)..."
CRON_FILE="/etc/cron.d/leopardo-prod-backup"
cat > "${CRON_FILE}" <<'CRON'
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
25 2 * * * root test -x /opt/leopardo/current/infra/vps/scripts/backup-db.sh && /opt/leopardo/current/infra/vps/scripts/backup-db.sh >> /var/log/leopardo-backup.log 2>&1
CRON
chmod 644 "${CRON_FILE}"

echo "[bootstrap] Terminé. /opt/semel et les ports 80/443 existants n'ont pas été modifiés."
