#!/usr/bin/env bash
# ============================================================
# check-phpstan-ci-mirror.sh — derive du miroir local du gate (issue #3310)
#
# POURQUOI CETTE GARDE EXISTE
#   Le job `Backend Quality` GENERE sa config dans le heredoc de
#   `.github/workflows/tests.yml` (`cat > phpstan.ci.neon <<EOF`).
#   `api/phpstan.ci.neon` est le MIROIR committe qui permet de reproduire le
#   meme perimetre en local. Rien ne comparait les deux : une option ajoutee
#   d'un seul cote rend la reproduction locale infidele, et le reglage ne se
#   voit plus en CI — silencieusement. C'est exactement la famille #9222 : une
#   garde qui ne peut pas etre rouge ne protege rien.
#
# CE QUI EST VERIFIE
#   Les lignes de PARAMETRES (commentaires et lignes vides exclus) du heredoc
#   et de `api/phpstan.ci.neon` doivent etre IDENTIQUES, indentation relative
#   comprise : les listes NEON sont imbriquees, donc une ligne re-indentee
#   change le sens. Les commentaires, eux, sont libres (prose de chaque
#   fichier, accents compris).
#
# FAIL-CLOSED
#   heredoc introuvable, `EOF` absent, miroir absent, ou un cote vide = exit
#   1 : une garde qui ne peut pas lire ne doit pas passer (lecons #9164,
#   #9222). Aucun `|| true` sur la lecture qui decide du verdict.
#
# Usage:
#   bash dev-hub/tools/check-phpstan-ci-mirror.sh [root_dir]
#   bash dev-hub/tools/check-phpstan-ci-mirror.sh --self-test
# Exit 0 = identiques ; exit 1 = derive (messages ::error::).
# ============================================================
set -uo pipefail

if [[ "${1:-}" == "--self-test" ]]; then
  set -e
  SELF="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/$(basename "${BASH_SOURCE[0]}")"
  TMP="$(mktemp -d)"
  trap 'rm -rf "$TMP"' EXIT
  fails=0

  # case_fixture <nom> <attendu 0|1> <parametres heredoc> <parametres miroir> \
  #              [sans_heredoc 0|1] [sans_miroir 0|1]
  case_fixture() {
    local name="$1" expected="$2" heredoc="$3" mirror="$4"
    local no_heredoc="${5:-0}" no_mirror="${6:-0}"
    local root="$TMP/$name"
    mkdir -p "$root/.github/workflows" "$root/api"
    {
      echo "jobs:"
      echo "  backend-quality:"
      echo "    steps:"
      echo "      - name: Run PHPStan + Larastan"
      echo "        working-directory: ./api"
      echo "        run: |"
      echo "          set -euo pipefail"
      if [[ "$no_heredoc" == "1" ]]; then
        echo "          ./vendor/bin/phpstan analyse -c phpstan.ci.neon"
      else
        echo "          cat > phpstan.ci.neon <<EOF"
        while IFS= read -r line; do
          [[ -z "$line" ]] && continue
          printf '          %s\n' "$line"
        done <<< "$heredoc"
        echo "          EOF"
      fi
    } > "$root/.github/workflows/tests.yml"
    if [[ "$no_mirror" != "1" ]]; then
      {
        echo "# Miroir local de la config generee par le job (commentaire libre)"
        while IFS= read -r line; do
          [[ -z "$line" ]] && continue
          printf '%s\n' "$line"
        done <<< "$mirror"
      } > "$root/api/phpstan.ci.neon"
    fi
    local status=0
    bash "$SELF" "$root" >/dev/null 2>&1 || status=$?
    if [[ "$status" -ne "$expected" ]]; then
      echo "::error::self-test '$name' : exit $status attendu $expected"
      fails=$((fails + 1))
    fi
  }

  # 1. Le cas nominal : parametres identiques.
  case_fixture identical 0 \
    'includes:
    - phpstan.neon
    - phpstan-strict-baseline.neon
parameters:
    level: 8
    reportUnmatchedIgnoredErrors: true' \
    'includes:
    - phpstan.neon
    - phpstan-strict-baseline.neon
