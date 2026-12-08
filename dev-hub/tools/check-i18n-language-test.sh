#!/usr/bin/env bash
# Auto-test de dev-hub/tools/check-i18n-language.js (#10100).
# Une garde qui n'a jamais été vue ROUGE ne prouve rien : ce script construit
# des catalogues factices et vérifie que la garde refuse chaque fuite de
# français et accepte chaque cas légitime.
set -u

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
guard="node $root_dir/dev-hub/tools/check-i18n-language.js"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

failures=0

write_case() {
  # $1 = nom du cas, $2 = contenu en.json, $3 = contenu ar.json, $4 = contenu tr.json
  local case_dir="$tmp/$1"
  mkdir -p "$case_dir/front/web-surfaces/web-admin-dashboard/src/i18n/locales"
  cat > "$case_dir/front/web-surfaces/web-admin-dashboard/src/i18n/locales/fr.json" <<'JSON'
{
  "_locale": "fr",
  "_version": "1.0.0",
  "_updated_at": "2026-12-03T00:00:00Z",
  "users": { "table": { "empty": "Aucun utilisateur", "hint": "Aucun utilisateur ne correspond aux critères de recherche." } },
  "common": { "countries": { "CI": "Côte d'Ivoire" } }
}
JSON
  printf '%s' "$2" > "$case_dir/front/web-surfaces/web-admin-dashboard/src/i18n/locales/en.json"
  printf '%s' "$3" > "$case_dir/front/web-surfaces/web-admin-dashboard/src/i18n/locales/ar.json"
  printf '%s' "$4" > "$case_dir/front/web-surfaces/web-admin-dashboard/src/i18n/locales/tr.json"
  cp "$root_dir/dev-hub/tools/i18n-language-allowlist.txt" "$case_dir/allowlist.txt"
}

expect() {
  # $1 = cas, $2 = attendu (0 vert, 1 rouge), $3 = fragment de message attendu
  local case_dir="$tmp/$1"
  local output status
  output="$($guard --root "$case_dir" --allowlist "$case_dir/allowlist.txt" 2>&1)"
  status=$?
  if [ "$status" -ne "$2" ]; then
    echo "FAIL [$1] attendu exit=$2, obtenu exit=$status"
    echo "$output" | sed 's/^/    /'
    failures=$((failures + 1))
    return
  fi
  if [ -n "$3" ] && ! printf '%s' "$output" | grep -qF -- "$3"; then
    echo "FAIL [$1] message attendu absent : $3"
    echo "$output" | sed 's/^/    /'
    failures=$((failures + 1))
    return
  fi
  echo "PASS [$1]"
}

ok_en='{"_locale":"en","_version":"1.0.0","_updated_at":"2026-12-03T00:00:00Z","users":{"table":{"empty":"No users","hint":"No user matches the search criteria."}},"common":{"countries":{"CI":"Côte d'"'"'Ivoire"}}}'
ok_ar='{"_locale":"ar","_version":"1.0.0","_updated_at":"2026-12-03T00:00:00Z","users":{"table":{"empty":"لا يوجد مستخدمون","hint":"لا يوجد مستخدم يطابق معايير البحث."}},"common":{"countries":{"CI":"Côte d'"'"'Ivoire"}}}'
ok_tr='{"_locale":"tr","_version":"1.0.0","_updated_at":"2026-12-03T00:00:00Z","users":{"table":{"empty":"Kullanıcı yok","hint":"Arama ölçütleriyle eşleşen kullanıcı yok."}},"common":{"countries":{"CI":"Côte d'"'"'Ivoire"}}}'
bad_en='{"_locale":"en","_version":"1.0.0","_updated_at":"2026-12-03T00:00:00Z","users":{"table":{"empty":"Aucun utilisateur","hint":"No user matches the search criteria."}},"common":{"countries":{"CI":"Côte d'"'"'Ivoire"}}}'
truncated_en='{"_locale":"en","_version":"1.0.0","_updated_at":"2026-12-03T00:00:00Z","users":{"table":{"empty":"No users","hint":"L\\"}},"common":{"countries":{"CI":"Côte d'"'"'Ivoire"}}}'

write_case all-translated "$ok_en" "$ok_ar" "$ok_tr"
expect all-translated 0 "I18N_LANGUAGE_OK"

write_case allowlisted-country "$ok_en" "$ok_ar" "$ok_tr"
expect allowlisted-country 0 "I18N_LANGUAGE_OK"

write_case french-leak "$bad_en" "$ok_ar" "$ok_tr"
expect french-leak 1 "[en] users.table.empty est reste en francais"

write_case broken-escape "$truncated_en" "$ok_ar" "$ok_tr"
expect broken-escape 1 "[en] users.table.hint contient un antislash"

if [ "$failures" -ne 0 ]; then
  echo "I18N_LANGUAGE_TEST_FAILED ($failures)"
  exit 1
fi
echo "I18N_LANGUAGE_TEST_OK"
