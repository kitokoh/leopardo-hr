#!/usr/bin/env bash
# Expose the Leopardo API through the existing Semel Caddy without replacing
# its configuration or changing the Semel site's listeners.
set -euo pipefail

DOMAIN="api.semelsavunma.com.tr"
NETWORK="leopardo_internal"
CADDYFILE="/opt/semel/current/Caddyfile.production"

die() { echo "::error::$*" >&2; exit 1; }

CADDY_CID="$(docker ps --filter 'label=com.docker.compose.project=semel' \
  --filter 'label=com.docker.compose.service=caddy' --format '{{.ID}}' | head -n1)"
[[ -n "${CADDY_CID}" ]] || die "Conteneur Caddy du projet Semel introuvable."
[[ -f "${CADDYFILE}" ]] || die "Fichier Caddy existant introuvable : ${CADDYFILE}."
docker network inspect "${NETWORK}" >/dev/null 2>&1 || die "Réseau Docker ${NETWORK} introuvable; l'API doit être démarrée avant le proxy."

MOUNT_SOURCE="$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/etc/caddy/Caddyfile"}}{{.Source}}{{end}}{{end}}' "${CADDY_CID}")"
[[ "${MOUNT_SOURCE}" == "${CADDYFILE}" ]] || die "Caddy n'utilise pas ${CADDYFILE}; aucun fichier n'a été modifié."

ON_NETWORK="$(docker inspect --format "{{if index .NetworkSettings.Networks \"${NETWORK}\"}}yes{{end}}" "${CADDY_CID}")"
if [[ "${ON_NETWORK}" != "yes" ]]; then
  docker network connect "${NETWORK}" "${CADDY_CID}"
  echo "Caddy connecté au réseau Docker ${NETWORK}."
fi

BACKUP="${CADDYFILE}.leopardo-backup-$(date -u +%Y%m%d%H%M%S)"
cp -a "${CADDYFILE}" "${BACKUP}"
CHANGED=0
rollback() {
  status=$?
  if [[ "${status}" -ne 0 && "${CHANGED}" -eq 1 ]]; then
    cp -a "${BACKUP}" "${CADDYFILE}"
    docker exec "${CADDY_CID}" caddy reload --config /etc/caddy/Caddyfile >/dev/null 2>&1 || true
    echo "Caddyfile restauré depuis la sauvegarde après l'échec." >&2
  fi
}
trap rollback EXIT

if grep -Fq "${DOMAIN} {" "${CADDYFILE}"; then
  grep -Fq "reverse_proxy api:8080" "${CADDYFILE}" \
    || die "Le domaine ${DOMAIN} existe déjà dans Caddy avec une cible différente; aucun remplacement automatique."
  echo "Route Caddy ${DOMAIN} déjà configurée."
else
  cat >>"${CADDYFILE}" <<'CADDY'

# Leopardo API — géré par infra/vps/scripts/ensure-caddy-api-route.sh
api.semelsavunma.com.tr {
	encode zstd gzip
	reverse_proxy api:8080 {
		header_up Host {host}
		header_up X-Real-IP {remote_host}
		header_up X-Forwarded-Proto {scheme}
	}
}
CADDY
  CHANGED=1
fi

docker exec -i "${CADDY_CID}" caddy validate --config - --adapter caddyfile < "${CADDYFILE}"
docker exec -i "${CADDY_CID}" caddy reload --config - --adapter caddyfile < "${CADDYFILE}"
trap - EXIT
echo "Route HTTPS ${DOMAIN} chargée sur le Caddy existant."
