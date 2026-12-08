#!/usr/bin/env bash
# ============================================================================
# check-mobile-dependency-pins.sh - pins de dependance VOLONTAIRES
# (issue #10118, suite de #9430 / #9432 / #9949)
#
# Deux bumps Dependabot ont ecrase un pin volontaire sans que la CI bronche :
#   - `mobile_scanner` 7.5.0 (#10118) : le build Kotlin Android du plugin
#     echoue (`MobileScanner.kt:167` / `:243`, `Bitmap? but Bitmap was
#     expected`) et le pin exact "7.4.4" de leopardo_pos_retail devient
#     insatisfiable, donc `flutter pub get` echoue en version solving
#     (docs/ci/SMOKE_MOBILE_SCANNER_750.md) ;
#   - `flutter_blue_plus` 2.x (`05869af2e`) : la 2.0.0 change de LICENCE
#     (BSD-3 -> proprietaire FlutterBluePlus) et exige `license:` dans chaque
#     `connect()`, donc ce n'est pas un bump de dependance mais une decision
#     proprietaire (#9432).
#
# La table PINS ci-dessous est la SEULE source : elle porte la valeur attendue,
# la liste des apps autorisees a declarer, et les locks a verifier. Tenir ces
# trois listes separement faisait deriver la garde du depot (une app ajoutee a
# une liste et oubliee dans l'autre laissait passer le bump) - lecon #8013/#8024.
#
# Cette garde fige les deux pins et refuse :
#   1. une valeur differente de la reference documentee ;
#   2. une NOUVELLE declaration directe dans une app hors table ;
#   3. une declaration en double (dont `dependency_overrides`, qui
#      contournerait le pin sans toucher la ligne `dependencies:`) ;
#   4. un `pubspec.lock` desynchronise sur un pin EXACT (c'est l'etat ou
#      #10118 a laisse le depot : pubspec 7.5.0 + lock 7.5.0) ;
#   5. la disparition des regles `ignore` Dependabot : sans elles, le bump
#      redevient proposable et mergeable, et la garde ne fait que constater
#      la casse apres coup (lecon #9467).
#
# Usage :
#   bash dev-hub/tools/check-mobile-dependency-pins.sh [racine]
#   bash dev-hub/tools/check-mobile-dependency-pins.sh --self-test
#
# Sortie ASCII uniquement (console Windows cp1252, lecon #5875).
# Exit 0 = conforme ; exit 1 = violation(s).
# ============================================================================
set -euo pipefail

# Table de reference : <app>:<pin>:<valeur attendue>.
# Valeurs DECIDEES, pas des valeurs de fait :
# - mobile_scanner 7.4.4 = dernier stable qui compile
#   (docs/ci/SMOKE_MOBILE_SCANNER_750.md) ;
# - flutter_blue_plus ^1.36.8 = derniere 1.x sous licence BSD-3 (#9432).
# Les apps de cette table sont les SEULES autorisees a declarer ces pins
# directement : une app qui en ajoute une est une decision revue (c'est elle qui
# compile le plugin Android). Un pin sans '^' est EXACT : son `pubspec.lock` doit
# le suivre.
PINS="
leopardo_core:mobile_scanner:7.4.4
leopardo_core:flutter_blue_plus:^1.36.8
leopardo_pos_retail:mobile_scanner:7.4.4
"

errors=0
TMP_DIR=""

fail() {
  echo "[mobile-dependency-pins] KO: $*" >&2
  errors=$((errors + 1))
}

# allowed_apps -> apps de la table, uniques (declarants autorises).
allowed_apps() {
  cut -d: -f1 <<< "${PINS}" | sed '/^$/d' | sort -u | tr '\n' ' '
}

# find_decl <fichier> <nom> -> valeur de la PREMIERE declaration du nom.
#
# ANCRAGE : la ligne doit etre une cle YAML en debut de ligne
# (`[espaces]<nom>: <valeur>`), donc `# mobile_scanner: 7.5.0` (commentaire
# documentant un bump) et `mobile_scanner_pin:` ne matchent pas.
find_decl() {
  local file="$1" name="$2" line
  line="$(grep -E "^[[:space:]]+${name}[[:space:]]*:" "${file}" | head -n 1 || true)"
  [[ -n "${line}" ]] || return 0
  printf '%s\n' "${line}" \
    | sed -E 's/^[^:]*:[[:space:]]*//; s/[[:space:]]+#.*$//' \
    | sed -E 's/^"(.*)"$/\1/; s/^'"'"'(.*)'"'"'$/\1/'
}

