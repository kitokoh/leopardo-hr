#!/usr/bin/env bash
# check-public-surfaces-deploy-parity.sh — garde de parité vitrines ↔ déploiement
#
# Issue #9591. Le déploiement conditionnel par vitrine repose sur un miroir :
# `detect-changed-surfaces.sh` porte sa propre table `SURFACES` (vertical +
# basePath), et le workflow `public-surfaces-deploy.yml` porte sa matrice.
#
# Un miroir qui dérive est pire qu'aucun miroir : ajouter une septième
# verticale dans `SURFACE_VERTICALS` sans ligne dans le détecteur produirait une
# vitrine qui ne se déploie JAMAIS — silencieusement, et seulement en prod.
#
# Cette garde compare les trois sources de vérité :
#   1. `SURFACE_VERTICALS` (kernel/domain/surface-identity.ts) — la vérité code ;
#   2. la table `SURFACES` de `detect-changed-surfaces.sh` — la vérité CI ;
#   3. les identités `modules/public-surfaces/<v>/identity/*-identity.ts` —
#      le `basePath` réellement servi.
#
# Exit 1 si une verticale manque d'un côté, si un basePath diverge, ou si une
# identité déclare un domaine absent du registre `docs/ops/DOMAINS.md`.
#
# Usage : dev-hub/tools/check-public-surfaces-deploy-parity.sh [repo_root]

set -euo pipefail

ROOT="${1:-$(git rev-parse --show-toplevel 2>/dev/null || true)}"
if [[ -z "${ROOT}" ]]; then
  ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
fi
cd "${ROOT}"

IDENTITY_FILE="front/web/src/modules/public-surfaces/kernel/domain/surface-identity.ts"
DETECTOR="dev-hub/tools/detect-changed-surfaces.sh"
MODULE_DIR="front/web/src/modules/public-surfaces"

errors=0
fail() { echo "::error::$*"; errors=$((errors + 1)); }

if [[ ! -f "${IDENTITY_FILE}" ]]; then
  fail "fichier d'identité introuvable : ${IDENTITY_FILE}"
  exit 1
fi

if [[ ! -f "${DETECTOR}" ]]; then
  fail "détecteur introuvable : ${DETECTOR}"
  exit 1
fi

# --- 1. Verticales déclarées dans le code ------------------------------------
# Bloc `SURFACE_VERTICALS = [ 'a', 'b', ... ] as const`.
CODE_VERTICALS="$(
  sed -n '/SURFACE_VERTICALS = \[/,/\] as const/p' "${IDENTITY_FILE}" \
    | grep -oE "'[a-z_]+'" \
    | tr -d "'" \
    | sort -u
)"

if [[ -z "${CODE_VERTICALS}" ]]; then
  fail "aucune verticale extraite de SURFACE_VERTICALS — le format du fichier a changé"
  exit 1
fi

# --- 2. Verticales du détecteur ----------------------------------------------
DETECTOR_VERTICALS="$(
  sed -n '/^SURFACES=(/,/^)/p' "${DETECTOR}" \
    | grep -oE "\\\$'[a-z_]+\\\\t" \
    | sed "s/\\\$'//; s/\\\\t//" \
    | sort -u
)"

if [[ -z "${DETECTOR_VERTICALS}" ]]; then
  fail "aucune verticale extraite de la table SURFACES du détecteur"
  exit 1
fi

# --- 3. Comparaison code ↔ détecteur -----------------------------------------
while IFS= read -r vertical; do
  [[ -z "${vertical}" ]] && continue
  if ! grep -qx "${vertical}" <<< "${DETECTOR_VERTICALS}"; then
    fail "verticale '${vertical}' déclarée dans SURFACE_VERTICALS mais ABSENTE du détecteur ${DETECTOR} — sa vitrine ne serait jamais déployée (#9591)"
  fi
done <<< "${CODE_VERTICALS}"

while IFS= read -r vertical; do
  [[ -z "${vertical}" ]] && continue
  if ! grep -qx "${vertical}" <<< "${CODE_VERTICALS}"; then
    fail "verticale '${vertical}' présente dans le détecteur mais ABSENTE de SURFACE_VERTICALS — entrée morte"
  fi
done <<< "${DETECTOR_VERTICALS}"

