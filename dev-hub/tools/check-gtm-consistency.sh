#!/usr/bin/env bash
# ============================================================
# check-gtm-consistency.sh — garde anti-contradiction des documents GTM
# (issue #10105, décision : docs/GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md)
#
# Contexte : l'audit du 2026-12-01 a trouvé **deux stratégies commerciales
# incompatibles cohabitant dans docs/GOTO_MARKET/, toutes deux marquées
# « actives »** — PME 5-250 avec essai gratuit 14 jours d'un côté, groupes
# 500-5 000 avec pilote payant 12 semaines de l'autre. Un commercial qui
# lisait le dépôt ne pouvait pas savoir quelle cible travailler.
#
# La PR #10068 a tranché (ADR-GTM-001) et marqué l'ancienne `SUPERSEDED`.
# Mais rien n'empêchait la dérive de revenir : un futur document pouvait
# ré-affirmer l'ancienne cible sans que la CI bronche.
#
# Cette garde vérifie que tout document de docs/GOTO_MARKET/ qui se déclare
# ACTIF ne contredit pas la décision :
#   1. la cible (PME 5-250 vs groupe 500-5 000) ;
#   2. le ticket (1,5-6 k€ vs 30-80 k€) ;
#   3. le mode d'entrée (essai gratuit 14 j vs pilote payant 12 semaines).
#
# Un document `SUPERSEDED` / `archivé` a le droit de décrire l'ancienne
# stratégie : c'est de l'histoire, et l'histoire a de la valeur. C'est
# seulement un document qui se dit ACTIF et qui contredit qui est un bug.
#
# Usage :
#   dev-hub/tools/check-gtm-consistency.sh              # vérifie (CI)
#   dev-hub/tools/check-gtm-consistency.sh --self-test  # prouve le détecteur
#
# Sortie : 0 conforme · 1 contradiction détectée · 2 erreur d'usage
# ============================================================
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
GTM_DIR="${ROOT}/docs/GOTO_MARKET"
DIST_DIR="${ROOT}/docs/DISTRIBUTION"
ADR="${GTM_DIR}/ADR_GTM_001_STRATEGIE_UNIQUE.md"

SELF_TEST=0
if [[ "${1:-}" == "--self-test" ]]; then
  SELF_TEST=1
elif [[ -n "${1:-}" ]]; then
  echo "usage: $0 [--self-test]" >&2
  exit 2
fi

if [[ ! -f "${ADR}" ]]; then
  echo "::error::ADR-GTM-001 introuvable (${ADR}) — la décision de référence a disparu." >&2
  exit 1
fi

# L'ADR doit rester « Accepté » : une décision retirée sans remplaçant
# laisserait le dossier sans arbitrage, ce qui est exactement l'état que
# l'audit a condamné.
if ! grep -qiE '^\s*>\s*\*\*Statut\s*:?\*\*\s*Accept' "${ADR}"; then
  echo "::error::ADR-GTM-001 n'est plus au statut « Accepté » — arbitrer avant de continuer." >&2
  exit 1
fi

# Un document est ACTIF s'il ne déclare pas explicitement le contraire.
# On cherche les marqueurs de statut en début de fichier (les 20 premières
# lignes) : c'est là que les documents du dossier déclarent leur statut.
is_superseded() {
  local file="$1"
  head -20 "${file}" | grep -qiE 'SUPERSEDED|superseded|archiv[ée]|obsol[èe]te|remplac[ée] par'
}

# ADR-GTM-001 conserve explicitement l'essai 14 jours **pour les leads cold
# et warm**, comme canal SECONDAIRE self-serve. Un document qui se déclare
# tel n'est donc pas en contradiction : il outille le canal secondaire, pas
# la stratégie principale. Sans ce marqueur, la garde interdirait de
# documenter un canal que la décision a gardé — et pousserait à supprimer
# du contenu utile.
is_secondary_selfserve() {
  local file="$1"
  head -20 "${file}" | grep -qiE 'canal secondaire|self-serve secondaire|p[ée]rim[èe]tre\s*:?\s*self-serve'
}

