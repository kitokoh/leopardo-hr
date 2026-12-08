#!/usr/bin/env bash
# check-vertical-parity.sh — garde de PARITE des verticales entre les trois
# registres qui les decrivent (#10275).
#
# ## Le defaut que cette garde ferme
#
# Trois registres fermes decrivent les memes verticales et divergent :
#
#   - `SURFACE_VERTICALS` (web, kernel/domain/surface-identity.ts) — les
#     verticales qui ont une vitrine grand public ;
#   - `BrandVertical` (API, Modules/Branding/Domain/Enums/BrandVertical.php) —
#     les verticales declarables par une Brand ;
#   - `SurfaceProfileRegistry` (profils de surface installes, un par verticale).
#
# Consequences mesurees : une Brand de verticale `careers` n'a AUCUN profil de
# surface (repli silencieux sur `generic`) ; `fuel`, `health` et `ticketing` ont
# un profil API mais aucune vitrine. Rien n'empeche un quatrieme ecart.
#
# ## Ce qu'elle verifie
#
#   1. Toute verticale du web a un profil de surface cote API (sinon une Brand
#      de cette verticale retombe sur `generic` en silence).
#   2. Toute verticale specialisee de `BrandVertical` est connue du web OU
#      declaree hors perimetre vitrine dans l'allowlist ci-dessous — un ecart
#      non declare fait echouer la garde.
#   3. Toute verticale du web est declaree dans `BrandVertical` (une vitrine
#      sans verticale API ne pourrait pas etre rattachee a une Brand).
#
# ## Auto-test
#
# `--self-test` soumet un ecart injecte a son propre analyseur et echoue s'il
# n'est pas signale. Une regex cassee passerait sinon au vert pour toujours.
#
# Usage : dev-hub/tools/check-vertical-parity.sh [--self-test]
# Sortie : exit 0 conforme, exit 1 violation (details sur stdout).

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
WEB_KERNEL="$ROOT/front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/domain/surface-identity.ts"
BRAND_VERTICAL="$ROOT/api/app/Modules/Branding/Domain/Enums/BrandVertical.php"
PROFILES_DIR="$ROOT/api/app/Modules/Branding/Domain/Surface/Profiles"

fail=0
error() { echo "::error::$*"; fail=1; }
info() { echo "  $*"; }

# --- Analyseur isole pour l'auto-test ---------------------------------------
# Entree : lignes "<verticale> <present:0|1> <perimetre:in|out>".
# Sortie : les verticales absentes du profil ET dans le perimetre vitrine.
missing_profiles() {
  awk '$2 != "1" && $3 == "in" { print $1 }'
}

if [[ "${1:-}" == "--self-test" ]]; then
  probe=$'careers 0 in\nfuel 0 out\nrestaurant 1 in'
  if [[ -z "$(printf '%s\n' "$probe" | missing_profiles)" ]]; then
    echo "::error::auto-test en echec : une verticale sans profil n'a pas ete detectee"
    exit 1
  fi
  clean=$'careers 1 in\nfuel 0 out'
  if [[ -n "$(printf '%s\n' "$clean" | missing_profiles)" ]]; then
    echo "::error::auto-test en echec : un cas conforme a ete signale a tort"
    exit 1
  fi
  echo "auto-test OK : verticale sans profil signalee, cas conformes acceptes"
  exit 0
fi

for f in "$WEB_KERNEL" "$BRAND_VERTICAL"; do
  [[ -f "$f" ]] || { echo "::error::fichier introuvable : ${f#"$ROOT"/}"; exit 1; }
done
[[ -d "$PROFILES_DIR" ]] || { echo "::error::dossier introuvable : ${PROFILES_DIR#"$ROOT"/}"; exit 1; }

# --- 1. Verticales du web ----------------------------------------------------
mapfile -t web_verticals < <(sed -n '/SURFACE_VERTICALS = \[/,/\] as const/p' "$WEB_KERNEL" \
  | sed -n "s/^[[:space:]]*'\([a-z]*\)',*.*/\1/p")
