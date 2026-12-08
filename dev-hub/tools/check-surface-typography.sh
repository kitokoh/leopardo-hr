#!/usr/bin/env bash
# check-surface-typography.sh — garde de l'IDENTITE TYPOGRAPHIQUE des vitrines
# grand public (#10274).
#
# ## Le defaut que cette garde ferme
#
# `SurfaceIdentity.typographyStyle` (`editorial` | `geometric` | `modern`) est
# declare sur les 8 vitrines et valide par `assertSurfaceIdentity`, mais il
# n'etait CONSOMME par aucun fichier : le rendu reel etait Inter partout, y
# compris sur les vitrines grand public. Une identite typographique declaree et
# jamais appliquee est un token qui ment — meme defaut qu'ADR-0038 sur
# `--font-jetbrains-mono`.
#
# ## Ce qu'elle verifie
#
#   1. Chaque style du registre (`SURFACE_TYPOGRAPHY_STYLES`) est servi : une
#      famille existe dans `src/lib/surface-fonts.ts` et une variable CSS
#      `--font-surface-<style>` est declaree dans `globals.css`.
#   2. Le pont `typographyStyle -> famille` est branche : le chrome de surface
#      (`PublicPortalLayout`) pose `data-surface-typography` ET la classe de
#      famille sur son conteneur.
#   3. Aucun style declare sur une vitrine n'est hors registre (deja refuse par
#      `assertSurfaceIdentity`, reverifie ici sans Node).
#
# Une regle d'architecture qu'aucun test ne verifie est un commentaire. Cette
# garde la rend opposable en CI.
#
# ## Auto-test
#
# `--self-test` soumet un style orphelin a son propre analyseur et echoue s'il
# n'est pas signale. Une regex cassee passerait sinon au vert pour toujours.
#
# Usage : dev-hub/tools/check-surface-typography.sh [--self-test]
# Sortie : exit 0 conforme, exit 1 violation (details sur stdout).

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WEB_DIR="$ROOT/front/web-surfaces/web-tenant-showcase"
IDENTITY_DIR="$WEB_DIR/src/modules/public-surfaces"
KERNEL_IDENTITY="$IDENTITY_DIR/kernel/domain/surface-identity.ts"
FONTS_FILE="$WEB_DIR/src/lib/surface-fonts.ts"
GLOBALS_CSS="$WEB_DIR/src/app/globals.css"
PORTAL_LAYOUT="$IDENTITY_DIR/portal/components/PublicPortalLayout.tsx"

fail=0
error() { echo "::error::$*"; fail=1; }
info() { echo "  $*"; }

# --- Analyseur, isole pour l'auto-test ---------------------------------------
# Entree : lignes "<style> <servi:0|1>". Sortie : les styles non servis.
unserved() {
  awk '$2 != "1" { print $1 }'
}

if [[ "${1:-}" == "--self-test" ]]; then
  probe=$'editorial 1\ngeometric 0\nmodern 1'
  if [[ -z "$(printf '%s\n' "$probe" | unserved)" ]]; then
    echo "::error::auto-test en echec : un style non servi n'a pas ete detecte"
    exit 1
  fi
  clean=$'editorial 1\ngeometric 1'
  if [[ -n "$(printf '%s\n' "$clean" | unserved)" ]]; then
    echo "::error::auto-test en echec : un style servi a ete signale a tort"
    exit 1
  fi
  echo "auto-test OK : style non servi signale, styles servis acceptes"
  exit 0
fi

for f in "$KERNEL_IDENTITY" "$FONTS_FILE" "$GLOBALS_CSS" "$PORTAL_LAYOUT"; do
  [[ -f "$f" ]] || { echo "::error::fichier introuvable : ${f#"$ROOT"/}"; exit 1; }
done

# --- 1. Styles du registre ---------------------------------------------------
mapfile -t styles < <(sed -n '/SURFACE_TYPOGRAPHY_STYLES/,/as const/p' "$KERNEL_IDENTITY" \
  | sed -n "s/^[[:space:]]*'\([a-z]*\)',*.*/\1/p")
if [[ "${#styles[@]}" -eq 0 ]]; then
  echo "::error::aucun style lu dans SURFACE_TYPOGRAPHY_STYLES — le registre a change de forme"
  exit 1
fi
info "styles du registre : ${styles[*]}"

# --- 2. Chaque style est servi (famille + variable CSS) ----------------------
rows=""
echo "Service de chaque style :"
for style in "${styles[@]}"; do
  served=0
  if grep -q "'$style'" "$FONTS_FILE" && grep -q -- "--font-surface-$style" "$FONTS_FILE"; then
    served=1
  else
    error "[$style] aucune famille servie dans src/lib/surface-fonts.ts"
  fi
  if grep -q -- "--font-surface-$style" "$GLOBALS_CSS"; then
    :
  else
    error "[$style] variable --font-surface-$style absente de globals.css"
    served=0
  fi
  if grep -q "data-surface-typography='$style'\|data-surface-typography=\"$style\"" "$GLOBALS_CSS"; then
    :
  else
    error "[$style] aucune regle [data-surface-typography='$style'] dans globals.css"
    served=0
  fi
  rows+="$style $served"$'\n'
  info "$style -> servi=$served"
done

while IFS= read -r orphan; do
  [[ -z "$orphan" ]] && continue
  error "style declare sans fonte servie : $orphan"
done < <(printf '%s' "$rows" | unserved)

# --- 3. Le pont est branche dans le chrome de surface ------------------------
echo "Branchement du pont dans le chrome de surface :"
if grep -q "surfaceFontClass" "$PORTAL_LAYOUT"; then
  info "surfaceFontClass consomme par PublicPortalLayout"
else
  error "PublicPortalLayout n'appelle pas surfaceFontClass — le style ne serait pas rendu"
fi
if grep -q "data-surface-typography" "$PORTAL_LAYOUT"; then
  info "data-surface-typography pose par PublicPortalLayout"
else
  error "PublicPortalLayout ne pose pas data-surface-typography — la regle CSS ne s'appliquerait jamais"
fi

# --- 4. Aucune vitrine ne declare un style hors registre ---------------------
echo "Styles declares par les vitrines :"
for identity in "$IDENTITY_DIR"/*/identity/*-identity.ts; do
  [[ -f "$identity" ]] || continue
  vertical="$(basename "$(dirname "$(dirname "$identity")")")"
  declared="$(sed -n "s/^[[:space:]]*typographyStyle:[[:space:]]*'\([a-z]*\)'.*/\1/p" "$identity" | head -1)"
  [[ -z "$declared" ]] && continue
  known=0
  for style in "${styles[@]}"; do
    [[ "$declared" == "$style" ]] && known=1
  done
  if [[ "$known" -eq 0 ]]; then
    error "[$vertical] typographyStyle '$declared' hors registre"
  else
    info "$vertical -> $declared"
  fi
done

if [[ "$fail" -eq 0 ]]; then
  echo "Garde typographique des vitrines : OK (chaque style declare est servi et branche)"
else
  echo "Garde typographique des vitrines : ECHEC"
fi
exit "$fail"
