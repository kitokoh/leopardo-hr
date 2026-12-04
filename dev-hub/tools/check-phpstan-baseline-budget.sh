#!/usr/bin/env bash
#
# #7961 — Cliquet anti-croissance BRANCHE vs main + budget de réduction des
# baselines PHPStan.
#
# Les gardes existantes sont toutes diff-scopées (base_sha → head_sha d'une
# PR) : #5448 « 0 nouvelle entrée » et cliquet total #7655
# (check-phpstan-baseline-debt.sh guard), PA2-ARCH-005 par module touché
# (check-phpstan-baseline-delta.sh). Cette garde-ci compare l'état COMPLET de
# la branche courante (working tree) au dernier origin/main :
#
#   1. Somme des `count:` de chaque fichier baseline sur la branche courante
#      ET sur origin/main (parsing texte pur — aucun PHP requis).
#   2. ÉCHOUE si le total global croît vs main (ratchet anti-croissance,
#      indépendant de la fenêtre de commits d'une PR — couvre aussi les
#      pushes directs, les merges de branches anciennes, etc.).
#   3. Affiche les totaux, le delta, le top 10 des modules/fichiers les plus
#      chargés (priorisation), et l'état vs le budget de réduction daté
#      (dev-hub/governance/phpstan-baseline-budget.json).
#   4. ÉCHOUE sur toute entrée dont le `path:` n'existe plus dans api_dir.
#      Une entrée qui pointe un fichier supprimé ne masque plus aucune erreur
#      réelle : elle gonfle le total, et la suppression du fichier ne se voit
#      dans AUCUN diff de baseline — seule une mesure complète la révélait
#      (#10161 : 122 entrées / 135 occurrences mortes, invisibles jusque-là).
#      Un `path:` qui désigne un dossier existant n'est pas mort (aucun faux
#      positif) ; le test de cette garde le vérifie.
#
# Usage:
#   dev-hub/tools/check-phpstan-baseline-budget.sh [base_ref] [api_dir]
#     base_ref : défaut origin/main
#     api_dir  : défaut api
#   dev-hub/tools/check-phpstan-baseline-budget.sh --self-test
#
# Codes de sortie : 0 = total stable ou en baisse ET aucune entrée morte ;
# 1 = total en hausse vs base_ref, budget daté dépassé, ou entrée morte ;
# 2 = usage / environnement invalide.

set -euo pipefail

BASE_REF="${1:-origin/main}"
API_DIR="${2:-api}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BUDGET_FILE="$SCRIPT_DIR/../governance/phpstan-baseline-budget.json"

# Même famille de fichiers que #5448 / PA2-ARCH-005.
BASELINE_FILES=(
  "phpstan-strict-baseline.neon"
  "phpstan-baseline.neon"
  "phpstan-modules-baseline.neon"
)

# Tout le calcul en python3 (texte pur) : lit les baselines du working tree
# pour la branche courante, et via `git show` pour la base.
#
# Le code est gardé dans une variable pour que `--self-test` puisse le lancer
# en mode `--dead-path-self-test` : sans git, sans budget, sur des fixtures.
# `PYTHONIOENCODING` est forcé (utf-8) : sous Windows la console cp1252 ne
# peut pas encoder `✅`/`❌` et Python sortait en `UnicodeEncodeError` au lieu
# de rendre un verdict (même remède que check-ci-workflow-budget.py).
PY_CODE="$(cat <<'PYEOF'
import datetime
import json
import os
import re
import subprocess
import sys

argv = sys.argv[1:]

ENTRY_RE = re.compile(r"count:\s*(\d+)\s*\n\s*path:\s*(\S+)")


def parse(content: str):
    """[(count, path)] depuis un fichier baseline neon (texte pur)."""
    return [(int(c), p) for c, p in ENTRY_RE.findall(content or "")]


