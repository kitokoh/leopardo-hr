#!/usr/bin/env bash
#
# check-performance-budgets.sh — budgets de performance et guards N+1 (MAT-014, issue #5872).
#
# 1. Cohérence du registre `performance-budgets.json` (structure, budgets, index) ;
# 2. SIGNALEMENT (warning, non bloquant) :
#    - `->get()` / `::all()` non paginé dans les contrôleurs API (scans lents) ;
#    - requêtes Eloquent dans des boucles (pattern N+1) ;
#    - index obligatoires du registre absents des migrations (création à prévoir).
#
# Un registre cassé fait échouer la CI ; les scans lents sont signalés pour
# triage (acceptance MAT-014 : « les scans lents sont signalés »).
#
# Usage : bash dev-hub/tools/check-performance-budgets.sh [api_dir] [registry]
# Tests : bash dev-hub/tools/tests/check-performance-budgets.test.sh
#
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REGISTRY="${2:-${SCRIPT_DIR}/performance-budgets.json}"
API_DIR="${1:-api}"
ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
cd "${ROOT}"

if [[ ! -f "${REGISTRY}" ]]; then
  echo "::error::Registre budgets introuvable : ${REGISTRY} (issue #5872)." >&2
  exit 1
fi

python3 - "${REGISTRY}" "${API_DIR}" << 'PYEOF'
import json, re, sys
from pathlib import Path

registry = json.loads(Path(sys.argv[1]).read_text(encoding="utf-8"))
api_dir = Path(sys.argv[2])

errors = []
warnings = []

def php_code_only(source):
    """Blank comments and string literals while preserving source line numbers."""
    chars = list(source)
    i = 0
    while i < len(source):
        if source.startswith("//", i) or (source[i] == "#" and not source.startswith("#[", i)):
            end = source.find("\n", i)
            end = len(source) if end == -1 else end
            for pos in range(i, end):
                chars[pos] = " "
            i = end
            continue
        if source.startswith("/*", i):
            end = source.find("*/", i + 2)
            end = len(source) if end == -1 else end + 2
            for pos in range(i, end):
                if chars[pos] != "\n":
                    chars[pos] = " "
            i = end
            continue
        if source[i] in ("'", '"', "`"):
            quote = source[i]
            chars[i] = " "
            i += 1
            while i < len(source):
                if source[i] == "\\":
                    chars[i] = " "
                    if i + 1 < len(source):
                        if chars[i + 1] != "\n":
                            chars[i + 1] = " "
                        i += 2
                    else:
                        i += 1
                    continue
                if source[i] == quote:
                    chars[i] = " "
                    i += 1
                    break
                if chars[i] != "\n":
                    chars[i] = " "
                i += 1
            continue
        i += 1
    return "".join(chars)

def php_methods(code):
    """Yield named method bodies using brace balancing over comment-free PHP."""
    declaration = re.compile(r"\bfunction\s*&?\s*([A-Za-z_]\w*)\s*\(")
    for match in declaration.finditer(code):
        paren_start = code.find("(", match.start())
        depth = 1
        cursor = paren_start + 1
        while cursor < len(code) and depth:
            if code[cursor] == "(":
                depth += 1
            elif code[cursor] == ")":
                depth -= 1
            cursor += 1
        if depth:
            continue

        body_start = code.find("{", cursor)
        semicolon = code.find(";", cursor)
        if body_start == -1 or (semicolon != -1 and semicolon < body_start):
            continue

        brace_depth = 1
        body_end = body_start + 1
        while body_end < len(code) and brace_depth:
            if code[body_end] == "{":
                brace_depth += 1
            elif code[body_end] == "}":
                brace_depth -= 1
            body_end += 1
        if brace_depth == 0:
            yield match.group(1), body_start + 1, body_end - 1

# ── 1. Structure du registre ─────────────────────────────────────────────────
for key in ("rules", "critical_endpoints", "required_indexes"):
    if key not in registry:
        errors.append(f"clé obligatoire '{key}' absente du registre")

rules = registry.get("rules") or {}
for key in ("pagination", "n_plus_one", "p95_target_ms", "p99_target_ms"):
    if key not in rules:
        errors.append(f"règle '{key}' absente de rules")

