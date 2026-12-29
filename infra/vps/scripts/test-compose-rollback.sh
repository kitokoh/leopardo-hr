#!/usr/bin/env bash
# Docker integration test. Never load the VDS env or its Compose file.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"
# shellcheck source=release-image.sh
source ./release-image.sh

tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
project="leo-drill-${tmp##*.}"
project=${project,,}
alias_ref="$project:current"
: > "$tmp/empty.env"
compose=(docker compose --project-name "$project" --env-file "$tmp/empty.env" -f "$tmp/compose.yml")
cleanup() {
  local rc=$?
  "${compose[@]}" down --timeout 5 || rc=1
  docker image rm "$alias_ref" >/dev/null 2>&1 || true
  rm -rf -- "$tmp"
  exit "$rc"
}

# Public test images only. GHCR identity checks are covered separately by
# test-release-image.sh and test_read_release_manifest.py.
repo=busybox
previous=$(release_pull_pinned_image "$repo:1.36.1" "$repo")
candidate=$(release_pull_pinned_image "$repo:1.37.0" "$repo")
[[ "$previous" != "$candidate" ]]
export DRILL_IMAGE="$previous" DRILL_VERSION=1.0.0
cat > "$tmp/compose.yml" <<'YAML'
services:
  api:
    image: ${DRILL_IMAGE:?}
    pull_policy: never
    network_mode: none
    environment:
      APP_VERSION: ${DRILL_VERSION:?}
    command:
      - sh
      - -ec
      - |
        mkdir -p /www
        echo "$$APP_VERSION" > /www/health
        exec httpd -f -p 8080 -h /www
    healthcheck:
      test: ["CMD-SHELL", 'test "$$(wget -qO- http://127.0.0.1:8080/health)" = "$$APP_VERSION"']
      interval: 1s
      timeout: 2s
      retries: 3
YAML
trap cleanup EXIT

start_and_verify() {
  local expected=$1 version=$2 cid live_id expected_id result
  export DRILL_IMAGE="$expected" DRILL_VERSION="$version"
  "${compose[@]}" up -d --no-deps --force-recreate --wait --wait-timeout 45 api
  cid=$("${compose[@]}" ps -q api)
  live_id=$(docker inspect --format '{{.Image}}' "$cid")
  expected_id=$(docker image inspect --format '{{.Id}}' "$expected")
  [[ "$live_id" == "$expected_id" ]]
  result=$(docker exec "$cid" wget -qO- http://127.0.0.1:8080/health)
  [[ "$result" == "$version" ]]
  printf 'Healthy %s %s (%s)\n' "$result" "$expected" "$live_id"
}

# Save the last validated image BEFORE pulling a new service into place.
mkdir -p "$tmp/releases/v1.0.0"
ln -s "$tmp/releases/v1.0.0" "$tmp/current"
docker tag "$previous" "$alias_ref"
start_and_verify "$previous" 1.0.0
printf '%s\n' "$previous" > "$tmp/current/.leopardo-api-image"
identity=$(release_previous_api "$tmp" "$repo" "$project")
IFS=$'\t' read -r saved_image saved_version <<< "$identity"
[[ "$saved_image" == "$previous" && "$saved_version" == 1.0.0 ]]

# Retarget a mutable tag, then simulate a candidate failing after startup.
docker tag "$candidate" "$alias_ref"
start_and_verify "$candidate" 2.0.0
cid=$("${compose[@]}" ps -q api)
docker exec "$cid" sh -ec 'echo degraded > /www/health'
for attempt in {1..20}; do
  state=$(docker inspect --format '{{.State.Health.Status}}' "$cid")
  [[ "$state" == unhealthy ]] && break
  sleep 1
done
[[ "$state" == unhealthy ]] || { echo 'Candidate never failed its health check' >&2; exit 1; }
echo 'Candidate unhealthy. Restoring the recorded digest and version.'
start_and_verify "$saved_image" "$saved_version"
restored=$(release_previous_api "$tmp" "$repo" "$project")
[[ "$restored" == "$identity" ]]
[[ "$(docker image inspect --format '{{.Id}}' "$alias_ref")" == "$(docker image inspect --format '{{.Id}}' "$candidate")" ]]
echo 'Compose rollback verified with the local tag still pointing at the candidate.'
