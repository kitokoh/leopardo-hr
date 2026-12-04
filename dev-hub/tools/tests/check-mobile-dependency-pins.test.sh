#!/usr/bin/env bash
# ============================================================================
# Test de la garde des pins de dependance voluntaires (#10118).
#
# Une garde n'existe que si on l'a vue ROUGE : l'auto-test interne couvre
# l'arbre sain et 6 mutations, dont l'etat reel laisse par #10118 (pubspec et
# lock en 7.5.0) et la suppression de la regle `ignore` Dependabot. Le test
# verifie ensuite que la garde est effectivement branchee dans un workflow et
# que Dependabot ignore bien les deux dependances : une garde jamais appelee ne
# protege rien (lecon #8013/#8024), et une regle `ignore` disparue fait
# revenir le bump que la garde ne ferait que constater.
#
# Aucun reseau, aucun binaire externe hors bash/sed/awk/mktemp.
# Sortie ASCII uniquement (console Windows cp1252, lecon #5875).
# ============================================================================
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "${here}/../../.." && pwd)"
guard="${here}/../check-mobile-dependency-pins.sh"
workflow="${root}/.github/workflows/mobile-apps-ci.yml"

fail() {
  echo "[mobile-dependency-pins.test] KO: $*" >&2
  exit 1
}

[[ -f "${guard}" ]] || fail "garde introuvable : ${guard}"

# 1. L'auto-test interne de la garde (arbre sain + 6 mutations, dont l'etat
#    reel de #10118 : bump du pubspec, bump du pin exact, nouvelle app
#    declarante, dependency_overrides, lock desynchronise, ignore retiree).
if ! out="$(bash "${guard}" --self-test 2>&1)"; then
  echo "${out}" >&2
  fail "l'auto-test de la garde echoue."
fi
[[ "${out}" == *"OK: 7 cas (1 vert, 6 rouges)"* ]] || fail "auto-test incomplet : ${out}"

# 2. Vert sur le depot courant (les pins sont ceux documentes).
if ! out="$(bash "${guard}" "${root}" 2>&1)"; then
  echo "${out}" >&2
  fail "le depot courant n'est pas conforme aux pins documentes."
fi
[[ "${out}" == *"OK: pins volontaires respectes"* ]] || fail "sortie inattendue : ${out}"

# 3. La garde est branchee dans le workflow mobile (sinon elle ne tourne jamais).
[[ -f "${workflow}" ]] || fail "workflow introuvable : ${workflow}"
grep -q "check-mobile-dependency-pins.sh" "${workflow}" \
  || fail "garde jamais appelee : ${workflow} ne lance pas check-mobile-dependency-pins.sh."
grep -q "tests/check-mobile-dependency-pins.test.sh" "${workflow}" \
  || fail "le test de la garde n'est pas execute par le workflow mobile."

# 4. Le workflow se redeclenche quand les pins ou les regles Dependabot changent.
grep -q "dev-hub/tools/check-mobile-dependency-pins.sh" "${workflow}" \
  || fail "le workflow mobile ne se declenche pas sur la garde."
grep -q "'.github/dependabot.yml'" "${workflow}" \
  || fail "le workflow mobile ne se declenche pas sur .github/dependabot.yml."

# 5. Dependabot ignore bien les deux dependances dans l'entree pub de core.
dependabot="${root}/.github/dependabot.yml"
[[ -f "${dependabot}" ]] || fail "dependabot introuvable : ${dependabot}"
grep -q 'dependency-name: "mobile_scanner"' "${dependabot}" \
  || fail "Dependabot peut reecrire mobile_scanner : regle ignore absente."
grep -q 'dependency-name: "flutter_blue_plus"' "${dependabot}" \
  || fail "Dependabot peut reecrire flutter_blue_plus : regle ignore absente."

echo "[mobile-dependency-pins.test] OK: garde branchee, 7 cas, pins et ignore verifies."
