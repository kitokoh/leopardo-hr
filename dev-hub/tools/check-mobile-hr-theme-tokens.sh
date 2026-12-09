#!/usr/bin/env bash
# #10454 — garde anti-regression : palette SOMBRE codee en dur dans les ecrans.
#
# `validate-mobile-color-tokens.ps1` interdit les litteraux `Color(0x...)` hors
# de `AppColors`, mais il ne voit PAS l'usage direct des constantes sombres de
# la palette (`AppColors.bgDark`, `cardDark`, `textDark`, `textMutedDark`...).
# C'est exactement ce qui s'etait produit dans `contract_screen.dart` et
# `organigramme_screen.dart` : l'ecran restait sombre en mode clair et ecrasait
# le theme tenant applique par `app.dart` (`ThemeMode.system` +
# `TenantTheme.apply`).
#
# PERIMETRE (important) : la garde est BLOQUANTE sur les apps listees dans
# `--enforce` (defaut : leopardo_hr, l'app de l'issue #10454). Les autres apps
# portent encore la meme dette (#10478) : elles sont COMPTEES et signalees en
# avertissement, sans faire echouer la CI. Des qu'une app est migree, on
# l'ajoute a la liste `--enforce` — la garde ne perd jamais de terrain.
#
# Les constantes `*Dark` restent legitimes dans `leopardo_core/lib/core/`
# (themes, design system) : seuls les ECRANS sont inspectes.
#
# Usage : bash dev-hub/tools/check-mobile-hr-theme-tokens.sh [root] [app...]
set -euo pipefail

ROOT="${1:-.}"
shift || true
APPS_ROOT="${ROOT}/front/mobile_apps"

if [[ ! -d "${APPS_ROOT}" ]]; then
  echo "::error::check-mobile-hr-theme-tokens: ${APPS_ROOT} introuvable."
  exit 1
fi

# Apps sur lesquelles la garde est bloquante. Toute app listee doit etre a zero.
if [[ $# -gt 0 ]]; then
  ENFORCED=("$@")
else
  ENFORCED=(leopardo_hr)
fi

# Constantes de la palette qui n'ont de sens QUE dans un theme sombre. Un ecran
# qui les utilise directement ignore `Theme.of(context).brightness`.
FORBIDDEN='AppColors\.(bgDark|cardDark|textDark|textMutedDark|textOnDark|borderDark)\b'

enforced_failures=0
advised_failures=0
advised_apps=""

for app in $(find "${APPS_ROOT}" -maxdepth 1 -mindepth 1 -type d -printf '%f\n' | sort); do
  # `leopardo_core` et `leopardo_surface` portent le design system, pas des
  # ecrans produit : hors perimetre.
  case "${app}" in
    leopardo_core|leopardo_surface|build) continue ;;
  esac

  app_enforced=false
  for target in "${ENFORCED[@]}"; do
    [[ "${target}" == "${app}" ]] && app_enforced=true
  done

  app_count=0
  while IFS= read -r -d '' file; do
    # On ignore les lignes de commentaire : le commentaire qui EXPLIQUE la
    # migration cite forcement les constantes d'origine.
    hits="$(grep -nE "${FORBIDDEN}" "${file}" \
      | grep -vE '^[0-9]+:[[:space:]]*(//|\*|/\*)' || true)"
    [[ -z "${hits}" ]] && continue

    while IFS= read -r hit; do
      [[ -z "${hit}" ]] && continue
      if [[ "${app_enforced}" == "true" ]]; then
        echo "::error file=${file},line=${hit%%:*}::palette sombre codee en dur : utilisez AppColors.*For(context) (issue #10454)."
        enforced_failures=$((enforced_failures + 1))
      fi
      app_count=$((app_count + 1))
    done <<< "${hits}"
  done < <(find "${APPS_ROOT}/${app}" \
    -path "*/build" -prune -o \
    -name '*.dart' -print0)

  if [[ "${app_count}" -gt 0 ]]; then
    if [[ "${app_enforced}" == "true" ]]; then
      echo "  ${app} : ${app_count} reference(s) BLOQUANTE(S)."
    else
      echo "::warning::${app} : ${app_count} reference(s) a la palette sombre (dette #10478, non bloquant)."
      advised_failures=$((advised_failures + app_count))
      advised_apps="${advised_apps} ${app}(${app_count})"
    fi
  fi
done

if [[ "${enforced_failures}" -gt 0 ]]; then
  echo ""
  echo "check-mobile-hr-theme-tokens : ${enforced_failures} reference(s) dans les apps sous garde (${ENFORCED[*]})."
  echo "Migration : AppColors.bgDark -> AppColors.backgroundFor(context),"
  echo "            AppColors.cardDark -> AppColors.surfaceFor(context),"
  echo "            AppColors.textDark -> AppColors.textPrimaryFor(context),"
  echo "            AppColors.textMutedDark -> AppColors.textSecondaryFor(context)."
  exit 1
fi

if [[ "${advised_failures}" -gt 0 ]]; then
  echo "check-mobile-hr-theme-tokens : OK sous garde (${ENFORCED[*]}), dette restante hors garde :${advised_apps}"
else
  echo "check-mobile-hr-theme-tokens : OK (aucune palette sombre en dur dans un ecran d'app)."
fi
