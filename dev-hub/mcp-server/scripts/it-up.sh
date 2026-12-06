#!/usr/bin/env bash
# Démarre une instance Laravel de test pour le test d'intégration MCP bout-en-bout
# (issue #10404), migre + seed la base, puis affiche les variables à exporter.
#
# Prérequis : api/vendor installé, PostgreSQL joignable, base de test migrable.
# Usage :
#   ./scripts/it-up.sh            # démarre sur :8001, seed, imprime l'export
#   IT_PORT=8011 ./scripts/it-up.sh
set -euo pipefail

API_DIR="${API_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../api" && pwd)}"
PORT="${IT_PORT:-8001}"

cd "$API_DIR"

echo "→ migrations + seed (AIToolRegistrySeeder)"
php artisan migrate --force --env=testing >/dev/null
php artisan db:seed --class=AIToolRegistrySeeder --force --env=testing >/dev/null

echo "→ artisan serve sur 127.0.0.1:${PORT}"
php artisan serve --host=127.0.0.1 --port="${PORT}" --env=testing >/tmp/mcp-it-api.log 2>&1 &
SERVE_PID=$!
trap 'kill ${SERVE_PID} 2>/dev/null || true' EXIT

for _ in $(seq 1 60); do
  if curl -fsS "http://127.0.0.1:${PORT}/api/v1/health/live" >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

if ! curl -fsS "http://127.0.0.1:${PORT}/api/v1/health/live" >/dev/null 2>&1; then
  echo "✗ l'instance n'a pas démarré (voir /tmp/mcp-it-api.log)" >&2
  exit 1
fi

cat <<EOF

Instance prête. Exporter puis lancer le test :

  export MCP_IT_BASE_URL=http://127.0.0.1:${PORT}
  export MCP_IT_TOKEN=<token Sanctum du manager de test>
  export MCP_IT_ABSENCE_ID=<id d'une absence pending>
  # optionnel : export MCP_IT_UNPRIVILEGED_TOKEN=<token d'un rôle non habilité>

  npm run test:integration

EOF

wait ${SERVE_PID}