# Motifs qui contredisent la décision. Volontairement étroits : on ne veut
# pas signaler une mention historique (« l'ancienne hypothèse PME ») mais
# une réaffirmation opérationnelle.
CONTRADICTIONS=(
  'essai gratuit de 14 jours|essai gratuit 14 jours|essai de 14 jours|14[- ]day free trial|free 14[- ]day trial'
  'PME de terrain 5[- ]250|PME 5[- ]250|5[- ]250 salari'
  '1,5[- ]6 ?k€|1\.5[- ]6 ?k€'
)

# Les documents du dossier contiennent des tableaux « Avant | Après » qui
# DÉCRIVENT le changement de stratégie : `| Ticket 1,5-6 k€/an | **Ticket
# 30-80 k€/an** |` n'est pas une contradiction, c'est la trace de la
# décision. On ignore donc les lignes de tableau dont l'en-tête porte
# « Avant » — sans quoi la garde crierait sur les documents qui ont
# justement fait le travail.
#
# `awk` suit l'en-tête de tableau courant : une ligne `| ... |` hérite du
# dernier en-tête vu, et un en-tête est la première ligne `|` d'un bloc.
filter_comparison_rows() {
  awk '
    /^\|/ {
      if (!in_table) { in_table = 1; header = $0 }
      if ($0 == header) next
      if (header ~ /Avant/ && header ~ /Apr[èe]s/) next
      print
      next
    }
    { in_table = 0; header = ""; print }
  ' "$1"
}

# --- Ordre de marche non qualifie (issue #10367) ---------------------------
#
# Le depot contient DEUX ordres de marche, et ils ne se contredisent que si on
# les confond : l'ordre de VENTE (Maghreb d'abord, cout marginal deja paye) et
# l'ordre d'INGENIERIE (Golfe d'abord, ticket le plus eleve). Un document qui
# affirme un ordre de marche sans dire a quelle question il repond recree
# exactement la contradiction que l'arbitrage a fermee.
#
# On ne signale donc PAS la coexistence des deux ordres : on signale un ordre
# affirme sans qualification. Un document qui nomme « ordre de vente » ou
# « ordre d'ingenierie » a le droit de coexister avec l'autre.
#
# Motifs d'un ordre affirme : une fleche de sequence entre marches, ou un
# « d'abord » explicite. On n'accepte PAS la virgule : « DZ, MA, TN » est une
# enumeration de pays (une liste de communautes, par exemple), pas un ordre.
# Confondre les deux ferait crier la garde sur des listes — et une garde qui
# crie a tort est une garde qu'on desactive.
ORDER_PATTERNS=(
  'DZ[^A-Za-z]{0,4}(->|→|puis)[^A-Za-z]{0,4}(MA|TN)'
  'Golfe[^A-Za-z]{0,6}(->|→|puis|d.abord)'
  'Maghreb[^A-Za-z]{0,6}(->|→|puis|d.abord)'
)

# Un document qualifie son ordre s'il nomme explicitement la question a
# laquelle il repond. Les deux formulations canoniques sont « ordre de vente »
# et « ordre d'ingenierie » (INTERNATIONAL.md §0.1).
is_order_qualified() {
  local file="$1"
  grep -qiE 'ordre de vente|ordre d.ing[ée]nierie|ordre d.investissement' "${file}"
}

