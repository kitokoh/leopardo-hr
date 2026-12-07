#!/usr/bin/env python3
"""Issue #10368 — garde : la couverture paie annoncée ne peut plus diverger du code.

## Le défaut

`docs/DISTRIBUTION/INTERNATIONAL.md` §1 annonçait « moteur de paie multi-pays —
21 pays résolus » et marquait `[à vérifier]` la couverture de SN, CI, TR, Golfe
et Afrique anglophone. Mesure dans le code : **26 codes pays**, et
`SenegalPayrollRules::confidenceLevel()` retourne `production`, pas `pilot`.

Le document **sous-estimait ce qui est livré** : un commercial qui le lit vend
moins que ce que le produit sait faire. C'est un bug de distribution.

## Ce que fait la garde

1. Dérive la couverture RÉELLE depuis le code :
   - `CountryRulesResolver::defaultRulesMap()` (classes dédiées + packs EN) ;
   - `CemacPayrollRules::MEMBER_COUNTRY_CODES` et
     `CedeaoPayrollRules::MEMBER_COUNTRY_CODES` (zones éclatées par membre) ;
   - `confidenceLevel()` de chaque classe (`production` / `pilot` / `placeholder`).
2. Lit le bloc machine-lisible `<!-- payroll-coverage:start --> … :end -->` de
   `INTERNATIONAL.md` et le compare **exactement** (codes, classes, confiance).
3. Vérifie que le nombre annoncé en §1 (« N pays résolus ») est le nombre réel.

## Usage

    python3 dev-hub/tools/check-payroll-coverage.py
    python3 dev-hub/tools/check-payroll-coverage.py --check
    python3 dev-hub/tools/check-payroll-coverage.py --self-test
    python3 dev-hub/tools/check-payroll-coverage.py --write   # régénère le bloc

`--check` sort en 1 sur divergence : utilisable en garde CI.
"""

from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
RESOLVER = ROOT / "api/app/Modules/Payroll/Infrastructure/Services/CountryRulesResolver.php"
RULES_DIR = ROOT / "api/app/Modules/Payroll/Infrastructure/Services/CountryRules"
DOC = ROOT / "docs/DISTRIBUTION/INTERNATIONAL.md"

START = "<!-- payroll-coverage:start -->"
END = "<!-- payroll-coverage:end -->"


def _read(path: Path) -> str:
    return path.read_text(encoding="utf-8")


def _confidence(class_name: str) -> str:
    """`confidenceLevel()` d'une classe de règles, ou `placeholder` par défaut."""
    path = RULES_DIR / f"{class_name}.php"
    if not path.is_file():
        return "placeholder"

    source = _read(path)
    match = re.search(
        r"public\s+function\s+confidenceLevel\s*\(\s*\)\s*:\s*string\s*\{(.*?)\n    \}",
        source,
        re.S,
    )
    if not match:
        # Héritée de AbstractCountryRules : `pilot` par défaut (cf. #10296).
        return "pilot"

    found = re.search(r"return\s+'([a-z]+)'", match.group(1))

    return found.group(1) if found else "pilot"


def _members(class_name: str) -> list[str]:
    path = RULES_DIR / f"{class_name}.php"
    if not path.is_file():
        return []

    match = re.search(r"MEMBER_COUNTRY_CODES\s*=\s*\[(.*?)\];", _read(path), re.S)

    return re.findall(r"'([A-Z]{2})'", match.group(1)) if match else []


def derive_coverage() -> dict[str, dict[str, str]]:
    """Couverture réelle : {code: {class, confidence}}."""
    source = _read(RESOLVER)
    coverage: dict[str, dict[str, str]] = {}

    # Classes dédiées + packs EN. Deux formes coexistent dans le résolveur :
    #   - littéral de tableau : `'DZ' => new AlgeriaPayrollRules,`
    #   - affectation         : `$map['CA'] = new CanadaPayrollRules;`
    # Les deux doivent être lues, sinon les 8 packs EN (CA, GB, US, AE, SA,
    # NG, KE, GH) sont silencieusement oubliés et la garde annonce 18 au lieu
    # de 26 — exactement le défaut que #10368 corrige.
    for code, class_name in re.findall(
        r"'([A-Z]{2})'\s*\]?\s*(?:=>|=)\s*new\s+(\w+)", source
    ):
        coverage[code] = {"class": class_name, "confidence": _confidence(class_name)}

    # Zones éclatées par membre.
    for zone in ("CemacPayrollRules", "CedeaoPayrollRules"):
        for code in _members(zone):
            coverage[code] = {"class": zone, "confidence": _confidence(zone)}

    return dict(sorted(coverage.items()))


def render_block(coverage: dict[str, dict[str, str]]) -> str:
    lines = [
        START,
        "| Code | Classe de règles | Confiance |",
        "|---|---|---|",
    ]
    for code, info in coverage.items():
        lines.append(f"| `{code}` | `{info['class']}` | `{info['confidence']}` |")
    lines.append(END)

    return "\n".join(lines)


