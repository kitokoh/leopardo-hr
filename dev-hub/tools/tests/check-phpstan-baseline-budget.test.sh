#!/usr/bin/env bash
# ============================================================================
# Test de la garde du budget PHPStan (#7961 / #9978).
#
# Une garde n'existe que si on l'a vue ROUGE : l'auto-test interne couvre
# 4 cas (une entree morte dans la baseline, une entree morte dans la
# baseline strict, une baseline saine, un path qui designe un dossier
# existant). Le test verifie ensuite que la garde mesure bien 0 entree morte
# sur le depot, qu'elle est branchee dans `architecture-check.yml` et que son
# test y est execute : une garde jamais appelee ne protege rien (lecon
# #8013/#8024).
#
# Aucun reseau, aucun binaire externe hors bash/mktemp.
# Sortie ASCII uniquement (console Windows cp1252, lecon #5875).
# ============================================================================
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "${here}/../../.." && pwd)"
guard="${here}/../check-phpstan-baseline-budget.sh"
workflow="${root}/.github/workflows/architecture-check.yml"

fail() {
  echo "[phpstan-baseline-budget.test] KO: $*" >&2
  exit 1
}

[[ -f "${guard}" ]] || fail "garde introuvable : ${guard}"

# 1. L'auto-test interne : 1 baseline saine, 2 entrees mortes (dont une dans
#    la baseline strict), un dossier existant qui ne doit pas etre mort.
if ! out="$(bash "${guard}" --self-test 2>&1)"; then
  echo "${out}" >&2
  fail "l'auto-test de la garde echoue."
fi
[[ "${out}" == *"OK: 4 cas (2 rouges, 2 verts)"* ]] || fail "auto-test incomplet : ${out}"

# 2. Vert sur le depot courant : origin/main mesure 0 entree morte.
if ! out="$(bash "${guard}" origin/main api 2>&1)"; then
  echo "${out}" >&2
  fail "une entree morte reste dans les baselines du depot."
fi
[[ "${out}" == *"aucune entrée morte"* ]] || fail "sortie inattendue sur l'etat mort : ${out}"
[[ "${out}" == *"Cliquet #7961"* ]] || fail "sortie inattendue : ${out}"

# 3. La garde est branchee dans architecture-check.yml (sinon elle ne tourne
#    jamais), et son test est execute par le meme workflow.
[[ -f "${workflow}" ]] || fail "workflow introuvable : ${workflow}"
grep -q "check-phpstan-baseline-budget.sh origin/main api" "${workflow}" \
  || fail "garde jamais appelee : ${workflow} ne lance pas la garde du budget PHPStan."
grep -q "tests/check-phpstan-baseline-budget.test.sh" "${workflow}" \
  || fail "le test de la garde n'est pas execute par ${workflow}."

echo "[phpstan-baseline-budget.test] OK: garde branchee, 4 cas, 0 entree morte."
