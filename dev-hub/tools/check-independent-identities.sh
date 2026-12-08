#!/usr/bin/env bash
# check-independent-identities.sh — garde des IDENTITES VISUELLES par partie
# independante (#10270).
#
# ## Le defaut que cette garde ferme
#
# La decision d'architecture « une identite propre par partie independante » est
# appliquee par des tests pour la STRUCTURE (couches, registre fail-closed,
# cloisonnement par hote) mais pas pour l'IDENTITE VISUELLE. C'est exactement
# par la que la regression est revenue :
#
#   - cote web, les 8 vitrines avaient leur nom, leur palette, leur domaine et
#     leur manifeste, mais `apple-touch-icon` et les PNG du manifeste PWA
#     pointaient vers la racine partagee (`/apple-touch-icon.png`,
#     `/icon-192.png`) — donc vers l'icone du produit RH ;
#   - cote mobile, les 8 apps dediees avaient leur applicationId, leur bundle id
#     et leur nom visible, mais la MEME icone de lancement (md5 identique sur
#     les 8 `ic_launcher.png`).
#
# Une regle d'architecture qu'aucun test ne verifie est un commentaire. Cette
# garde rend la duplication visible AVANT qu'elle n'atteigne un store.
#
# ## Ce qu'elle verifie
#
#   1. WEB — chaque `SurfaceIdentity` declare un `iconPath` et un
#      `ogImagePath` uniques (deux verticales ne partagent pas un visuel).
#   2. WEB — les 5 PNG d'installation existent dans le dossier de `iconPath`
#      (`icon-192`, `icon-512`, `icon-maskable-192`, `icon-maskable-512`,
#      `apple-touch-icon`).
#   3. WEB — aucun fichier de `src/app` ni de `modules/public-surfaces` ne
#      reutilise `/apple-touch-icon.png` ou `/icon-192.png` pour une surface
#      resolue (les icones du produit RH).
#   4. MOBILE — chaque app de `front/mobile_apps` a un `ic_launcher.png` et un
#      `web/icons/Icon-192.png`, et deux apps ne peuvent pas etre
#      byte-identiques sur ces fichiers.
#
# ## Auto-test
#
# `--self-test` soumet une duplication injectee a son propre analyseur et
# echoue si elle n'est pas signalee. Une regex cassee passerait sinon au vert
# pour toujours.
#
# Usage :
#   dev-hub/tools/check-independent-identities.sh [--self-test]
#
# Sortie : exit 0 conforme, exit 1 violation (details sur stdout).

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WEB_DIR="$ROOT/front/web-surfaces/web-tenant-showcase"
SURFACES_DIR="$WEB_DIR/src/modules/public-surfaces"
PUBLIC_SURFACES="$WEB_DIR/public/surfaces"
APPS_DIR="$ROOT/front/mobile_apps"

fail=0
error() { echo "::error::$*"; fail=1; }
info() { echo "  $*"; }

# --- Analyseur de duplication, isole pour l'auto-test -------------------------
# Entree : une ligne "<cle> <empreinte>" par element. Sortie : les cles dont
# l'empreinte est partagee avec une autre.
duplicates() {
  awk '{
    key=$1; fp=$2;
    if (fp == "") next;
    if (fp in owner) { print owner[fp] " et " key " partagent " fp }
    else { owner[fp]=key }
  }'
}

# --- Auto-test ---------------------------------------------------------------
if [[ "${1:-}" == "--self-test" ]]; then
  probe=$'app_a deadbeef\napp_b deadbeef\napp_c cafebabe'
  detected="$(printf '%s\n' "$probe" | duplicates)"
  if [[ -z "$detected" ]]; then
    echo "::error::auto-test en echec : une duplication injectee n'a pas ete detectee"
    exit 1
  fi

  clean=$'app_a deadbeef\napp_b cafebabe'
  if [[ -n "$(printf '%s\n' "$clean" | duplicates)" ]]; then
    echo "::error::auto-test en echec : deux empreintes distinctes ont ete signalees a tort"
    exit 1
  fi

  echo "auto-test OK : duplication signalee, empreintes distinctes acceptees"
  exit 0
fi

[[ -d "$SURFACES_DIR" ]] || { echo "::error::dossier introuvable : $SURFACES_DIR"; exit 1; }