def doc_block(doc: str) -> str | None:
    start = doc.find(START)
    end = doc.find(END)
    if start == -1 or end == -1 or end < start:
        return None

    return doc[start : end + len(END)]


def parse_block(block: str) -> dict[str, dict[str, str]]:
    parsed: dict[str, dict[str, str]] = {}
    for line in block.splitlines():
        match = re.match(r"\|\s*`([A-Z]{2})`\s*\|\s*`(\w+)`\s*\|\s*`([a-z]+)`\s*\|", line)
        if match:
            parsed[match.group(1)] = {
                "class": match.group(2),
                "confidence": match.group(3),
            }

    return parsed


def announced_count(doc: str) -> int | None:
    match = re.search(r"(\d+)\s+pays\s+r[ée]solus", doc)

    return int(match.group(1)) if match else None


def check() -> list[str]:
    problems: list[str] = []
    coverage = derive_coverage()

    if not coverage:
        return ["Aucune couverture dérivée du code — le résolveur a-t-il changé de forme ?"]

    doc = _read(DOC)
    block = doc_block(doc)

    if block is None:
        return [f"Bloc {START} … {END} absent de {DOC.relative_to(ROOT)}"]

    documented = parse_block(block)

    missing = sorted(set(coverage) - set(documented))
    extra = sorted(set(documented) - set(coverage))

    if missing:
        problems.append("Codes livrés mais absents du document : " + ", ".join(missing))
    if extra:
        problems.append("Codes documentés mais absents du code : " + ", ".join(extra))

    for code in sorted(set(coverage) & set(documented)):
        if coverage[code]["class"] != documented[code]["class"]:
            problems.append(
                f"{code} : classe {documented[code]['class']} documentée, "
                f"{coverage[code]['class']} dans le code"
            )
        if coverage[code]["confidence"] != documented[code]["confidence"]:
            problems.append(
                f"{code} : confiance {documented[code]['confidence']} documentée, "
                f"{coverage[code]['confidence']} dans le code"
            )

    count = announced_count(doc)
    if count is None:
        problems.append("Le nombre de pays résolus n'est pas annoncé en §1")
    elif count != len(coverage):
        problems.append(
            f"§1 annonce {count} pays résolus, le code en livre {len(coverage)}"
        )

    return problems


def write_block() -> None:
    coverage = derive_coverage()
    doc = _read(DOC)
    block = doc_block(doc)
    new_block = render_block(coverage)

    if block is None:
        raise SystemExit(f"Bloc {START} … {END} absent de {DOC}")

    DOC.write_text(doc.replace(block, new_block, 1), encoding="utf-8")
    print(f"Bloc régénéré : {len(coverage)} codes pays.")


def self_test() -> int:
    """Prouve le détecteur : un code retiré du document doit être signalé."""
    coverage = derive_coverage()
    if len(coverage) < 2:
        print("self-test : couverture trop petite pour tester", file=sys.stderr)
        return 1

    doc = _read(DOC)
    block = doc_block(doc)
    if block is None:
        print("self-test : bloc absent", file=sys.stderr)
        return 1

    # Fixture fautive : on retire une ligne du bloc.
    lines = block.splitlines()
    victim = next(
        (i for i, line in enumerate(lines) if re.match(r"\|\s*`[A-Z]{2}`", line)),
        None,
    )
    if victim is None:
        print("self-test : aucune ligne de code dans le bloc", file=sys.stderr)
        return 1

    broken = "\n".join(lines[:victim] + lines[victim + 1 :])
    documented = parse_block(broken)
    missing = sorted(set(coverage) - set(documented))

    if not missing:
        print("self-test ÉCHEC : un code retiré n'a pas été signalé", file=sys.stderr)
        return 1

    print(f"self-test OK : code retiré détecté ({missing[0]})")

    return 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true", help="sort en 1 sur divergence")
    parser.add_argument("--write", action="store_true", help="régénère le bloc du document")
    parser.add_argument("--self-test", action="store_true", help="prouve le détecteur")
    args = parser.parse_args()

    if args.self_test:
        return self_test()

    if args.write:
        write_block()
        return 0

    problems = check()

    if problems:
        print("Couverture paie incohérente :", file=sys.stderr)
        for problem in problems:
            print(f"  - {problem}", file=sys.stderr)
        print(
            "\nRégénérez le bloc : python3 dev-hub/tools/check-payroll-coverage.py --write",
            file=sys.stderr,
        )
        return 1

    coverage = derive_coverage()
    production = sum(1 for i in coverage.values() if i["confidence"] == "production")
    print(
        f"Couverture paie cohérente : {len(coverage)} codes pays "
        f"({production} en production, {len(coverage) - production} en pilot)."
    )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