def module_of(path: str) -> str:
    m = re.match(r"^app/(Core|Modules)/([^/]+)/", path)
    if m:
        return f"app/{m.group(1)}/{m.group(2)}"
    if path.startswith("app/Shared/") or path == "app/Shared":
        return "app/Shared"
    if path.startswith("tests/"):
        parts = path.split("/")
        return f"tests/{parts[1]}" if len(parts) > 1 else "tests"
    if path.startswith("app/"):
        parts = path.split("/")
        return f"app/{parts[1]}" if len(parts) > 1 else "app"
    return path.split("/")[0] if "/" in path else "(hors app)"


def read_head(bf: str) -> str:
    fp = os.path.join(api_dir, bf)
    if not os.path.isfile(fp):
        return ""
    with open(fp, encoding="utf-8") as fh:
        return fh.read()


def read_base(bf: str) -> str:
    r = subprocess.run(
        ["git", "show", f"{base_sha}:{api_dir}/{bf}"],
        capture_output=True, text=True,
    )
    return r.stdout if r.returncode == 0 else ""


def dead_entries():
    """[(baseline, count, path)] dont le `path:` n'existe plus dans api_dir."""
    dead = []
    for bf in baseline_files:
        for c, p in parse(read_head(bf)):
            if not os.path.exists(os.path.join(api_dir, p)):
                dead.append((bf, c, p))
    return dead


# --dead-path-self-test : appelé par `--self-test` de la garde. Lit seulement
# les baselines d'un répertoire (aucun git, aucun réseau) et sort en 1 dès
# qu'une entrée morte est trouvée — c'est le même code que le verdict réel,
# donc le self-test prouve la détection, pas une réimplémentation.
if argv and argv[0] == "--dead-path-self-test":
    api_dir = argv[1]
    baseline_files = argv[2:]
    head_dead = dead_entries()
    if head_dead:
        for bf, c, p in head_dead:
            print(f"DEAD: {bf} {p} ({c} occ)")
        sys.exit(1)
    print("DEAD: aucune")
    sys.exit(0)

api_dir, base_sha, budget_file = argv[0], argv[1], argv[2]
baseline_files = argv[3:]

head_totals, base_totals = {}, {}
head_mod, head_file = {}, {}
rows = []

for bf in baseline_files:
    h_entries = parse(read_head(bf))
    b_entries = parse(read_base(bf))
    h_total = sum(c for c, _ in h_entries)
    b_total = sum(c for c, _ in b_entries)
    head_totals[bf], base_totals[bf] = h_total, b_total
    rows.append((bf, b_total, h_total, h_total - b_total))
    for c, p in h_entries:
        head_mod[module_of(p)] = head_mod.get(module_of(p), 0) + c
        head_file[f"{p} [{bf}]"] = head_file.get(f"{p} [{bf}]", 0) + c

grand_head = sum(head_totals.values())
grand_base = sum(base_totals.values())
delta = grand_head - grand_base

print("== Cliquet baselines PHPStan branche vs main (#7961) ==")
print(f"Base : {base_sha[:12]} (origin/main) — Branche : working tree courant")
print()
print(f"{'Baseline':<36} {'main':>8} {'branche':>8} {'delta':>7}")
for bf, b, h, d in rows:
    print(f"{bf:<36} {b:>8} {h:>8} {d:>+7}")
print(f"{'TOTAL':<36} {grand_base:>8} {grand_head:>8} {delta:>+7}")

print()
# #10161 : une entrée dont le fichier a été supprimé ne masque plus rien,
# elle gonfle le total — et la suppression ne se voit dans aucun diff de
# baseline. La détection est faite sur le working tree, donc sur la branche.
print("-- Entrées dont le path n'existe plus (#9978) --")
dead = dead_entries()
failures = []
if dead:
    for bf, c, p in dead:
        print(f"  ❌ {p} ({c} occ, {bf}) — le fichier n'existe plus")
    failures.append(
        f"{len(dead)} entrée(s) de baseline pointent un path disparu "
        f"({sum(c for _, c, _ in dead)} occ)"
    )
else:
    print("  ✅ aucune entrée morte")

