#!/usr/bin/env bash
# Tests sans accès réseau ni jeton. Exécuter depuis la racine du dépôt.
set -euo pipefail
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
wf=.github/workflows/prod-keepalive.yml
# Extraire les blocs shell du workflow sans dépendance YAML.
awk '/^        run: \|/{n++; active=1; next} /^      - name:/{active=0} /^          / && active {print substr($0,11) > (dir "/" n)}' dir="$tmp" "$wf"
export GITHUB_OUTPUT="$tmp/out" GITHUB_SERVER_URL=https://example.invalid GH_REPO=test/repo GITHUB_RUN_ID=1
export LOG="$tmp/calls"
curl() { echo "$*" >> "$LOG"; if [[ "$HTTP" == offline ]]; then return 7; fi; printf '%s' "$HTTP"; }
sleep() { :; }
gh() { echo "$*" >> "$LOG"; if [[ "$2" == list ]]; then printf '%s' "$OPEN"; fi; }
export -f curl sleep gh
for mode in --force --seed --dry-run; do
  if bash scripts/stack-switch.sh b --tier prod "$mode" >"$tmp/reject" 2>&1; then exit 1; fi
  grep -q 'Rotation Render interdite' "$tmp/reject"
done
if API_BASE=https://test.onrender.com/api/v1 HTTP=200 bash "$tmp/1" >"$tmp/reject"; then exit 1; fi
[[ ! -s "$LOG" ]]
for status in 200 302 503 offline; do
  : > "$LOG"
  HTTP="$status" API_BASE='' bash "$tmp/1"
  expected=3
  if [[ "$status" == 200 ]]; then expected=1; fi
  [[ "$(grep -c 'https://api.semelsavunma.com.tr/api/v1/health$' "$LOG")" == "$expected" ]]
  if [[ "$status" == offline ]]; then status=000; fi
  grep -qx "code=$status" "$GITHUB_OUTPUT"
done
for open in '' 123; do
  : > "$LOG"
  if CODE=503 OPEN="$open" bash "$tmp/2" >"$tmp/reject"; then exit 1; fi
  CODE=200 OPEN="$open" bash "$tmp/2"
  if [[ -z "$open" ]]; then
    grep -q '^issue create ' "$LOG"
    if grep -q '^issue close ' "$LOG"; then exit 1; fi
  else
    grep -q '^issue close 123 ' "$LOG"
    if grep -q '^issue create ' "$LOG"; then exit 1; fi
  fi
done
if grep -Eq 'gh variable set PROD_|actions: write|stack-switch.yml' scripts/stack-switch.sh "$wf"; then exit 1; fi
report=.github/workflows/stack-consumption-report.yml
grep -q 'PROD_API_BASE_URL:' "$report"
grep -q 'probe_vds' "$report"
grep -q 'probe dev /tmp/dev-stacks.json' "$report"
if grep -Eq 'probe test /tmp/prod-stacks.json|contents/deploy/prod-stacks.json' "$report"; then exit 1; fi
grep -q '"provider": "vds"' deploy/prod-stacks.json
grep -q '"health_url": "https://api.semelsavunma.com.tr/api/v1/health"' deploy/prod-stacks.json
echo "OK — VDS et Render isolés"
