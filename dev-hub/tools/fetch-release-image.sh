#!/usr/bin/env bash
# Resolve only the release publisher's immutable image. No GHCR writes or SSH.
set -euo pipefail

TAG="${1:?verified release tag required}"
REVISION="${2:?verified revision required}"
REPO="${GITHUB_REPOSITORY:?GITHUB_REPOSITORY required}"
API="${GITHUB_API_URL:-https://api.github.com}"
: "${GH_TOKEN:?GitHub release read token required}"
[[ "${TAG}" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ && "${REVISION}" =~ ^[0-9a-f]{40}$ &&
   "${REPO}" =~ ^[A-Za-z0-9][A-Za-z0-9-]*/[A-Za-z0-9_.-]+$ && "${API}" == https://api.github.com ]] || {
  echo 'Invalid expected GitHub release identity.' >&2
  exit 1
}
attempts="${RELEASE_MANIFEST_ATTEMPTS:-20}"
delay="${RELEASE_MANIFEST_DELAY_SECONDS:-30}"
[[ "${attempts}" =~ ^([1-9]|1[0-9]|20)$ && "${delay}" =~ ^([0-9]|[12][0-9]|30)$ ]] || exit 1
root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
python_bin="${PYTHON_BIN:-python3}"
tmp=$(mktemp -d)
trap 'rm -f "$tmp/release.json" "$tmp/manifest.txt"; rmdir "$tmp"' EXIT

get_status() {
  # curl drops authorization when redirected to another host by design.
  local url="$1" output="$2" content_type="$3"
  curl --location --silent --show-error --connect-timeout 5 --max-time 15 \
    --proto '=https' --proto-redir '=https' --max-filesize 1048576 \
    -H "Authorization: Bearer ${GH_TOKEN}" -H "Accept: ${content_type}" \
    -H 'X-GitHub-Api-Version: 2022-11-28' -o "$output" -w '%{http_code}' "$url"
}

for ((attempt=1; attempt<=attempts; attempt++)); do
  status=$(get_status "${API}/repos/${REPO}/releases/tags/${TAG}" "$tmp/release.json" 'application/vnd.github+json') || status=000
  case "$status" in
    200)
      jq -e --arg tag "$TAG" '.tag_name == $tag and .draft == false and .prerelease == false and (.assets | type == "array")' "$tmp/release.json" >/dev/null || {
        echo 'GitHub returned a different or unpublished release.' >&2
        exit 1
      }
      count=$(jq '[.assets[] | select(.name == "deploy-manifest.txt")] | length' "$tmp/release.json")
      if [[ "$count" -gt 1 ]]; then
        echo 'Duplicate deployment manifests.' >&2
        exit 1
      fi
      if [[ "$count" == 1 ]]; then
        asset=$(jq -er '.assets[] | select(.name == "deploy-manifest.txt" and .state == "uploaded") | .id | select(type == "number" and . > 0)' "$tmp/release.json") || {
          echo 'Deployment manifest is not an uploaded release asset.' >&2
          exit 1
        }
        [[ "$asset" =~ ^[0-9]+$ ]] || exit 1
        status=$(get_status "${API}/repos/${REPO}/releases/assets/${asset}" "$tmp/manifest.txt" 'application/octet-stream') || status=000
        case "$status" in
          200)
            "$python_bin" "$root/infra/vps/scripts/read_release_manifest.py" --manifest "$tmp/manifest.txt" \
              --repository "ghcr.io/${REPO,,}" --tag "$TAG" --revision "$REVISION"
            exit
            ;;
          000|404|429|5??) ;;
          *) echo "GitHub asset read refused (HTTP $status)." >&2; exit 1 ;;
        esac
      fi
      ;;
    000|404|429|5??) ;;
    *) echo "GitHub release read refused (HTTP $status)." >&2; exit 1 ;;
  esac
  if ((attempt < attempts)); then
    echo "Waiting for the release manifest ($attempt/$attempts)." >&2
    sleep "$delay"
  fi
done
echo 'Release manifest not available within the bound; retry this same tag after Release completes. Nothing was deployed.' >&2
exit 1
