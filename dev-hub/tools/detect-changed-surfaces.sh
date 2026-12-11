#!/usr/bin/env bash
# detect-changed-surfaces.sh — quelles vitrines publiques doivent être déployées ?
#
# Issue #9591. Le dépôt avait déjà ce principe pour la Vitrine, l'API et les
# apps mobiles : un front n'est redéployé que si du code qui le concerne a
# changé. Les vitrines verticales grand public n'avaient rien — un correctif
# dans `modules/public-surfaces/pharmacy/**` aurait reconstruit les six.
#
# ## Périmètre d'une vitrine
#
# Une vitrine verticale est concernée par un diff dès qu'il touche :
#   - son bounded context  : front/web/src/modules/public-surfaces/<v>/**
#   - sa route publique    : front/web/src/app/<basePath>/**
#   - ou le NOYAU partagé  : kernel/**, copy/**, portal/**, registry.ts, index.ts
#   - toute identité       : modules/public-surfaces/<v>/identity/**
#   - le runtime partagé   : src/lib/**, API proxy, feuille de style globale
#
# Une modification du noyau concerne TOUTES les vitrines — c'est le prix de la
# factorisation : le noyau porte le contraste, l'identité et le rendu communs,
# donc le corriger change le rendu de chaque surface. Le nier produirait des
# vitrines désynchronisées.
# Les identités sont aussi partagées : `surfaceRegistry` les importe toutes et
# chaque proxy compare leurs préfixes pour refuser les routes des autres hôtes.
#
# ## Sortie
#
# Une ligne JSON par exécution :
#   {"surfaces":["pharmacy","restaurants"],"shared":false,"all":false}
#
# `surfaces` liste les verticales touchées (vide si aucune). `all: true` quand
# le noyau a changé (toutes les vitrines doivent partir). Les consommateurs
# (workflow `public-surfaces-deploy.yml`) utilisent `surfaces` comme matrice.
#
# ## Usage
#
#   dev-hub/tools/detect-changed-surfaces.sh --base origin/main --head HEAD
#   git diff --name-only | dev-hub/tools/detect-changed-surfaces.sh --stdin
#
# Exit 1 sur argument inconnu ou sur `git diff` impossible : un échec silencieux
# ici déploierait zéro vitrine alors qu'un diff existe (pire que déployer trop).

set -euo pipefail

BASE=""
HEAD="HEAD"
FROM_STDIN=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --base) BASE="${2:-}"; shift 2 ;;
    --head) HEAD="${2:-}"; shift 2 ;;
    --stdin) FROM_STDIN=1; shift ;;
    -h|--help)
      sed -n '2,30p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
      exit 0
      ;;
    *) echo "::error::argument inconnu : $1" >&2; exit 1 ;;
  esac
done

# --- Registre des vitrines ---------------------------------------------------
# vertical<TAB>basePath. Miroir de SURFACE_VERTICALS et des identités
# (modules/public-surfaces/<v>/identity/*-identity.ts). La garde
# `check-public-surfaces-deploy-parity.sh` vérifie que ce miroir est complet :
# ajouter une verticale sans ligne ici fait échouer la CI.
SURFACES=(
  $'restaurant\t/restaurants'
  $'retail\t/boutiques'
  $'hospitality\t/stay'
  $'trade\t/entreprises'
  $'travel\t/billets'
  $'pharmacy\t/pharmacies'
  $'vtc\t/operateurs'
  # #9629 — verticale Emploi. Sa vitrine publique vit sous `/emploi`.
  $'careers\t/emploi'
)

# Toutes les identités ont maintenant un répertoire d'application. Aucun alias
# n'est servi uniquement par le build marketing global.
NO_VERCEL_SURFACES=()

# --- Verticales EN ATTENTE de configuration Vercel ----------------------------
# Une verticale dont le déploiement séparé n'est pas encore vérifié : projet,
# racine, sources hors racine, variables, secrets ou domaine. Différence avec
# `NO_VERCEL_SURFACES` : là-bas aucun projet dédié n'est prévu ; ici un projet
# dédié existe ou est prévu, mais le déploiement n'est pas encore sûr.
#
# Pourquoi cette liste existe : la règle #7994 §4 (« un push main qui touche une
# vitrine sans déploiement possible doit être visible ») rendait `main` ROUGE en
# permanence dès qu'une vitrine sans configuration validée était touchée — et un `main`
# rouge en permanence ne rend plus visible la régression qu'il devait signaler.
# Ces verticales sortent donc de `deployable` (pas de job qui échoue) mais
# restent dans `surfaces`, et le workflow émet un `::warning::` + une entrée de
# step summary qui nomme les vitrines en attente.
#
# `check-public-surfaces-deploy-parity.sh` vérifie que les verticales listées
# sont connues et documentées. Il ne peut pas lire les secrets GitHub ni
# confirmer les paramètres Vercel : cette vérification reste une étape ops.
PENDING_VERCEL_SURFACES=(
  $'restaurant'
  $'retail'
  $'hospitality'
  $'trade'
  $'travel'
  $'pharmacy'
  $'vtc'
  $'careers'
)

if [[ "${FROM_STDIN}" -eq 1 ]]; then
  CHANGED="$(cat)"