parameters:
    level: 8
    reportUnmatchedIgnoredErrors: true'
  # 2. Derive reelle : une option changee d'un seul cote (le cas #3310).
  case_fixture drift 1 \
    'parameters:
    level: 8
    reportUnmatchedIgnoredErrors: true' \
    'parameters:
    level: 9
    reportUnmatchedIgnoredErrors: true'
  # 3. Seuls les commentaires different : la garde reste verte.
  case_fixture comments_only 0 \
    '# commentaire en ASCII sans accents
parameters:
    level: 8
    reportUnmatchedIgnoredErrors: true' \
    '# Miroir local — commentaire en français avec accents
parameters:
    level: 8
    reportUnmatchedIgnoredErrors: true'
  # 4. Heredoc absent : le job ne genere plus sa config -> fail-closed.
  case_fixture no_heredoc 1 \
    'parameters:
    level: 8' \
    'parameters:
    level: 8' 1 0
  # 5. Miroir absent : rien a comparer -> fail-closed.
  case_fixture no_mirror 1 \
    'parameters:
    level: 8' \
    'parameters:
    level: 8' 0 1

  if [[ "$fails" -gt 0 ]]; then
    echo "check-phpstan-ci-mirror : self-test ECHOUE ($fails cas)."
    exit 1
  fi
  echo "check-phpstan-ci-mirror : self-test OK (5 cas — 3 rouges, 2 verts)."
  exit 0
fi

ROOT_DIR="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)}"

PYTHONIOENCODING=utf-8 python3 - "$ROOT_DIR" <<'PYEOF'
import difflib
import os
import re
import sys

root = sys.argv[1]
workflow = os.path.join(root, ".github", "workflows", "tests.yml")
mirror = os.path.join(root, "api", "phpstan.ci.neon")

PREFIX = "check-phpstan-ci-mirror : "


def fail(message):
    print("::error::" + PREFIX + message)
    sys.exit(1)


def parameters(lines):
    """Lignes de parametres : commentaires et vides exclus, indent retenu."""
    kept = []
    for line in lines:
        line = line.rstrip()
        if not line.strip() or line.lstrip().startswith("#"):
            continue
        kept.append(line)
    return kept


try:
    with open(workflow, encoding="utf-8") as handle:
        source = handle.read().splitlines()
except OSError:
    fail(f"workflow illisible ({workflow}) — fail-closed.")

start = None
for index, line in enumerate(source):
    if re.match(r"^\s*cat >\s*phpstan\.ci\.neon\s*<<", line):
        start = index
        break
if start is None:
    fail(
        "heredoc `phpstan.ci.neon` introuvable dans .github/workflows/tests.yml — "
        "le job ne genere plus sa config (ou la generation a change de forme)."
    )

body = []
closed = False
for line in source[start + 1:]:
    if line.strip() == "EOF":
        closed = True
        break
    body.append(line)
if not closed:
    fail("heredoc `phpstan.ci.neon` sans `EOF` — generation illisible (fail-closed).")

if not [line for line in body if line.strip()]:
    fail("heredoc `phpstan.ci.neon` vide — fail-closed.")

indent = min(
    len(line) - len(line.lstrip()) for line in body if line.strip()
)
body = [
    line[indent:] if len(line) >= indent else line.lstrip() for line in body
]

try:
    with open(mirror, encoding="utf-8") as handle:
        mirror_lines = handle.read().splitlines()
except OSError:
    fail(
        "miroir api/phpstan.ci.neon absent — fail-closed : la reproduction "
        "locale du gate n'existe plus."
    )

generated = parameters(body)
local = parameters(mirror_lines)
if not generated or not local:
    fail(
        "parametres vides d'un cote (heredoc ou miroir) — fail-closed, "
        "la comparaison ne prouverait rien."
    )

if generated != local:
    diff = list(
        difflib.unified_diff(
            generated, local, fromfile="heredoc tests.yml", tofile="api/phpstan.ci.neon", lineterm=""
        )
    )
    for line in diff[:40]:
        print("::error::" + PREFIX + line)
    fail(
        "le miroir api/phpstan.ci.neon a derive du heredoc de tests.yml "
        "(hors commentaires) : aligner les parametres des deux cotes — sinon "
        "la reproduction locale mesure un autre perimetre que la CI."
    )

print(
    PREFIX
    + "OK — "
    + str(len(generated))
    + " ligne(s) de parametres identiques dans le heredoc et api/phpstan.ci.neon."
)
PYEOF
