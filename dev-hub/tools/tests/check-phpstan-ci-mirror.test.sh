#!/usr/bin/env bash
# ============================================================================
# Test de la garde du miroir PHPStan (issue #3310).
#
# Une garde n'existe que si on l'a vue ROUGE : l'auto-test couvre 5 cas
# (2 verts, 3 rouges dont un heredoc absent et un miroir absent), la garde est
# ensuite verifiee verte sur le depot, et le test exige qu'elle soit branchee
# dans `architecture-check.yml` avec son propre test — une garde jamais appelee
# ne protege rien (lecon #8013/#8024).
#
# Aucun reseau, aucun binaire externe hors bash/mktemp/python3.
# Sortie ASCII uniquement (console Windows cp1252, lecon #5875).
# ============================================================================
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "${here}/../../.." && pwd)"
guard="${here}/../check-phpstan-ci-mirror.sh"
workflow="${root}/.github/workflows/architecture-check.yml"

fail() {
  echo "[phpstan-ci-mirror.test] KO: $*" >&2
  exit 1
}

[[ -f "${guard}" ]] || fail "garde introuvable : ${guard}"

# 1. Auto-test interne : 5 cas, 3 rouges (derive, heredoc absent, miroir absent).
if ! out="$(bash "${guard}" --self-test 2>&1)"; then
  echo "${out}" >&2
  fail "l'auto-test de la garde echoue."
fi
[[ "${out}" == *"self-test OK (5 cas"* ]] || fail "auto-test incomplet : ${out}"
[[ "${out}" == *"3 rouges, 2 verts"* ]] || fail "auto-test incomplet : ${out}"

# 2. Verte sur le depot : le miroir committe doit etre identique au heredoc.
if ! out="$(bash "${guard}" "${root}" 2>&1)"; then
  echo "${out}" >&2
  fail "le miroir api/phpstan.ci.neon a derive du heredoc de tests.yml."
fi
[[ "${out}" == *"ligne(s) de parametres identiques"* ]] || fail "sortie inattendue : ${out}"

# 3. La garde ET son test sont branches dans architecture-check.yml.
[[ -f "${workflow}" ]] || fail "workflow introuvable : ${workflow}"
grep -q "check-phpstan-ci-mirror.sh ." "${workflow}" \
  || fail "garde jamais appelee : ${workflow} ne lance pas la garde du miroir PHPStan."
grep -q "tests/check-phpstan-ci-mirror.test.sh" "${workflow}" \
  || fail "le test de la garde n'est pas execute par ${workflow}."

echo "[phpstan-ci-mirror.test] OK: garde branchee, 5 cas, derive impossible en silence."