print()
print("-- Top 10 modules les plus chargés (occurrences, branche courante) --")
for mod, occ in sorted(head_mod.items(), key=lambda kv: -kv[1])[:10]:
    print(f"  {mod:<44} {occ:>6} occ")

print()
print("-- Top 10 fichiers les plus chargés (occurrences, branche courante) --")
for f, occ in sorted(head_file.items(), key=lambda kv: -kv[1])[:10]:
    print(f"  {f:<76} {occ:>6} occ")

# --- Budget de réduction (BLOQUANT depuis #9978) --------------------------
# Avant #9978 cette section était purement informative : elle affichait
# « ⚠️ en retard sur le budget » et laissait passer. Une baseline qui ne baisse
# jamais n'est plus une dette temporaire, c'est un plafond de qualité accepté
# sans décision — d'où l'issue #9978.
#
# Le jalon est interpolé linéairement entre les entrées datées de `schedule`.
# Interpolation plutôt que « dernier jalon atteint » : sinon le budget serait
# violé pendant 13 semaines puis rattrapé d'un coup, ce qui ne contraint rien.
budget_failures = []
budget_lines = []
try:
    with open(budget_file, encoding="utf-8") as fh:
        budget = json.load(fh)
except Exception:
    budget = None

if budget:
    snap = budget.get("snapshot", {})
    snap_date = snap.get("date", "?")
    snap_total = snap.get("total_occurrences")
    weekly = budget.get("weekly_reduction_pct", 5)
    print()
    print(f"-- Budget de réduction (#7961 / #9978, snapshot {snap_date}, objectif -{weekly} %/semaine) --")

    if isinstance(snap_total, int):
        # #10042 — la contrainte opposable est le JALON DATÉ, pas une
        # interpolation au jour.
        #
        # Défaut constaté le 2026-11-28 : le snapshot est daté du 2026-11-27
        # avec 2577 occurrences, et la table `schedule` autorise 2577 jusqu'au
        # 2026-12-04 (semaine 0). Mais l'interpolation `(1 - 5%)^(jours/7)`
        # réclamait déjà 2558 le LENDEMAIN du snapshot — soit 19 occurrences de
        # moins en 24 h. Résultat : la garde échouait sur `main` PUR, sans
        # qu'aucune PR n'ait rien ajouté, et le check étant REQUIS, plus aucune
        # PR n'était mergeable. C'est exactement l'incident que #9979 documente
        # (checks requis rouges en permanence ⇒ merge impossible).
        #
        # Les deux mécanismes se contredisaient : `schedule` est la contrainte
        # revue et datée, l'interpolation en était une seconde, plus stricte et
        # invisible. On garde la première — elle est explicite, négociable en
        # revue, et c'est elle que le commentaire de #9978 décrit comme « la
        # contrainte opposable en revue ».
        #
        # L'interpolation reste affichée à titre INDICATIF (rythme théorique),
        # sans faire échouer la garde.
        try:
            weeks = max(0, (datetime.date.today() - datetime.date.fromisoformat(snap_date)).days) / 7.0
        except ValueError:
            weeks = 0.0
        expected = int(round(snap_total * (1 - weekly / 100.0) ** weeks))
        print(
            f"  Rythme théorique : {snap_total} occ \u2192 {expected} occ attendu aujourd'hui "
            f"(-{weekly} %/semaine, indicatif \u2014 la contrainte opposable est le jalon daté)"
        )
        budget_lines.append(
            f"Rythme théorique : snapshot {snap_total} occ ({snap_date}), indicatif \u2264 {expected}, mesur\u00e9 {grand_head}"
        )

    # Jalon daté (#9978) — la contrainte opposable en revue.
    schedule = budget.get("schedule") or {}
    milestones = schedule.get("milestones") or []
    if milestones:
        today = datetime.date.today()
        applicable = None
        for m in milestones:
            try:
                m_date = datetime.date.fromisoformat(m["date"])
            except (KeyError, ValueError):
                continue
            if m_date <= today:
                applicable = m
            else:
                break

        if applicable is not None:
            cap = int(applicable["max_total"])
            status = "✅" if grand_head <= cap else "❌"
            print(f"  Jalon {applicable['date']} (semaine {applicable.get('week', '?')}) : ≤ {cap} occ — mesuré {grand_head} → {status}")
            budget_lines.append(f"Jalon {applicable['date']} : ≤ {cap} occ, mesuré {grand_head} — {status}")
            if grand_head > cap:
                budget_failures.append(
                    f"jalon daté dépassé : mesuré {grand_head} occ > plafond {cap} occ au {applicable['date']} "
                    f"(objectif {schedule.get('objective_text', '-30 %')})"
                )
        else:
            print(f"  Jalon : aucun applicable (premier jalon {milestones[0].get('date')})")

    for mod in budget.get("priority_modules", []):
        name = mod.get("module", "?")
        occ = head_mod.get(name, 0)
        target = mod.get("target", 0)
        flag = "" if occ <= target or target == 0 else " ⚠️"
        print(f"  Priorité strict : {name:<28} {occ:>5} occ (cible {target}){flag}")

