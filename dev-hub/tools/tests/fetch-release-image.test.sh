#!/usr/bin/env bash
set -euo pipefail

repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)
tmp=$(mktemp -d)
trap 'rm -f "$tmp/curl" "$tmp/counter" "$tmp/output" "$tmp/error"; rmdir "$tmp"' EXIT
export PATH="$tmp:$PATH" FIXTURE_COUNTER="$tmp/counter"
export GITHUB_REPOSITORY='kitokoh/leopardo-hr' GITHUB_API_URL='https://api.github.com'
export GH_TOKEN='fixture-token' RELEASE_MANIFEST_ATTEMPTS=2 RELEASE_MANIFEST_DELAY_SECONDS=0
export FIXTURE_REVISION=265a10c6be6d6570ab5556a8b18e166fdc1db6c7
export FIXTURE_DIGEST=sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef

cat > "$tmp/curl" <<'CURL_FIXTURE'
#!/usr/bin/env bash
set -euo pipefail
output=''
url=''
while (($#)); do
  case "$1" in
    -o) output="$2"; shift ;;
    https://api.github.com/*) url="$1" ;;
  esac
  shift
done
if [[ "$url" == */releases/tags/v4.35.7 ]]; then
  case "$FIXTURE_MODE" in
    denied) printf '403'; exit ;;
    timeout) printf '404'; exit ;;
    delayed)
      old="$(cat "$FIXTURE_COUNTER" 2>/dev/null || true)"
      printf x >> "$FIXTURE_COUNTER"
      if [[ -z "$old" ]]; then printf '404'; exit; fi
      ;;
  esac
  if [[ "$FIXTURE_MODE" == duplicate ]]; then
    printf '{"tag_name":"v4.35.7","draft":false,"prerelease":false,"assets":[{"name":"deploy-manifest.txt"},{"name":"deploy-manifest.txt"}]}' > "$output"
  else
    printf '{"tag_name":"v4.35.7","draft":false,"prerelease":false,"assets":[{"name":"deploy-manifest.txt","state":"uploaded","id":21}]}' > "$output"
  fi
  printf '200'
elif [[ "$url" == */releases/assets/21 ]]; then
  rev="$FIXTURE_REVISION"
  if [[ "$FIXTURE_MODE" == wrongsha ]]; then rev=0123456789abcdef0123456789abcdef01234567; fi
  printf 'image: ghcr.io/kitokoh/leopardo-hr:v4.35.7\ndigest: %s\nbuilt: 2026-12-20T17:24:02Z\nrevision: %s\n' "$FIXTURE_DIGEST" "$rev" > "$output"
  printf '200'
else
  exit 1
fi
CURL_FIXTURE
chmod +x "$tmp/curl"
run_case() {
  export FIXTURE_MODE="$1"
  bash "$repo_root/dev-hub/tools/fetch-release-image.sh" v4.35.7 "$FIXTURE_REVISION" > "$tmp/output" 2> "$tmp/error"
}
run_case delayed
grep -Fx "ghcr.io/kitokoh/leopardo-hr@${FIXTURE_DIGEST}" "$tmp/output"
grep -F 'Waiting for the release manifest (1/2).' "$tmp/error"
for mode in denied timeout duplicate wrongsha; do
  if run_case "$mode"; then echo "Unexpected success: $mode" >&2; exit 1; fi
  [[ ! -s "$tmp/output" ]] || exit 1
  printf 'Rejected %s without an image reference.\n' "$mode"
done
