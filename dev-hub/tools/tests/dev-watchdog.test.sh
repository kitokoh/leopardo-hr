#!/usr/bin/env bash
# Exercise the actual watchdog shell snippets offline. Never issue a switch or alert.
set -euo pipefail
workflow=.github/workflows/dev-keepalive.yml
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
export RUNNER_TEMP="$tmp" GITHUB_OUTPUT="$tmp/results" ACTIVE_STACK=b
export GITHUB_REPOSITORY=example/project GITHUB_SHA=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
export API_BASE=https://dev.invalid
sed -n '/^          fails=0$/,/^      - name: Cooldown/{ /^      - name:/!p; }' "$workflow" > "$tmp/probe"
sed -n '/^          # #10786 /,/^          echo "target=\$target"/p' "$workflow" > "$tmp/decide"
sed -n '/^          if \[\[ "\$REGISTRY_OK" == true \]\]; then/,/^          fi$/p' "$workflow" > "$tmp/report"
for step in probe decide report; do
  test -s "$tmp/$step"
  bash -n "$tmp/$step"
done

curl() { printf '%s' "$http"; return "$rc"; }
sleep() { :; }
# Always prevent real API access, even if the implementation changes.
gh() { return 99; }
timeout() {
  [[ "$*" == *"gh api "* && "$*" == *"ref=$GITHUB_SHA"* ]] || return 1
  printf '%s\n' "$fixture"
  return "$read_rc"
}

probe() {
  local http=$1 rc=$2 expected=$3
  : > "$GITHUB_OUTPUT"
  # shellcheck disable=SC1091
  (source "$tmp/probe") > "$tmp/output"
  grep -qx "down=$expected" "$GITHUB_OUTPUT"
  [[ $(grep -c 'sonde ' "$tmp/output") -eq 3 ]]
}
probe 200 0 false
probe 503 0 true
probe 000 28 true
[[ $(grep -Fc 'transport curl (28)' "$tmp/output") -eq 3 ]]
if grep -q '000000' "$tmp/output"; then exit 1; fi
echo 'Three probe scenarios passed'

check_registry() {
  local fixture=$1 read_rc=$2 expected=$3 valid=$4
  : > "$GITHUB_OUTPUT"
  # shellcheck disable=SC1091
  (source "$tmp/decide")
  grep -qx "target=$expected" "$GITHUB_OUTPUT"
  grep -qx "registry_ok=$valid" "$GITHUB_OUTPUT"
}

ready='{"tier":"dev","active_stack":"a","stacks":{"a":{"status":"ready"},"b":{"status":"ready"},"c":{"status":"planned"}}}'
check_registry "$ready" 0 a true
ACTIVE_STACK='' check_registry "$ready" 0 b true
check_registry "${ready//ready/suspended}" 0 '' true
registry="$RUNNER_TEMP/dev-stacks.json"
REGISTRY_OK=true
# shellcheck disable=SC1091
source "$tmp/report"
[[ "$active_stack" == b && "$registry_state" == *suspended* ]]
check_registry "$ready" 1 '' false
check_registry "${ready/dev/prod}" 0 '' false
check_registry '{}' 0 '' false
check_registry 'not-json' 0 '' false
REGISTRY_OK=false
# shellcheck disable=SC1091
source "$tmp/report"
[[ "$reason" == *"Impossible"* ]]
echo 'Seven registry scenarios and both alert paths passed'