# --- 4. basePath : identité réelle ↔ détecteur -------------------------------
# Le nom du dossier de bounded context n'est pas toujours la verticale
# (`restaurant` vit dans `restaurants/`). Cette table est la seule exception
# tolérée, et elle est explicite : une verticale sans entrée retombe sur son
# propre nom.
module_dir_for() {
  case "$1" in
    restaurant) echo "restaurants" ;;
    *) echo "$1" ;;
  esac
}

# basePath déclaré par le détecteur pour une verticale.
#
# Les lignes du détecteur ont la forme `  $'restaurant\t/restaurants'` : le
# séparateur est la séquence LITTÉRALE `\t` (deux caractères), pas une tabulation
# — d'où le découpage explicite plutôt qu'un `IFS` ou un motif bash, où `\t`
# serait interprété comme la lettre `t`.
detector_base_path() {
  sed -n '/^SURFACES=(/,/^)/p' "${DETECTOR}" \
    | sed "s/^[[:space:]]*\\\$'//; s/'[[:space:]]*$//" \
    | awk -v v="$1" 'index($0, v "\\t") == 1 { print substr($0, length(v) + 3); exit }'
}

while IFS= read -r vertical; do
  [[ -z "${vertical}" ]] && continue

  dir="$(module_dir_for "${vertical}")"
  identity_file="$(find "${MODULE_DIR}/${dir}/identity" -name '*-identity.ts' 2>/dev/null | head -1)"

  if [[ -z "${identity_file}" ]]; then
    fail "verticale '${vertical}' sans fichier d'identité dans ${MODULE_DIR}/${dir}/identity/"
    continue
  fi

  declared_path="$(grep -oE "basePath: '[^']+'" "${identity_file}" | head -1 | sed "s/basePath: '//; s/'//")"

  if [[ -z "${declared_path}" ]]; then
    fail "verticale '${vertical}' : basePath introuvable dans ${identity_file}"
    continue
  fi

  detector_path="$(detector_base_path "${vertical}")"

  if [[ "${declared_path}" != "${detector_path}" ]]; then
    fail "verticale '${vertical}' : basePath '${declared_path}' (identité) ≠ '${detector_path}' (détecteur) — le déploiement ne suivrait pas la bonne route"
  fi

  # La route doit exister : un basePath sans page ne déploie rien d'utile.
  if [[ ! -d "front/web/src/app${declared_path}" ]]; then
    fail "verticale '${vertical}' : aucune route 'front/web/src/app${declared_path}' — la vitrine n'est pas servie"
  fi
done <<< "${CODE_VERTICALS}"

# --- 4bis. Applications verticales indépendantes ----------------------------
for vertical in ${CODE_VERTICALS}; do
  app="front/web/${vertical}-app"
  for required in "${app}/package.json" "${app}/next.config.ts" "${app}/vercel.json" \
    "${app}/scripts/smoke-routes.mjs" "${app}/src/proxy.ts" "${app}/src/app/layout.tsx" \
    "${app}/src/app/robots.ts" "${app}/src/app/sitemap.ts"; do
    [[ -f "${required}" ]] || fail "application '${vertical}' incomplète : fichier absent ${required}"
  done
done

if ! grep -qF 'run: npm run smoke' .github/workflows/surface-apps-ci.yml; then
  fail "la CI des surfaces doit exécuter les smoke tests des applications autonomes"
fi

if ! grep -qF 'front/web/src/modules/public-surfaces/**' .github/workflows/surface-apps-ci.yml; then
  fail "la CI doit reconstruire les apps quand un module ou une identité du registre partagé change"
fi

if [[ ! -d 'front/web/src/app/business' || ! -d 'front/web/src/app/decouvrir' ]]; then
  fail "la vitrine globale doit conserver /business et /decouvrir pendant l'extraction Restaurant"
fi

# --- 5. Domaine canonique déclaré dans le registre ops -----------------------
DOMAINS_DOC="docs/ops/DOMAINS.md"
if [[ -f "${DOMAINS_DOC}" ]]; then
  while IFS= read -r vertical; do
    [[ -z "${vertical}" ]] && continue

    identity_file="$(find "${MODULE_DIR}/$(module_dir_for "${vertical}")/identity" -name '*-identity.ts' 2>/dev/null | head -1)"
    [[ -z "${identity_file}" ]] && continue

    domain="$(grep -oE "canonicalDomain: '[^']+'" "${identity_file}" | head -1 | sed "s/canonicalDomain: '//; s/'//")"
    [[ -z "${domain}" ]] && continue

    if ! grep -qF "${domain}" "${DOMAINS_DOC}"; then
      fail "verticale '${vertical}' : domaine '${domain}' absent de ${DOMAINS_DOC} — la garde anti-drift des domaines le refuserait"
    fi
  done <<< "${CODE_VERTICALS}"