scan_distribution_order() {
  local file="$1"
  local rel="${file#"${ROOT}/"}"

  if is_superseded "${file}"; then
    return 0
  fi

  # Le document ne parle pas d'ordre de marche : rien a qualifier.
  local filtered
  filtered="$(filter_comparison_rows "${file}")"

  local pattern hit
  for pattern in "${ORDER_PATTERNS[@]}"; do
    hit="$(printf '%s\n' "${filtered}" | grep -nEi "${pattern}" | head -1 || true)"
    if [[ -n "${hit}" ]]; then
      if ! is_order_qualified "${file}"; then
        echo "::error file=${rel}::Ordre de marche non qualifie : « ${hit%%$'\n'*}' » — precisez « ordre de vente » ou « ordre d'ingenierie » (INTERNATIONAL.md §0.1)." >&2
        fail=1
      fi
      break
    fi
  done
}

fail=0
checked=0
dist_checked=0

scan_file() {
  local file="$1"
  local rel="${file#"${ROOT}/"}"

  if is_superseded "${file}"; then
    return 0
  fi

  # Un document explicitement limité au canal secondaire self-serve outille
  # ce qu'ADR-GTM-001 a conservé : il n'a pas à porter la cible entreprise.
  if is_secondary_selfserve "${file}"; then
    return 0
  fi

  checked=$((checked + 1))

  local filtered
  filtered="$(filter_comparison_rows "${file}")"

  local pattern
  for pattern in "${CONTRADICTIONS[@]}"; do
    local hit
    hit="$(printf '%s\n' "${filtered}" | grep -nEi "${pattern}" | head -3 || true)"
    if [[ -n "${hit}" ]]; then
      echo "::error file=${rel}::Contredit ADR-GTM-001 (document actif) : ${hit%%$'\n'*}" >&2
      fail=1
    fi
  done
}

if [[ "${SELF_TEST}" -eq 1 ]]; then
  tmp="$(mktemp -d)"
  trap 'rm -rf "${tmp}"' EXIT

  # Chaque cas est vérifié SÉPARÉMENT : un self-test qui ne prouve que le
  # cas positif laisserait passer une garde qui crie sur tout (donc qu'on
  # désactiverait au premier faux positif).
  assert_case() {
    local name="$1" expected="$2" content="$3"
    local dir="${tmp}/${name}"
    mkdir -p "${dir}"
    printf '%s' "${content}" > "${dir}/doc.md"

    fail=0
    checked=0
    scan_file "${dir}/doc.md" 2>/dev/null

    if [[ "${fail}" -eq "${expected}" ]]; then
      echo "  ok   ${name} (attendu: $([[ ${expected} -eq 1 ]] && echo 'signale' || echo 'silencieux'))"
      return 0
    fi
    echo "  FAIL ${name} (attendu: $([[ ${expected} -eq 1 ]] && echo 'signale' || echo 'silencieux'))" >&2
    return 1
  }

  rc=0
  # 1. Document actif qui réaffirme l'ancienne stratégie → doit être signalé.
  assert_case "actif-contradictoire" 1 \
    '# Faux doc

> **Statut :** actif

Nous visons les PME 5-250 avec un essai gratuit 14 jours.
' || rc=1

  # 2. Même contenu marqué SUPERSEDED → doit passer (c'est de l'histoire).
  assert_case "superseded" 0 \
    '# Faux doc

> **Statut :** SUPERSEDED (2026-12-01)

Nous visions les PME 5-250 avec un essai gratuit 14 jours.
' || rc=1

  # 3. Document actif aligné sur la décision → doit passer.
  assert_case "aligne" 0 \
    '# Faux doc

> **Statut :** actif

Nous visons les groupes de 500 a 5 000 salaries, pilote payant 12 semaines.
' || rc=1

  # 4. Tableau « Avant | Après » → doit passer : c'est la trace de la
  #    décision, pas une contradiction.
  assert_case "tableau-avant-apres" 0 \
    '# Faux doc

> **Statut :** actif

| Avant | Apres |
|---|---|
| Ticket 1,5-6 k€/an | **Ticket 30-80 k€/an** |
| « Essayer 14 jours » | **« Pilote payant 12 semaines »** |
' || rc=1

  # 5. Document déclaré canal secondaire self-serve → doit passer : ADR-GTM-001
  #    a explicitement conservé l'essai 14 jours pour les leads cold/warm.
  assert_case "canal-secondaire" 0 \
    '# Faux doc