# --- 1 & 2. Identites web : unicite des visuels + presence des PNG -----------
echo "Identites web (8 vitrines) :"
web_rows=""
for identity in "$SURFACES_DIR"/*/identity/*-identity.ts; do
  [[ -f "$identity" ]] || continue
  vertical="$(basename "$(dirname "$(dirname "$identity")")")"

  icon="$(sed -n "s/^[[:space:]]*iconPath:[[:space:]]*'\([^']*\)'.*/\1/p" "$identity" | head -1)"
  og="$(sed -n "s/^[[:space:]]*ogImagePath:[[:space:]]*'\([^']*\)'.*/\1/p" "$identity" | head -1)"

  if [[ -z "$icon" ]]; then
    error "[$vertical] iconPath introuvable dans $identity"
    continue
  fi
  if [[ -z "$og" ]]; then
    error "[$vertical] ogImagePath introuvable dans $identity"
    continue
  fi

  web_rows+="$vertical-icon $icon"$'\n'
  web_rows+="$vertical-og $og"$'\n'

  icon_dir="$(dirname "$icon")"
  for png in icon-192.png icon-512.png icon-maskable-192.png icon-maskable-512.png apple-touch-icon.png; do
    if [[ ! -f "$WEB_DIR/public$icon_dir/$png" ]]; then
      error "[$vertical] icone d'installation absente : public$icon_dir/$png"
    fi
  done
  if [[ ! -f "$WEB_DIR/public$og" ]]; then
    error "[$vertical] image Open Graph absente : public$og"
  fi
  info "$vertical -> $icon"
done

while IFS= read -r dup; do
  [[ -z "$dup" ]] && continue
  error "visuel partage entre deux vitrines : $dup"
done < <(printf '%s' "$web_rows" | duplicates)

# --- 3. Aucune surface ne reutilise les icones du produit RH -----------------
# Les chemins partages ne sont legitimes QUE hors surface (produit RH). On
# cherche donc une affectation directe dans le code des surfaces.
echo "Icones d'installation partagees dans le code des surfaces :"
shared_hits="$(grep -rn --include='*.ts' --include='*.tsx' \
  -e "apple: \[{ url: '/apple-touch-icon.png'" \
  -e "src: '/icon-192.png'" \
  -e "src: '/icon-512.png'" \
  "$SURFACES_DIR" 2>/dev/null || true)"
if [[ -n "$shared_hits" ]]; then
  while IFS= read -r hit; do
    error "icone du produit RH reutilisee pour une surface : ${hit#"$ROOT"/}"
  done <<< "$shared_hits"
else
  info "aucune reutilisation des icones partagees"
fi

# --- 4. Identites mobiles : icones de lancement uniques ----------------------
#
# Perimetre : les 8 apps grand public DEDIEES (`leopardo_*_app`), une par
# verticale. C'est la population que la mission « une identite propre par
# partie independante » couvre cote mobile ; `leopardo_public` est
# multi-verticales par conception et les apps professionnelles portent la
# marque de leur tenant, pas une identite de surface.
#
# Les deux familles sont comparees SEPAREMENT : l'icone Android et l'icone web
# d'une MEME app doivent evidemment etre identiques entre elles — c'est la
# meme identite sur deux cibles. Ce qui est interdit, c'est qu'une app partage
# son icone avec une AUTRE app.
echo "Identites mobiles (8 apps grand public dediees) :"
launcher_rows=""
web_rows_mobile=""
for app_dir in "$APPS_DIR"/leopardo_*_app; do
  [[ -d "$app_dir" ]] || continue
  app="$(basename "$app_dir")"

  launcher="$app_dir/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png"
  web_icon="$app_dir/web/icons/Icon-192.png"

  if [[ -f "$launcher" ]]; then
    launcher_rows+="$app $(md5sum "$launcher" | cut -d' ' -f1)"$'\n'
  else
    error "[$app] icone de lancement Android absente : ${launcher#"$ROOT"/}"
  fi

  if [[ -f "$web_icon" ]]; then
    web_rows_mobile+="$app $(md5sum "$web_icon" | cut -d' ' -f1)"$'\n'
  else
    error "[$app] icone web absente : ${web_icon#"$ROOT"/}"
  fi
  info "$app"
done

while IFS= read -r dup; do
  [[ -z "$dup" ]] && continue
  error "icone de lancement Android partagee entre deux apps : $dup"
done < <(printf '%s' "$launcher_rows" | duplicates)

while IFS= read -r dup; do
  [[ -z "$dup" ]] && continue
  error "icone web partagee entre deux apps : $dup"
done < <(printf '%s' "$web_rows_mobile" | duplicates)

if [[ "$fail" -eq 0 ]]; then
  echo "Garde des identites independantes : OK (visuels web uniques, icones mobiles uniques)"
else
  echo "Garde des identites independantes : ECHEC"
fi
exit "$fail"