else
  if [[ -z "${BASE}" ]]; then
    echo "::error::--base requis (ou --stdin)" >&2
    exit 1
  fi
  CHANGED="$(git diff --name-only "${BASE}...${HEAD}" || {
    echo "::error::git diff ${BASE}...${HEAD} impossible" >&2
    exit 1
  })"
fi

# --- Détection ---------------------------------------------------------------
declare -A HIT=()
SHARED=0

while IFS= read -r path; do
  [[ -z "${path}" ]] && continue

  # Noyau partagé : toute la surface est concernée. Le registre importe
  # statiquement toutes les identités ; chaque proxy s'en sert pour refuser
  # les préfixes des autres verticales. Modifier une identité change donc la
  # frontière de routes de toutes les surfaces, pas seulement de son module.
  case "${path}" in
    front/web/src/modules/public-surfaces/kernel/*|\
    front/web/src/modules/public-surfaces/copy/*|\
    front/web/src/modules/public-surfaces/portal/*|\
    front/web/src/modules/public-surfaces/registry.ts|\
    front/web/src/modules/public-surfaces/index.ts|\
    front/web/src/modules/public-surfaces/*/identity/*|\
    front/web/src/modules/vitrine/*|\
    front/web/src/lib/*|\
    front/web/src/app/api/v1/*|\
    front/web/src/app/sitemap.ts|\
    front/web/src/app/terms/*|\
    front/web/src/app/privacy/*|\
    front/web/src/app/mentions-legales/*|\
    front/web/src/app/globals.css|\
    front/web/src/components/JsonLd.tsx|\
    front/web/package.json|\
    front/web/package-lock.json|\
    .github/workflows/public-surfaces-deploy.yml|\
    dev-hub/tools/detect-changed-surfaces.sh)
      SHARED=1
      continue
      ;;
  esac

  for entry in "${SURFACES[@]}"; do
    vertical="${entry%%$'\t'*}"
    base_path="${entry##*$'\t'}"

    # Bounded context de la verticale.
    if [[ "${path}" == "front/web/src/modules/public-surfaces/${vertical}/"* ]]; then
      HIT["${vertical}"]=1
      continue 2
    fi

    # Chaque surface possède son propre projet Next.js, tout en important les
    # modules partagés depuis front/web/src via Turbopack.
    if [[ "${path}" == "front/web/${vertical}-app/"* ]]; then
      HIT["${vertical}"]=1
      continue 2
    fi

    # Ses parcours boutique et commande ne sont pas sous /restaurants.
    if [[ "${vertical}" == "restaurant" && ( "${path}" == "front/web/src/app/shop/"* || "${path}" == "front/web/src/app/order/"* ) ]]; then
      HIT["${vertical}"]=1
      continue 2
    fi

    # Ressources copiées dans chaque build standalone.
    if [[ "${path}" == "front/web/public/surfaces/${vertical}/"* || "${path}" == "front/web/public/og/surfaces/${vertical}.png" ]]; then
      HIT["${vertical}"]=1
      continue 2
    fi

    # Route publique de la verticale (`/stay` couvre `/stay/**`).
    if [[ "${path}" == "front/web/src/app${base_path}" || "${path}" == "front/web/src/app${base_path}/"* ]]; then
      HIT["${vertical}"]=1
      continue 2
    fi
  done
done <<< "${CHANGED}"

if [[ "${SHARED}" -eq 1 ]]; then
  for entry in "${SURFACES[@]}"; do
    HIT["${entry%%$'\t'*}"]=1
  done
fi

# --- Sortie JSON (triée : la matrice CI doit être stable d'un run à l'autre) --
# `surfaces` = toutes les verticales touchées (information, step summary).
# `deployable` = celles qui ont réellement un projet Vercel à déployer (#9638).
LIST=""
DEPLOYABLE=""
PENDING=""
for entry in "${SURFACES[@]}"; do
  vertical="${entry%%$'\t'*}"
  if [[ -n "${HIT[${vertical}]:-}" ]]; then
    LIST="${LIST:+${LIST},}\"${vertical}\""

    skip=0
    for no_vercel in "${NO_VERCEL_SURFACES[@]}"; do
      if [[ "${no_vercel}" == "${vertical}" ]]; then
        skip=1
        break
      fi
    done

    # En attente de provisionnement : pas de job (il échouerait à chaque push),
    # mais signalé explicitement pour que le retard reste visible.
    for pending in "${PENDING_VERCEL_SURFACES[@]}"; do
      if [[ "${pending}" == "${vertical}" ]]; then
        skip=1
        PENDING="${PENDING:+${PENDING},}\"${vertical}\""
        break
      fi
    done

    if [[ "${skip}" -eq 0 ]]; then
      DEPLOYABLE="${DEPLOYABLE:+${DEPLOYABLE},}\"${vertical}\""
    fi
  fi
done

ALL="false"
if [[ "${SHARED}" -eq 1 ]]; then
  ALL="true"
fi

printf '{"surfaces":[%s],"deployable":[%s],"pending":[%s],"shared":%s,"all":%s}\n' "${LIST}" \
  "${DEPLOYABLE}" \
  "${PENDING}" \
  "$([[ "${SHARED}" -eq 1 ]] && echo true || echo false)" "${ALL}"
