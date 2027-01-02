#!/usr/bin/env bash
# Exercise the health check and the portal switch offline with a synthetic registry.
set -euo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$root"
read_step() {
  awk -v name="$2" '
    /^      - name:/ { if (found) exit; found = index($0, name) > 0 }
    found && /^        run: \|/ { copying = 1; next }
    copying { sub(/^          /, ""); print }
  ' "$1"
}
health="$(read_step .github/workflows/owasp-zap.yml 'Wait for health endpoint')"
proxy="$(read_step .github/workflows/dev-stack-switch.yml 'Propager API_PROXY_TARGET')"
for step in "$health" "$proxy"; do
  test -n "$step"
  bash -n <<< "$step"
done

tmp="$(mktemp -d)"
trap 'rm -rf -- "$tmp"' EXIT
cd "$tmp"
mkdir deploy
cat > deploy/dev-stacks.json <<'JSON'
{"stacks":{"a":{"api":{"base_url":"https://dev.invalid/api/v1"},"web":{"url":"https://portal.invalid","project":"portal"}}}}
JSON
sleep() { :; }
curl() {
  case "$*" in
    *"https://dev.invalid/api/v1/health")
      if [[ "$scenario" == unhealthy ]]; then
        echo '{"status":"fail"}'
      else
        echo '{"status":"ok","version":"abc1234"}'
      fi ;;
    *api.vercel.com/v9/*)
      if [[ "$scenario" == unrelated ]]; then
        echo '{"id":"prj_test","name":"other","accountId":"team_test"}'
      else
        echo '{"id":"prj_test","name":"portal","accountId":"team_test"}'
      fi ;;
    *api.vercel.com/v10/*)
      [[ "$scenario" != rejected && "$*" == *"upsert=true"* && "$*" == *"https://dev.invalid/api/v1"* ]] || return 22
      printf '%s\n' "$*" >> updates ;;
    *api.vercel.com/v13/*)
      if [[ "$scenario" == missing ]]; then echo '{}'; else echo '{"id":"test"}'; fi ;;
    *"https://portal.invalid/api/v1/health")
      if [[ "$scenario" == stale ]]; then
        echo '{"status":"ok","version":"old"}'
      else
        echo '{"status":"ok","version":"abc1234"}'
      fi ;;
    *) return 23 ;;
  esac
}
export -f curl sleep
for base in https://dev.invalid{,/,/api/v1,/api/v1/,/api/v1/health}; do
  scenario=ok API_BASE="$base" bash -c "$health" >/dev/null
done
if scenario=unhealthy API_BASE=https://dev.invalid bash -c "$health" >/dev/null; then
  echo 'Une API en erreur est acceptée.' >&2
  exit 1
fi
export DEV_STACK=a VERCEL_DEV_TOKEN=test VERCEL_DEV_PROJECT_ID=prj_test VERCEL_DEV_TEAM_ID=team_test
if scenario=unrelated bash -c "$proxy" >/dev/null || [[ -e updates ]]; then
  echo 'Le mauvais projet aurait pu être modifié.' >&2
  exit 1
fi
scenario=ok bash -c "$proxy"
grep -q 'API_PROXY_TARGET' updates
grep -q 'NEXT_PUBLIC_API_URL' updates
for failure in rejected missing stale; do
  if scenario="$failure" bash -c "$proxy" >/dev/null; then
    echo "Faux succès Vercel ($failure)." >&2
    exit 1
  fi
done
echo 'Dev routing checks passed.'