# --- Résumé CI ------------------------------------------------------------
summary_path = os.environ.get("GITHUB_STEP_SUMMARY")
if summary_path:
    with open(summary_path, "a", encoding="utf-8") as fh:
        fh.write("## Cliquet baselines PHPStan branche vs main (#7961)\n\n")
        fh.write("| Baseline | main | branche | delta |\n|---|---:|---:|---:|\n")
        for bf, b, h, d in rows:
            fh.write(f"| `{bf}` | {b} | {h} | {d:+d} |\n")
        fh.write(f"| **Total** | **{grand_base}** | **{grand_head}** | **{delta:+d}** |\n\n")
        for bf, c, p in dead:
            fh.write(f"- ❌ `{p}` ({c} occ, `{bf}`) — path disparu\n")
        for line in budget_lines:
            fh.write(line + "\n")
        fh.write("\nBudget : `dev-hub/governance/phpstan-baseline-budget.json` — doc : `docs/qa/BUDGET_PHPSTAN_7961.md`.\n")

print()
if delta > 0:
    print(f"❌ Cliquet #7961 : total occurrences baselines {grand_base} → {grand_head} (+{delta}) vs origin/main — toute CROISSANCE du total est interdite.")
    print("   Corrigez le code au lieu de re-baseliner, ou réduisez ailleurs dans la même PR (le total ne doit pas monter).")
    failures.append(f"croissance du total {grand_base} → {grand_head} (+{delta}) vs origin/main (#7961)")

# #9978 — le budget est désormais BLOQUANT. Avant, cette garde affichait
# « ⚠️ en retard » et sortait 0 : la baseline de 2 577 occurrences pouvait
# rester stable indéfiniment, ce qui en fait un plafond de qualité plutôt
# qu'une dette. Un jalon daté dépassé fait donc échouer la garde.
if budget_failures:
    for f in budget_failures:
        print(f"❌ Budget PHPStan #9978 : {f}")
    print("   Réduire les occurrences (voir priority_modules), ou déplacer le jalon dans une PR qui explique le report.")
    failures.append("budget daté dépassé (#9978)")

if failures:
    sys.exit(1)

print(f"✅ Cliquet #7961 : total occurrences baselines {grand_base} → {grand_head} ({delta:+d}) — stable ou en baisse vs origin/main.")
if budget:
    print("✅ Budget #9978 : dans le jalon daté.")
PYEOF
)"

