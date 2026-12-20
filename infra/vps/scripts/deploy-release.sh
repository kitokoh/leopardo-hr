#!/usr/bin/env bash
# ==============================================================================
# deploy-release.sh — Déploiement atomique & rollback auto sur Ubuntu VDS
# ==============================================================================
# Exécuté sur le VDS dans /opt/leopardo/releases/<tag> par deploy-prod.yml.
# Usage : bash infra/vps/scripts/deploy-release.sh <image_ref> <release_tag>

set -euo pipefail

IMAGE_REF="${1:?Usage: deploy-release.sh <image_ref> <release_tag>}"
RELEASE_TAG="${2:?Usage: deploy-release.sh <image_ref> <release_tag>}"

BASE_DIR="/opt/leopardo"
ENV_FILE="${BASE_DIR}/.env"
RELEASE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
COMPOSE_FILE="${RELEASE_DIR}/infra/vps/docker-compose.prod.yml"

if [[ ! -f "${ENV_FILE}" ]]; then
  echo "::error::Fichier ${ENV_FILE} manquant sur le VDS. Copier infra/vps/production.env.example vers ${ENV_FILE}." >&2
  exit 1
fi

set -a
# shellcheck disable=SC1090
source "${ENV_FILE}"
set +a

export LEOPARDO_API_IMAGE="${IMAGE_REF}"
export APP_VERSION="${RELEASE_TAG#v}"

API_PORT="${LEOPARDO_API_PORT:-8080}"
COMPOSE=(docker compose --project-name leopardo --env-file "${ENV_FILE}" -f "${COMPOSE_FILE}")

# The release marker is written only after a successful internal healthcheck,
# so prefer it over any container that may have been left in a restart loop.
PREVIOUS_IMAGE=""
if [[ -r "${BASE_DIR}/current/.leopardo-api-image" ]]; then
  PREVIOUS_IMAGE="$(<"${BASE_DIR}/current/.leopardo-api-image")"
fi
if [[ -z "${PREVIOUS_IMAGE}" ]]; then
  PREVIOUS_CID="$(docker ps --filter 'label=com.docker.compose.project=leopardo' \
    --filter 'label=com.docker.compose.service=api' --filter 'status=running' --format '{{.ID}}' | head -n1)"
  if [[ -n "${PREVIOUS_CID}" ]]; then
    PREVIOUS_HEALTH="$(docker inspect --format '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "${PREVIOUS_CID}")"
    if [[ "${PREVIOUS_HEALTH}" == "healthy" ]]; then
      PREVIOUS_IMAGE="$(docker inspect --format '{{.Config.Image}}' "${PREVIOUS_CID}")"
    fi
  fi
fi
echo "[deploy] Image cible : ${LEOPARDO_API_IMAGE} (tag ${RELEASE_TAG})"
echo "[deploy] Image précédente : ${PREVIOUS_IMAGE:-aucune}"

# 1. Pull de la nouvelle image avant de toucher aux conteneurs actifs.
echo "[deploy] Téléchargement de l'image ${LEOPARDO_API_IMAGE}..."
docker pull "${LEOPARDO_API_IMAGE}"

# 2. Sauvegarde chiffrée de la base réellement utilisée avant toute migration.
# Échec fermé : ne jamais appliquer une migration sans snapshot vérifié.
if [[ -x "${RELEASE_DIR}/infra/vps/scripts/backup-db.sh" ]]; then
  echo "[deploy] Snapshot chiffré pré-déploiement de PostgreSQL..."
  LEOPARDO_BACKUP_LABEL="pre-${RELEASE_TAG}" bash "${RELEASE_DIR}/infra/vps/scripts/backup-db.sh"
else
  echo "::error::Script de sauvegarde absent du bundle; déploiement refusé avant migration." >&2
  exit 1
fi

# 3. Ensure the application uses a non-bypass RLS role before booting it.
# The helper keeps DB_URL for owner-only migrations/backups and stores the
# restricted runtime URL as DB_APP_URL in the root-only VDS environment file.
RLS_ROLE_SETUP="${RELEASE_DIR}/infra/vps/scripts/ensure-rls-app-role.py"
if [[ ! -f "${RLS_ROLE_SETUP}" ]]; then
  echo "::error::Script de rôle RLS absent du bundle; déploiement refusé." >&2
  exit 1