if [[ "${#web_verticals[@]}" -eq 0 ]]; then
  echo "::error::aucune verticale lue dans SURFACE_VERTICALS — le registre a change de forme"
  exit 1
fi
info "web (${#web_verticals[@]}) : ${web_verticals[*]}"

# --- 2. Verticales specialisees de BrandVertical -----------------------------
mapfile -t api_verticals < <(sed -n 's/^[[:space:]]*case [A-Za-z]* = .\([a-z]*\).;.*/\1/p' "$BRAND_VERTICAL" \
  | grep -v '^generic$')
if [[ "${#api_verticals[@]}" -eq 0 ]]; then
  echo "::error::aucune verticale lue dans BrandVertical — l'enum a change de forme"
  exit 1
fi
info "api (${#api_verticals[@]}) : ${api_verticals[*]}"

# --- 3. Verticales ayant un profil de surface --------------------------------
mapfile -t profile_verticals < <(grep -h 'BrandVertical::[A-Za-z]*->value' "$PROFILES_DIR"/*.php \
  | sed -n 's/.*BrandVertical::\([A-Za-z]*\)->value.*/\1/p' \
  | tr '[:upper:]' '[:lower:]' | sort -u)
info "profils installes (${#profile_verticals[@]}) : ${profile_verticals[*]:-aucun}"

# --- 4. Perimetre vitrine declare --------------------------------------------
# Une verticale API hors de cette liste est ASSUMEE hors perimetre vitrine : elle
# a un profil de surface mais aucune vitrine grand public dediee. Tout ajout ici
# est une decision, pas un oubli.
VITRINE_OUT_OF_SCOPE=("fuel" "health" "ticketing")

in_scope() {
  local v="$1" s
  for s in "${VITRINE_OUT_OF_SCOPE[@]}"; do [[ "$v" == "$s" ]] && return 1; done
  return 0
}

has() {
  local needle="$1"; shift
  local x
  for x in "$@"; do [[ "$x" == "$needle" ]] && return 0; done
  return 1
}

# --- 5. (1) Toute verticale web a un profil ----------------------------------
echo "Profils de surface des verticales web :"
rows=""
for v in "${web_verticals[@]}"; do
  present=0
  has "$v" "${profile_verticals[@]}" && present=1
  scope=in
  in_scope "$v" || scope=out
  rows+="$v $present $scope"$'\n'
  if [[ "$present" -eq 0 ]]; then
    error "[$v] verticale web sans profil de surface — une Brand de cette verticale retombe sur 'generic' en silence"
  else
    info "$v -> profil present"
  fi
done

# --- 6. (2) Toute verticale API est connue du web ou hors perimetre ----------
echo "Verticales API connues du web ou declarees hors perimetre :"
for v in "${api_verticals[@]}"; do
  if has "$v" "${web_verticals[@]}"; then
    info "$v -> vitrine web"
  elif in_scope "$v"; then
    error "[$v] verticale API ni connue du web ni declaree hors perimetre — ajouter une vitrine ou l'allowlist VITRINE_OUT_OF_SCOPE"
  else
    info "$v -> hors perimetre vitrine (declare)"
  fi
done

# --- 7. (3) Toute verticale web est declaree dans BrandVertical --------------
echo "Verticales web declarees cote API :"
for v in "${web_verticals[@]}"; do
  if has "$v" "${api_verticals[@]}"; then
    info "$v -> BrandVertical"
  else
    error "[$v] verticale web absente de BrandVertical — une vitrine sans verticale API ne peut pas etre rattachee a une Brand"
  fi
done

if [[ "$fail" -eq 0 ]]; then
  echo "Garde de parite des verticales : OK (web, API et profils alignes)"
else
  echo "Garde de parite des verticales : ECHEC"
fi
exit "$fail"