# count_decl <fichier> <nom> -> nombre de declarations du nom (2 = override)
count_decl() {
  grep -cE "^[[:space:]]+$2[[:space:]]*:" "$1" 2>/dev/null || true
}

# lock_version <fichier> <nom> -> version du paquet dans un pubspec.lock
lock_version() {
  awk -v name="$2" '
    $0 == "  " name ":" { in_block = 1; next }
    in_block && $0 ~ /^  [a-z0-9_][a-z0-9_]*:/ { exit }
    in_block && $0 ~ /^    version:[[:space:]]*/ {
      v = $0
      sub(/^    version:[[:space:]]*/, "", v)
      gsub(/"/, "", v)
      print v
      exit
    }
  ' "$1"
}

# dependabot_core_block <dependabot.yml> -> bloc de l'entree pub de core
dependabot_core_block() {
  awk '
    /package-ecosystem:[[:space:]]*"pub"/ { pub = 1 }
    pub && /directory:[[:space:]]*"\/front\/mobile_apps\/leopardo_core"/ { in_core = 1; next }
    in_core && /^[[:space:]]*- package-ecosystem:/ { exit }
    in_core { print }
  ' "$1"
}

check_root() {
  local root="$1"
  local file app pin expected value count lock version block declarers

  declarers="$(allowed_apps)"
  dependabot="${root}/.github/dependabot.yml"

  # 1, 3 et 4 — valeur de reference, declaration unique, et lock du pin EXACT
  # (un pin avec '^' est une plage : son lock suit la resolution, pas le pin).
  while IFS=: read -r app pin expected; do
    [[ -n "${app:-}" ]] || continue
    file="${root}/front/mobile_apps/${app}/pubspec.yaml"
    if [[ ! -f "${file}" ]]; then
      fail "pubspec introuvable : front/mobile_apps/${app}/pubspec.yaml"
      continue
    fi
    value="$(find_decl "${file}" "${pin}")"
    count="$(count_decl "${file}" "${pin}")"
    if [[ -z "${value}" ]]; then
      fail "${app}/pubspec.yaml ne declare plus ${pin} (pin volontaire, attendu ${expected})"
      continue
    fi
    if [[ "${value}" != "${expected}" ]]; then
      fail "${app}/pubspec.yaml : ${pin} = ${value}, attendu ${expected} (pin volontaire, cf. docs/ci/SMOKE_MOBILE_SCANNER_750.md et #9432)"
    fi
    if [[ "${count}" -gt 1 ]]; then
      fail "${app}/pubspec.yaml : ${pin} declare ${count} fois (dependency_overrides ?) : le pin est contourne"
    fi
    if [[ "${expected}" != *"^"* ]]; then
      lock="${root}/front/mobile_apps/${app}/pubspec.lock"
      [[ -f "${lock}" ]] || continue
      version="$(lock_version "${lock}" "${pin}")"
      [[ -n "${version}" ]] || continue
      if [[ "${version}" != "${expected}" ]]; then
        fail "${app}/pubspec.lock : ${pin} ${version}, attendu ${expected} (le lock doit suivre le pin exact ; #10118 l'a laisse en 7.5.0)"
      fi
    fi
  done <<< "${PINS}"

  # 2 — aucune NOUVELLE declaration directe dans les autres apps.
  for file in "${root}"/front/mobile_apps/*/pubspec.yaml; do
    [[ -f "${file}" ]] || continue
    app="$(basename "$(dirname "${file}")")"
    for pin in mobile_scanner flutter_blue_plus; do
      grep -qE "^[[:space:]]+${pin}[[:space:]]*:" "${file}" || continue
      case " ${declarers} " in
        *" ${app} "*) : ;;
        *) fail "front/mobile_apps/${app}/pubspec.yaml declare ${pin} directement : l'ajouter a la table PINS est une decision revue (le pin se decide dans leopardo_core)" ;;
      esac
    done
  done

  # 5 — les regles `ignore` Dependabot sont la vraie prevention.
  if [[ ! -f "${dependabot}" ]]; then
    fail ".github/dependabot.yml introuvable"
  else
    block="$(dependabot_core_block "${dependabot}")"
    if [[ -z "${block}" ]]; then
      fail ".github/dependabot.yml : entree pub de /front/mobile_apps/leopardo_core introuvable"
    else
      grep -qE '^[[:space:]]*ignore:' <<< "${block}" \
        || fail ".github/dependabot.yml : l'entree pub de leopardo_core n'a pas de regle 'ignore' : Dependabot peut reecrire un pin volontaire (#10118)"
      grep -qE 'dependency-name:[[:space:]]*"?mobile_scanner"?' <<< "${block}" \
        || fail ".github/dependabot.yml : mobile_scanner n'est pas ignore dans l'entree pub de leopardo_core"
      grep -qE 'dependency-name:[[:space:]]*"?flutter_blue_plus"?' <<< "${block}" \
        || fail ".github/dependabot.yml : flutter_blue_plus n'est pas ignore dans l'entree pub de leopardo_core"
    fi
  fi

  [[ "${errors}" -eq 0 ]]
}

# ---------------------------------------------------------------------------
# Auto-test : 1 arbre sain + 6 mutations (dont l'etat reel de #10118).
# ---------------------------------------------------------------------------
make_fixture() {
  local r="$1"
  mkdir -p "${r}/front/mobile_apps/leopardo_core" \
    "${r}/front/mobile_apps/leopardo_pos_retail" "${r}/.github"
  cat > "${r}/front/mobile_apps/leopardo_core/pubspec.yaml" <<'YAML'
dependencies:
  flutter:
    sdk: flutter
  mobile_scanner: 7.4.4
  flutter_blue_plus: ^1.36.8
YAML
  cat > "${r}/front/mobile_apps/leopardo_core/pubspec.lock" <<'YAML'
packages:
  mobile_scanner:
    dependency: "direct main"
    description:
      name: mobile_scanner
      sha256: "9d1ae480f28c1588dc6e6292ad35d2e0b7d7920c32cc61bf50a3281cd2ad6fde"
      url: "https://pub.dev"
    source: hosted
    version: "7.4.4"
  native_toolchain_c:
    dependency: transitive
    description:
      name: native_toolchain_c
      sha256: "0000000000000000000000000000000000000000000000000000000000000000"
      url: "https://pub.dev"
    source: hosted
    version: "0.1.0"
YAML
  cat > "${r}/front/mobile_apps/leopardo_pos_retail/pubspec.yaml" <<'YAML'
dependencies:
  flutter:
    sdk: flutter
  mobile_scanner: "7.4.4"
YAML
  cat > "${r}/.github/dependabot.yml" <<'YAML'
version: 2
updates:
  - package-ecosystem: "npm"
    directory: "/front/web-surfaces/web-tenant-showcase"
    schedule:
      interval: "weekly"
    groups:
      web-marketing-dependencies:
        patterns:
          - "*"

  - package-ecosystem: "pub"
    directory: "/front/mobile_apps/leopardo_core"
    schedule:
      interval: "weekly"
    ignore:
      - dependency-name: "mobile_scanner"
        update-types: ["version-update:semver-major", "version-update:semver-minor", "version-update:semver-patch"]
      - dependency-name: "flutter_blue_plus"
        update-types: ["version-update:semver-major", "version-update:semver-minor", "version-update:semver-patch"]
    groups:
      flutter-core-dependencies:
        patterns:
          - "*"
YAML
}

self_test() {
  local out case_dir status want_exit want_msg label cases=0 greens=0 reds=0
  TMP_DIR="$(mktemp -d)"
  trap 'rm -rf "${TMP_DIR:-}"' EXIT
  make_fixture "${TMP_DIR}/base"

  run_case() {
    label="$1"
    want_exit="$2"
    want_msg="$3"
    set +e
    out="$( ( errors=0; check_root "$4" ) 2>&1 )"
    status=$?
    set -e
    cases=$((cases + 1))
    if [[ "${want_exit}" == "0" ]]; then
      greens=$((greens + 1))
    else
      reds=$((reds + 1))
    fi
    if [[ "${status}" -ne "${want_exit}" ]]; then
      echo "[self-test] KO: ${label} : exit ${status}, attendu ${want_exit}" >&2
      printf '%s\n' "${out}" >&2
      exit 1
    fi
    if [[ -n "${want_msg}" && "${out}" != *"${want_msg}"* ]]; then
      echo "[self-test] KO: ${label} : message attendu absent (${want_msg})" >&2
      printf '%s\n' "${out}" >&2
      exit 1
    fi
  }

  # Vert : l'arbre de reference.
  run_case "arbre sain" 0 "" "${TMP_DIR}/base"

  # Rouge 1 : bump Dependabot de mobile_scanner dans leopardo_core (#10118).
  case_dir="${TMP_DIR}/bump-core"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  sed -i -E 's/^  mobile_scanner: 7\.4\.4$/  mobile_scanner: 7.5.0/' \
    "${case_dir}/front/mobile_apps/leopardo_core/pubspec.yaml"
  run_case "bump core mobile_scanner" 1 "mobile_scanner = 7.5.0, attendu 7.4.4" "${case_dir}"

  # Rouge 2 : bump du pin exact de leopardo_pos_retail.
  case_dir="${TMP_DIR}/bump-pos-retail"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  sed -i -E 's/^  mobile_scanner: "7\.4\.4"$/  mobile_scanner: "7.5.0"/' \
    "${case_dir}/front/mobile_apps/leopardo_pos_retail/pubspec.yaml"
  run_case "bump pos_retail mobile_scanner" 1 "leopardo_pos_retail/pubspec.yaml : mobile_scanner = 7.5.0, attendu 7.4.4" "${case_dir}"

  # Rouge 3 : nouvelle declaration directe hors table.
  case_dir="${TMP_DIR}/new-declarer"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  mkdir -p "${case_dir}/front/mobile_apps/leopardo_manager"
  cat > "${case_dir}/front/mobile_apps/leopardo_manager/pubspec.yaml" <<'YAML'
dependencies:
  flutter:
    sdk: flutter
  mobile_scanner: 7.4.4
YAML
  run_case "nouvelle app declarante" 1 "declare mobile_scanner directement" "${case_dir}"

  # Rouge 4 : `dependency_overrides` contourne le pin.
  case_dir="${TMP_DIR}/overrides"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  cat >> "${case_dir}/front/mobile_apps/leopardo_core/pubspec.yaml" <<'YAML'

dependency_overrides:
  mobile_scanner: 7.5.0
YAML
  run_case "dependency_overrides" 1 "declare 2 fois" "${case_dir}"

  # Rouge 5 : lock desynchronise (l'etat reel laisse par #10118).
  case_dir="${TMP_DIR}/lock-desync"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  sed -i -E 's/^    version: "7\.4\.4"$/    version: "7.5.0"/' \
    "${case_dir}/front/mobile_apps/leopardo_core/pubspec.lock"
  run_case "lock desynchronise" 1 "pubspec.lock : mobile_scanner 7.5.0, attendu 7.4.4" "${case_dir}"

  # Rouge 6 : regle `ignore` Dependabot retiree (le bump redevient proposable).
  case_dir="${TMP_DIR}/no-ignore"
  cp -R "${TMP_DIR}/base" "${case_dir}"
  sed -i '/dependency-name: "flutter_blue_plus"/d' "${case_dir}/.github/dependabot.yml"
  run_case "ignore Dependabot retire" 1 "flutter_blue_plus n'est pas ignore" "${case_dir}"

  echo "[mobile-dependency-pins] OK: ${cases} cas (${greens} vert, ${reds} rouges)"
}

if [[ "${1:-}" == "--self-test" ]]; then
  self_test
  exit 0
fi

root="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"
check_root "${root}" || true

if [[ "${errors}" -gt 0 ]]; then
  echo "[mobile-dependency-pins] ${errors} violation(s)" >&2
  exit 1
fi

echo "[mobile-dependency-pins] OK: pins volontaires respectes (table PINS : mobile_scanner, flutter_blue_plus)"