seen = set()
for ep in registry.get("critical_endpoints") or []:
    key = f"{ep.get('method')} {ep.get('route')}"
    if key in seen:
        errors.append(f"endpoint dupliqué : {key}")
    seen.add(key)
    for k in ("method", "route", "max_queries", "p95_ms", "pagination"):
        if k not in ep:
            errors.append(f"endpoint {key} : clé '{k}' manquante")
    if not ep.get("route", "").startswith("/api/"):
        errors.append(f"endpoint {key} : route invalide")

for idx in registry.get("required_indexes") or []:
    for k in ("table", "index"):
        if k not in idx:
            errors.append(f"index requis : clé '{k}' manquante")

# ── 2. Signalements (warnings) ───────────────────────────────────────────────
if api_dir.exists():
    # a) requêtes non paginées dans les contrôleurs API
    controllers = sorted(api_dir.joinpath("app").rglob("*Controller.php"))
    query_re = re.compile(r"->get\s*\(|::all\s*\(")
    paginate_re = re.compile(r"->paginate\s*\(|->simplePaginate\s*\(|->cursorPaginate\s*\(|->limit\s*\(|->take\s*\(")
    n1_re = re.compile(r"(foreach|while)\s*\([^)]*\)\s*\{[^}]{0,600}?(?:->|::)(get\(\)|first\(|find\()")
    for ctrl in controllers:
        text = ctrl.read_text(encoding="utf-8", errors="replace")
        text_clean = php_code_only(text)
        methods = list(php_methods(text_clean))
        for query in query_re.finditer(text_clean):
            candidates = [method for method in methods if method[1] <= query.start() < method[2]]
            if not candidates:
                continue
            method_name, body_start, body_end = min(candidates, key=lambda method: method[2] - method[1])
            body = text_clean[body_start:body_end]
            query_pos = query.start() - body_start
            statement_start = max(body.rfind(";", 0, query_pos), body.rfind("{", 0, query_pos), body.rfind("}", 0, query_pos)) + 1
            statement_end = body.find(";", query_pos + len(query.group(0)))
            statement_end = len(body) if statement_end == -1 else statement_end
            statement = body[statement_start:statement_end]
            if not paginate_re.search(statement):
                line_no = text_clean[: query.start()].count("\n") + 1
                operation = "::all()" if "::all" in query.group(0) else "->get()"
                warnings.append(
                    f"{ctrl.relative_to(api_dir)}:{line_no} {method_name} : {operation} sans paginate/limit visible — scan lent potentiel"
                )

        for m in n1_re.finditer(text_clean):
            line_no = text_clean[: m.start()].count("\n") + 1
            warnings.append(f"{ctrl.relative_to(api_dir)}:{line_no} : requête Eloquent dans une boucle — pattern N+1 potentiel")

    # c) index obligatoires absents des migrations
    migration_text = ""
    for mf in sorted(api_dir.joinpath("database/migrations").rglob("*.php")):
        migration_text += mf.read_text(encoding="utf-8", errors="replace") + "\n"
    for idx in registry.get("required_indexes") or []:
        name = idx.get("index", "")
        # Laravel names inline indexes and composite unique keys automatically.
        table = re.escape(idx["table"])
        inferred = set()
        for block in re.findall(r"Schema::create\(['\"]" + table + r"['\"],(.*?)\n\s*}\);", migration_text, re.S):
            for col in re.findall(r"\$table->\w+\('(\w+)'\)[^;]*?->index\(\)", block):
                inferred.add(f"{idx['table']}_{col}_index")
            for cols in re.findall(r"\$table->unique\(\[([^]]+)\]\)", block):
                names = re.findall(r"'(\w+)'", cols)
                inferred.add("_".join([idx["table"], *names, "unique"]))
        if name and name not in migration_text and name not in inferred:
            warnings.append(f"index requis '{name}' ({idx.get('table')}) absent des migrations — création à prévoir")

if errors:
    print("::error::Registre budgets de performance incohérent (issue #5872, MAT-014) :", file=sys.stderr)
    for e in errors:
        print(f"  - {e}", file=sys.stderr)
    sys.exit(1)

print(f"✅ Registre budgets cohérent — {len(seen)} endpoints critiques, {len(registry.get('required_indexes') or [])} index requis.")
for w in warnings:
    print(f"  ⚠️  {w}")
if warnings:
    print(f"({len(warnings)} signalement(s) à trier — non bloquant, acceptance MAT-014 « scans lents signalés »)")
PYEOF