fi

# --- 6. Verticales en attente de configuration Vercel -------------------------
# `PENDING_VERCEL_SURFACES` évite qu'une vitrine dont le déploiement n'est pas
# vérifié rende `main` rouge en permanence. Cette garde ne peut pas lire les
# secrets GitHub ni interroger Vercel : elle vérifie uniquement, hors réseau,
# que chaque entrée est une verticale connue et que son état est documenté dans
# le runbook. Le propriétaire doit confirmer les paramètres et retirer l'entrée
# quand le déploiement indépendant peut être lancé.
PENDING_BLOCK="$(sed -n '/^PENDING_VERCEL_SURFACES=(/,/^)/p' "${DETECTOR}")"
if [[ -n "${PENDING_BLOCK}" ]]; then
  PENDING_VERTICALS="$(
    grep -oE "\\\$'[a-z_]+'" <<< "${PENDING_BLOCK}" | sed "s/\\\$'//; s/'//" | sort -u
  )"
  RUNBOOK="docs/ops/PUBLIC_SURFACES_DEPLOY.md"

  while IFS= read -r vertical; do
    [[ -z "${vertical}" ]] && continue

    if ! grep -qx "${vertical}" <<< "${DETECTOR_VERTICALS}"; then
      fail "PENDING_VERCEL_SURFACES contient '${vertical}', absent de la table SURFACES — faute de frappe : la vraie verticale échouerait toujours sur push main (#9384)"
    fi

    if [[ -f "${RUNBOOK}" ]] && ! grep -qF "${vertical}" "${RUNBOOK}"; then
      fail "verticale '${vertical}' déclarée EN ATTENTE de configuration Vercel mais absente de ${RUNBOOK} — l'état doit être documenté, pas seulement codé"
    fi
  done <<< "${PENDING_VERTICALS}"
fi

# --- 7. Secrets Vercel à portée minimale --------------------------------------
# CodeQL signalait l'indexation dynamique de `secrets` par matrix.surface :
# une valeur issue du job détecteur pouvait sélectionner n'importe quel secret
# du dépôt/de l'organisation. Chaque verticale doit avoir un appel réutilisable
# fixe qui ne transmet que ses trois secrets dédiés.
DEPLOY_WORKFLOW=".github/workflows/public-surfaces-deploy.yml"
SINGLE_DEPLOY_WORKFLOW=".github/workflows/public-surface-deploy-single.yml"
if grep -Eq 'secrets[[:space:]]*\[' "${DEPLOY_WORKFLOW}" "${SINGLE_DEPLOY_WORKFLOW}"; then
  fail "un workflow de vitrines indexe le contexte secrets dynamiquement — transmettre uniquement des secrets nommés et fixes"
fi

for vertical in ${CODE_VERTICALS}; do
  upper="$(tr '[:lower:]' '[:upper:]' <<< "${vertical}")"
  if ! grep -qF "deploy-${vertical}:" "${DEPLOY_WORKFLOW}"; then
    fail "verticale '${vertical}' sans job de déploiement à secrets minimaux"
  fi
  for suffix in TOKEN ORG_ID PROJECT_ID; do
    if ! grep -qF "secrets.VERCEL_SURFACE_${upper}_${suffix}" "${DEPLOY_WORKFLOW}"; then
      fail "verticale '${vertical}' sans référence explicite au secret VERCEL_SURFACE_${upper}_${suffix}"
    fi
  done
done

for secret_name in VERCEL_TOKEN VERCEL_ORG_ID VERCEL_PROJECT_ID; do
  if ! grep -qF "secrets.${secret_name}" "${SINGLE_DEPLOY_WORKFLOW}"; then
    fail "le workflow réutilisable ne consomme pas le secret minimal '${secret_name}'"
  fi
done

if [[ "${errors}" -gt 0 ]]; then
  echo ""
  echo "Parité vitrines ↔ déploiement : ${errors} écart(s) (#9591)."
  exit 1
fi

echo "Parité vitrines ↔ déploiement : OK ($(wc -l <<< "${CODE_VERTICALS}" | tr -d ' ') verticales, basePath et domaines alignés)."
