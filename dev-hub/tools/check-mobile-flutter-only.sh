#!/usr/bin/env bash
#
# Garde permanente : Flutter est la SEULE pile mobile officielle.
#
# ## Le defaut qu'elle ferme
#
# Le depot a heberge deux applications **Expo / React Native** sous
# `front/mobile_expo/` (`leopardo_mobile_expo`, `leopardo_public_expo`) en
# parallele des 21 packages Flutter de `front/mobile_apps/`. Elles ont ete
# supprimees apres migration stricte de leurs fonctionnalites utiles vers
# Flutter. Sans garde, rien n'empeche de les reintroduire : un dossier
# `front/mobile_expo/` recree, un `package.json` React Native sous `front/`,
# une app mobile hors `front/mobile_apps/`, ou une distribution mobile hors
# des workflows Flutter passeraient la CI sans qu'aucun controle ne nomme la
# cause.
#
# ## Ce que la garde verifie
#
#   G1  `front/mobile_expo/` n'existe pas.
#   G2  Aucun `package.json` sous `front/` ne declare `expo` ou `react-native`
#       en dependance (dev ou runtime).
#   G3  Aucun dossier mobile hors `front/mobile_apps/` : tout dossier de
#       premier niveau sous `front/` dont le nom contient `mobile` doit etre
#       exactement `mobile_apps`.
#   G4  Aucune reference textuelle a `mobile_expo`, `leopardo_mobile_expo` ou
#       `leopardo_public_expo` hors de ce script et du changelog historique.
#   G5  Toute app mobile distribuee l'est par un workflow Flutter : aucun
#       workflow ne contient `eas build`, `expo build` ou `expo publish`.
#   G6  Toute app sous `front/mobile_apps/` est listee dans `melos.yaml`
#       (aucune app mobile hors Melos).
#
# Usage : dev-hub/tools/check-mobile-flutter-only.sh [racine]
#   racine : defaut « . »
#
# Codes de sortie : 0 = Flutter seule pile mobile ; 1 = violation ; 2 = usage.

set -euo pipefail

ROOT="${1:-.}"
FRONT="$ROOT/front"
EXPO_DIR="$FRONT/mobile_expo"
FLUTTER_DIR="$FRONT/mobile_apps"
MELOS="$ROOT/melos.yaml"
WORKFLOWS="$ROOT/.github/workflows"

fail=0
violations=()

violation() {
  violations+=("$1")
  fail=1
}

# ── G1 : front/mobile_expo/ absent ──────────────────────────────────────────
if [[ -d "$EXPO_DIR" ]]; then
  violation "G1 : front/mobile_expo/ existe encore. Flutter est la seule pile mobile officielle."
fi

# ── G2 : aucun package.json React Native / Expo sous front/ ─────────────────
if [[ -d "$FRONT" ]]; then
  while IFS= read -r pkg; do
    [[ -z "$pkg" ]] && continue
    if grep -qE '"(expo|react-native)"[[:space:]]*:' "$pkg" 2>/dev/null; then
      violation "G2 : $pkg declare expo ou react-native. Aucune app React Native sous front/."
    fi
  done < <(find "$FRONT" -name package.json -not -path '*/node_modules/*' 2>/dev/null)
fi

# ── G3 : aucun dossier mobile hors front/mobile_apps/ ───────────────────────
if [[ -d "$FRONT" ]]; then
  while IFS= read -r dir; do
    [[ -z "$dir" ]] && continue
    name="$(basename "$dir")"
    if [[ "$name" == *mobile* && "$name" != "mobile_apps" ]]; then
      violation "G3 : $dir est un dossier mobile hors front/mobile_apps/."
    fi
  done < <(find "$FRONT" -maxdepth 1 -mindepth 1 -type d 2>/dev/null)
fi

# ── G4 : aucune reference aux applications Expo ─────────────────────────────
# Exclusions : ce script lui-meme, le changelog (historique), et le present
# audit de suppression (trace de la decision).
if [[ -d "$ROOT" ]]; then
  while IFS= read -r hit; do
    [[ -z "$hit" ]] && continue
    case "$hit" in
      *check-mobile-flutter-only.sh*) continue ;;
      *CHANGELOG.md*) continue ;;
      *EXPO_REMOVAL_INVENTORY.md*) continue ;;
      *EXPO_REMOVAL_REPORT.md*) continue ;;
    esac
    violation "G4 : $hit reference encore une application Expo."
  done < <(grep -rIl -E 'mobile_expo|leopardo_mobile_expo|leopardo_public_expo' \
             "$ROOT" \
             --exclude-dir=node_modules --exclude-dir=.git --exclude-dir=build \
             --exclude-dir=.dart_tool 2>/dev/null || true)
fi

# ── G5 : aucune distribution mobile hors workflows Flutter ──────────────────
if [[ -d "$WORKFLOWS" ]]; then
  while IFS= read -r wf; do
    [[ -z "$wf" ]] && continue
    if grep -qE 'eas build|expo build|expo publish|expo prebuild' "$wf" 2>/dev/null; then
      violation "G5 : $wf distribue une app Expo. La distribution mobile passe par les workflows Flutter."
    fi
  done < <(find "$WORKFLOWS" -type f \( -name '*.yml' -o -name '*.yaml' \) 2>/dev/null)
fi

# ── G6 : toute app mobile est dans Melos ────────────────────────────────────
if [[ -d "$FLUTTER_DIR" && -f "$MELOS" ]]; then
  while IFS= read -r app; do
    [[ -z "$app" ]] && continue
    name="$(basename "$app")"
    if ! grep -qE "front/mobile_apps/$name\b" "$MELOS" 2>/dev/null; then
      violation "G6 : $app n'est pas listee dans melos.yaml. Toute app mobile doit etre geree par Melos."
    fi
  done < <(find "$FLUTTER_DIR" -maxdepth 1 -mindepth 1 -type d -name 'leopardo_*' 2>/dev/null)
fi

if [[ "$fail" -ne 0 ]]; then
  echo "ECHEC — Flutter n'est pas la seule pile mobile :" >&2
  for v in "${violations[@]}"; do
    echo "  - $v" >&2
  done
  exit 1
fi

echo "OK — Flutter est la seule pile mobile officielle (G1-G6 respectes)."