# --self-test : une garde n'existe que si on l'a vue ROUGE (leçon #9222).
# Les 4 cas tournent sur des fixtures temporaires (aucun réseau, aucun git) :
# une entrée morte dans la baseline, une entrée morte dans la baseline strict,
# une baseline saine, et un `path:` qui désigne un dossier existant (faux
# positif). Aucun accès au dépôt : le cliquet et le budget ne sont pas
# comparés ici, c'est le rôle du test (dev-hub/tools/tests/).
self_test() {
  local tmp out
  tmp="$(mktemp -d)"
  trap 'rm -rf "${tmp}"' EXIT
  mkdir -p "${tmp}/api/app/Kept"
  : > "${tmp}/api/app/Kept/Kept.php"

  dead_check() {
    PYTHONIOENCODING="${PYTHONIOENCODING:-utf-8}" \
      python3 -c "${PY_CODE}" --dead-path-self-test "$1" "${BASELINE_FILES[@]}"
  }

  # Cas 1 — une entrée dont le path n'existe plus : ROUGE, et nommée.
  cat > "${tmp}/api/phpstan-baseline.neon" <<'NEON'
parameters:
  ignoreErrors:
    -
      count: 4
      path: app/Kept/Kept.php
    -
      count: 3
      path: app/Gone/Gone.php
NEON
  if out="$(dead_check "${tmp}/api" 2>&1)"; then
    echo "${out}" >&2
    echo "❌ self-test : une entrée morte n'a pas fait échouer la détection." >&2
    exit 1
  fi
  [[ "${out}" == *"app/Gone/Gone.php"* ]] || {
    echo "${out}" >&2
    echo "❌ self-test : l'entrée morte n'est pas nommée dans la sortie." >&2
    exit 1
  }

  # Cas 2 — toutes les entrées existent : VERT.
  cat > "${tmp}/api/phpstan-baseline.neon" <<'NEON'
parameters:
  ignoreErrors:
    -
      count: 4
      path: app/Kept/Kept.php
NEON
  if ! out="$(dead_check "${tmp}/api" 2>&1)"; then
    echo "${out}" >&2
    echo "❌ self-test : une baseline saine a été refusée." >&2
    exit 1
  fi

  # Cas 3 — un path qui désigne un DOSSIER existant n'est pas mort.
  cat > "${tmp}/api/phpstan-baseline.neon" <<'NEON'
parameters:
  ignoreErrors:
    -
      count: 1
      path: app/Kept
NEON
  if ! out="$(dead_check "${tmp}/api" 2>&1)"; then
    echo "${out}" >&2
    echo "❌ self-test : un dossier existant a été compté comme un path mort." >&2
    exit 1
  fi

  # Cas 4 — le path mort peut vivre dans n'importe laquelle des baselines.
  cat > "${tmp}/api/phpstan-baseline.neon" <<'NEON'
parameters:
  ignoreErrors:
    -
      count: 4
      path: app/Kept/Kept.php
NEON
  cat > "${tmp}/api/phpstan-strict-baseline.neon" <<'NEON'
parameters:
  ignoreErrors:
    -
      count: 2
      path: app/Gone2/Gone2.php
NEON
  if out="$(dead_check "${tmp}/api" 2>&1)"; then
    echo "${out}" >&2
    echo "❌ self-test : une entrée morte de la baseline strict n'a pas échoué." >&2
    exit 1
  fi
  [[ "${out}" == *"phpstan-strict-baseline.neon"*"app/Gone2/Gone2.php"* ]] || {
    echo "${out}" >&2
    echo "❌ self-test : l'entrée morte de la baseline strict n'est pas nommée." >&2
    exit 1
  }

  echo "OK: 4 cas (2 rouges, 2 verts)"
  exit 0
}

if [[ "${1:-}" == "--self-test" ]]; then
  self_test
fi

if ! git rev-parse --verify --quiet "${BASE_REF}^{commit}" >/dev/null; then
  # Checkout CI shallow / branche locale sans main : tenter le fetch.
  git fetch --no-tags origin main 2>/dev/null || true
fi
if ! git rev-parse --verify --quiet "${BASE_REF}^{commit}" >/dev/null; then
  echo "❌ #7961 : ref de base introuvable (${BASE_REF}) — impossible de comparer. Faites 'git fetch origin main'." >&2
  exit 2
fi

BASE_SHA="$(git rev-parse "${BASE_REF}^{commit}")"

PYTHONIOENCODING="${PYTHONIOENCODING:-utf-8}" \
  python3 -c "${PY_CODE}" "$API_DIR" "$BASE_SHA" "$BUDGET_FILE" "${BASELINE_FILES[@]}"