> **Périmètre : canal secondaire self-serve.**

Essai gratuit de 14 jours pour les PME 5-250 entrantes.
' || rc=1

  # --- Ordre de marché non qualifié (#10367) ---
  # 6. Ordre de marché affirmé SANS qualification → doit être signalé.
  assert_order_case() {
    local name="$1" expected="$2" content="$3"
    local dir="${tmp}/${name}"
    mkdir -p "${dir}"
    printf '%s' "${content}" > "${dir}/doc.md"

    fail=0
    scan_distribution_order "${dir}/doc.md" 2>/dev/null

    if [[ "${fail}" -eq "${expected}" ]]; then
      echo "  ok   ${name} (attendu: $([[ ${expected} -eq 1 ]] && echo 'signale' || echo 'silencieux'))"
      return 0
    fi
    echo "  FAIL ${name} (attendu: $([[ ${expected} -eq 1 ]] && echo 'signale' || echo 'silencieux'))" >&2
    return 1
  }

  assert_order_case "ordre-non-qualifie" 1 \
    '# Faux doc

> **Statut :** actif

Ordre : DZ → MA/TN → FR/BE → SN/CI.
' || rc=1

  # 7. Même ordre, mais qualifié « ordre de vente » → doit passer.
  assert_order_case "ordre-qualifie-vente" 0 \
    '# Faux doc

> **Statut :** actif

## 4.3 L'"'"'ordre — **ordre de vente**

DZ → MA/TN → FR/BE → SN/CI.
' || rc=1

  # 8. Ordre d'ingénierie qualifié → doit passer.
  assert_order_case "ordre-qualifie-ingenierie" 0 \
    '# Faux doc

> **Statut :** actif

Ordre d'"'"'ingénierie : Golfe d'"'"'abord, puis Afrique anglophone.
' || rc=1

  # 9. Document sans ordre de marché → silencieux (pas de faux positif).
  assert_order_case "sans-ordre" 0 \
    '# Faux doc

> **Statut :** actif

Nous parlons des marques et des canaux, pas d'"'"'ordre de marché.
' || rc=1

  if [[ "${rc}" -eq 0 ]]; then
    echo "SELF-TEST OK — 9/9 cas conformes."
    exit 0
  fi

  echo "SELF-TEST ÉCHEC — voir les cas ci-dessus." >&2
  exit 1
fi

shopt -s nullglob
for file in "${GTM_DIR}"/*.md; do
  # L'ADR lui-même cite les deux stratégies pour les comparer : il est la
  # référence, pas un candidat.
  [[ "$(basename "${file}")" == "ADR_GTM_001_STRATEGIE_UNIQUE.md" ]] && continue
  scan_file "${file}"
done

# docs/DISTRIBUTION/ : la garde y cherche un ordre de marché NON QUALIFIÉ
# (issue #10367). Les documents de distribution ne portent pas la cible
# entreprise d'ADR-GTM-001, donc on n'y applique pas les motifs de
# contradiction — seulement la règle de qualification de l'ordre.
for file in "${DIST_DIR}"/*.md; do
  scan_distribution_order "${file}"
  dist_checked=$((dist_checked + 1))
done

if [[ "${fail}" -ne 0 ]]; then
  echo "" >&2
  echo "Corrigez le document, ou marquez-le explicitement « SUPERSEDED » s'il décrit" >&2
  echo "une hypothèse abandonnée. Référence : docs/GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md" >&2
  exit 1
fi

echo "Cohérence GTM OK — ${checked} document(s) actif(s) aligné(s) sur ADR-GTM-001, ${dist_checked} document(s) de distribution à ordre qualifié."
exit 0