fi
echo "[deploy] Vérification du rôle PostgreSQL applicatif RLS..."
python3 "${RLS_ROLE_SETUP}"

# 4. Démarrer/maintenir Postgres et Redis sains.
echo "[deploy] Vérification de Postgres et Redis..."
"${COMPOSE[@]}" up -d --wait postgres redis

# 5. Mettre à jour l'API (exécute les migrations idempotentes au boot).
echo "[deploy] Démarrage de la nouvelle instance API..."
"${COMPOSE[@]}" up -d --no-deps --force-recreate api

# 6. Vérifier le healthcheck HTTP local de l'API avant de basculer les workers.
HEALTH_URL="http://127.0.0.1:${API_PORT}/api/v1/health"
READY=0
for attempt in $(seq 1 45); do
  BODY="$(curl --silent --max-time 5 "${HEALTH_URL}" || true)"
  if grep -q '"status":"ok"' <<< "${BODY}"; then
    READY=1
    echo "[deploy] API saine (tentative ${attempt}/45) : ${BODY}"
    break
  fi
  echo "[deploy] Attente API (${attempt}/45)..."
  sleep 2
done

if [[ "${READY}" -ne 1 ]]; then
  echo "::error::La nouvelle API (${LEOPARDO_API_IMAGE}) n'a pas passé le healthcheck ${HEALTH_URL}." >&2
  if [[ -n "${PREVIOUS_IMAGE}" && "${PREVIOUS_IMAGE}" != "${LEOPARDO_API_IMAGE}" ]]; then
    echo "[rollback] Restauration automatique vers ${PREVIOUS_IMAGE}..." >&2
    docker image inspect "${PREVIOUS_IMAGE}" >/dev/null 2>&1 || docker pull "${PREVIOUS_IMAGE}"
    export LEOPARDO_API_IMAGE="${PREVIOUS_IMAGE}"
    "${COMPOSE[@]}" up -d --no-deps --force-recreate api
    ROLLBACK_READY=0
    for attempt in $(seq 1 45); do
      BODY="$(curl --silent --max-time 5 "${HEALTH_URL}" || true)"
      if grep -q '"status":"ok"' <<<"${BODY}"; then
        ROLLBACK_READY=1
        echo "[rollback] Ancienne API saine (tentative ${attempt}/45)." >&2
        break
      fi
      sleep 2
    done
    [[ "${ROLLBACK_READY}" -eq 1 ]] || echo "::error::Le rollback vers ${PREVIOUS_IMAGE} n'a pas passé le healthcheck." >&2
  else
    echo "[rollback] Aucune release saine précédente connue; arrêt de la nouvelle API en échec." >&2
    "${COMPOSE[@]}" stop api || true
  fi
  exit 1
fi

# 7. Mettre à jour worker, scheduler (et tunnel cloudflared si profil actif).
echo "[deploy] Redémarrage de worker et scheduler..."
"${COMPOSE[@]}" up -d --no-deps --force-recreate worker scheduler
if [[ "${COMPOSE_PROFILES:-}" == *"tunnel"* && -n "${CLOUDFLARE_TUNNEL_TOKEN:-}" ]]; then
  "${COMPOSE[@]}" --profile tunnel up -d --no-deps cloudflared
fi

# 8. Mettre à jour le lien symbolique /opt/leopardo/current atomiquement.
IMAGE_MARKER="${RELEASE_DIR}/.leopardo-api-image"
printf '%s\n' "${LEOPARDO_API_IMAGE}" > "${IMAGE_MARKER}.next"
chmod 600 "${IMAGE_MARKER}.next"
mv -f "${IMAGE_MARKER}.next" "${IMAGE_MARKER}"
ln -sfn "${RELEASE_DIR}" "${BASE_DIR}/current.next"
mv -Tf "${BASE_DIR}/current.next" "${BASE_DIR}/current"
echo "[deploy] Release active : $(readlink -f "${BASE_DIR}/current")"

# 9. Nettoyage conservateur des vieilles images (> 72h).
docker image prune -f --filter "until=72h" >/dev/null 2>&1 || true

"${COMPOSE[@]}" ps
echo "[deploy] Déploiement ${RELEASE_TAG} terminé avec succès."
