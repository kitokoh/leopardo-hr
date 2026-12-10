#!/usr/bin/env python3
"""Genere le tableau « What is actually in the repository » du README.

Meme modele que `generate-architecture-status.py` (#9801) : une zone delimitee
par deux marqueurs, recalculee depuis le disque, verifiee en CI.

## Pourquoi ce script existe

`README.md` porte un tableau de metriques annonce comme « measured on
2026-12-01 (commit `d51e42a0`) ». Il etait redige a la main, et il a derive :

  - 43 modules DDD annonces contre 45 sur le disque ;
  - 51 fichiers de routes contre 55 ;
  - 537 migrations tenant contre 547 ;
  - 148 gardes contre 156 ;
  - 1 293 fichiers de documentation contre 1 307.

Le tableau portait lui-meme la consigne « re-run the commands rather than
trusting the table » : une consigne n'est pas une garde. Ce script rend le
tableau **mesure** — il le recalcule depuis le disque, et `--check` echoue
quand le tableau commite diverge.

C'est le meme modele que `generate-architecture-status.py` (#9801), applique
au README : une zone delimitee par deux marqueurs, regeneree, verifiee en CI.

## Ce qui est mesurable et ce qui ne l'est pas

Une metrique n'entre dans la zone generee que si elle se calcule **sans
demarrer l'application**. La ligne « Registered API routes » a donc ete
retiree du tableau : elle exige `php artisan route:list`, donc une base et un
app bootable. Elle est remplacee par une note hors zone avec la commande.

## Usage

    python3 dev-hub/tools/generate-readme-metrics.py            # ecrit
    python3 dev-hub/tools/generate-readme-metrics.py --check    # n'ecrit pas
    python3 dev-hub/tools/generate-readme-metrics.py --self-test
"""

from __future__ import annotations

import argparse
import sys
import tempfile
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
DEFAULT_DOC = REPO_ROOT / "README.md"

BEGIN = "<!-- BEGIN GENERATED README METRICS -->"
END = "<!-- END GENERATED README METRICS -->"

GENERATOR = "dev-hub/tools/generate-readme-metrics.py"


def count_dirs(path: Path) -> int:
    return sum(1 for d in path.iterdir() if d.is_dir()) if path.is_dir() else 0


def count_files(path: Path, suffix: str) -> int:
    """Compte les fichiers dont le nom se termine par `suffix`, CASSE SENSIBLE.

    `Path.rglob("*Test.php")` est insensible a la casse sous Windows : il compte
    `api/tests/k6/seed-load-test.php` (minuscule) comme un fichier de test, donc
    1590 la ou Linux compte 1589. Le compteur doit donner le meme resultat sur
    les deux, sinon `--check` est vert sur la CI et rouge en local (ou l'inverse).
    """
    if not path.is_dir():
        return 0
    return sum(1 for f in path.rglob("*") if f.is_file() and f.name.endswith(suffix))


def count_top_level(path: Path, pattern: str) -> int:
    return sum(1 for f in path.glob(pattern) if f.is_file()) if path.is_dir() else 0


def count_openapi_paths(spec: Path) -> int:
    """Une operation OpenAPI se declare en colonne 2 : `  /chemin:`."""
    if not spec.is_file():
        return 0
    return sum(1 for line in spec.read_text(encoding="utf-8").splitlines()
               if line.startswith("  /"))


def count_melos_packages(melos: Path) -> int:
    """Compte les entrees de la liste `packages:` de melos.yaml."""
    if not melos.is_file():
        return 0
    total = 0
    inside = False
    for line in melos.read_text(encoding="utf-8").splitlines():
        if line.strip() == "packages:":
            inside = True
            continue
        if inside:
            if line.startswith("  - "):
                total += 1
            elif line.strip() and not line.startswith(" "):
                break
    return total


def measure(root: Path) -> dict:
    api = root / "api"
    return {
        "modules": count_dirs(api / "app" / "Modules"),
        "route_files": count_top_level(api / "routes" / "modules", "*.php"),
        "openapi_paths": count_openapi_paths(api / "openapi.yaml"),
        "tenant_migrations": count_top_level(api / "database" / "migrations" / "tenant", "*.php"),
        "test_files": count_files(api / "tests", "Test.php"),
        "flutter_packages": count_melos_packages(root / "melos.yaml"),
        "workflows": count_top_level(root / ".github" / "workflows", "*.yml"),
        "guards": count_top_level(root / "dev-hub" / "tools", "*.sh"),
        "docs": count_files(root / "docs", ".md"),
    }


def render(data: dict) -> str:
    rows: list[tuple[str, int, str]] = [
        ("Backend DDD modules (`api/app/Modules/*`)", data["modules"],
         "`ls api/app/Modules \\| wc -l`"),
        ("Module route files (`api/routes/modules/*.php`)", data["route_files"],
         "`ls api/routes/modules \\| wc -l`"),
        ("OpenAPI paths", data["openapi_paths"],
         "`grep -c '^  /' api/openapi.yaml`"),
        ("Tenant migrations", data["tenant_migrations"],
         "`ls api/database/migrations/tenant \\| wc -l`"),
        ("Backend test files (`*Test.php`)", data["test_files"],
         "`find api/tests -name '*Test.php' \\| wc -l`"),
        ("Flutter packages (`melos.yaml`)", data["flutter_packages"],
         "`grep -c '^  - front/mobile_apps/' melos.yaml`"),
        ("CI workflows (`.github/workflows/*.yml`)", data["workflows"],
         "`ls .github/workflows/*.yml \\| wc -l`"),
        ("Governance and quality guards (`dev-hub/tools/*.sh`)", data["guards"],
         "`ls dev-hub/tools/*.sh \\| wc -l`"),
        ("Documentation files (`docs/**/*.md`)", data["docs"],
         "`find docs -name '*.md' \\| wc -l`"),
    ]

    out: list[str] = [BEGIN, ""]
    out.append("| Measured item | Count | How to verify |")
    out.append("| :--- | ---: | :--- |")
    for label, value, command in rows:
        out.append(f"| {label} | {value:,} | {command} |")
    out.append("")
    out.append(
        f"> Table **regenerated from disk** by `{GENERATOR}` (same model as "
        "`docs/ARCHITECTURE_STATUS.md`, #9801). "
        "Do not edit it by hand: the CI fails when the committed table diverges from disk."
    )
    out.append(">")
    out.append(
        "> Commands are shown for a manual spot check; the script is the authority. "
        "A metric is only listed here if it needs no running application. "
        "For the registered route count, boot the API: "
        "`php artisan route:list --json | jq length`."
    )
    out.append("")
    out.append(END)
    return "\n".join(out)


def apply_zone(text: str, generated: str) -> str:
    start = text.find(BEGIN)
    stop = text.find(END)
    if start == -1 or stop == -1 or stop < start:
        raise ValueError("Markers BEGIN/END README METRICS missing or out of order")
    stop += len(END)
    return text[:start] + generated + text[stop:]


def self_test() -> int:
    """Proof: the measurement reacts to a file added on disk, and --check sees drift."""
    failures = 0

    with tempfile.TemporaryDirectory() as tmp:
        root = Path(tmp)
        (root / "api" / "app" / "Modules" / "Demo").mkdir(parents=True)
        (root / "api" / "routes" / "modules").mkdir(parents=True)
        (root / "api" / "routes" / "modules" / "demo.php").write_text("<?php\n")
        (root / "api" / "database" / "migrations" / "tenant").mkdir(parents=True)
        (root / "api" / "database" / "migrations" / "tenant" / "0001_x.php").write_text("<?php\n")
        (root / "api" / "tests" / "Feature").mkdir(parents=True)
        (root / "api" / "tests" / "Feature" / "DemoTest.php").write_text("<?php\n")
        (root / "api" / "openapi.yaml").write_text(
            "openapi: 3.0.0\npaths:\n  /a:\n    get: {}\n  /b:\n    get: {}\n  $ref: x\n"
        )
        (root / "melos.yaml").write_text("name: x\npackages:\n  - a\n  - b\n\ncommand:\n  bootstrap:\n")
        (root / ".github" / "workflows").mkdir(parents=True)
        (root / ".github" / "workflows" / "w.yml").write_text("name: w\n")
        (root / "dev-hub" / "tools").mkdir(parents=True)
        (root / "dev-hub" / "tools" / "g.sh").write_text("#!/bin/sh\n")
        (root / "docs").mkdir(parents=True)
        (root / "docs" / "d.md").write_text("# d\n")

        first = measure(root)

        (root / "api" / "app" / "Modules" / "Demo2").mkdir()
        (root / "api" / "tests" / "Feature" / "Demo2Test.php").write_text("<?php\n")
        (root / "docs" / "d2.md").write_text("# d2\n")
        # Un fichier en minuscules n'est PAS un fichier de test (piege Windows).
        (root / "api" / "tests" / "k6").mkdir(parents=True)
        (root / "api" / "tests" / "k6" / "seed-load-test.php").write_text("<?php\n")
        second = measure(root)

        checks = [
            ("module count measured", first["modules"] == 1),
            ("route file count measured", first["route_files"] == 1),
            ("openapi paths ignores $ref lines", first["openapi_paths"] == 2),
            ("tenant migrations measured", first["tenant_migrations"] == 1),
            ("test files measured", first["test_files"] == 1),
            ("melos packages measured (stops at next key)", first["flutter_packages"] == 2),
            ("workflows measured", first["workflows"] == 1),
            ("guards measured", first["guards"] == 1),
            ("docs measured", first["docs"] == 1),
            ("new module changes the count", second["modules"] == 2),
            ("new test changes the count", second["test_files"] == 2),
            ("lowercase `-test.php` is not counted", second["test_files"] == 2),
            ("new doc changes the count", second["docs"] == 2),
        ]

    doc = "AVANT\n" + BEGIN + "\nSTALE TABLE\n" + END + "\nAPRES\n"
    fresh = render(measure(Path("/nonexistent")))
    result = apply_zone(doc, fresh)

    checks += [
        ("text before zone kept", result.startswith("AVANT\n")),
        ("text after zone kept", result.rstrip().endswith("APRES")),
        ("stale table replaced", "STALE TABLE" not in result),
        ("generated zone contains begin marker", BEGIN in result),
        ("same data renders the same text", apply_zone(result, fresh) == result),
    ]

    for name, ok in checks:
        print(f"  [{'OK  ' if ok else 'FAIL'}] {name}")
        if not ok:
            failures += 1

    total = len(checks)
    if failures:
        print(f"\nAUTOTEST ECHEC — {failures} cas sur {total}.", file=sys.stderr)
        return 1
    print(f"\nAUTOTEST OK — {total} cas.")
    return 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true")
    parser.add_argument("--self-test", action="store_true")
    parser.add_argument("--print", action="store_true", dest="print_counts")
    parser.add_argument("--doc", default=str(DEFAULT_DOC))
    parser.add_argument("--root", default=str(REPO_ROOT))
    args = parser.parse_args()

    if args.self_test:
        return self_test()

    root = Path(args.root)
    data = measure(root)

    if args.print_counts:
        for key, value in data.items():
            print(f"{key}: {value}")
        return 0

    doc_path = Path(args.doc)
    if not doc_path.is_file():
        print(f"ERREUR — document introuvable : {doc_path}", file=sys.stderr)
        return 2

    try:
        current = doc_path.read_text(encoding="utf-8")
        updated = apply_zone(current, render(data))
    except (FileNotFoundError, ValueError) as exc:
        print(f"ERREUR — {exc}", file=sys.stderr)
        return 2

    if args.check:
        if current == updated:
            print(f"OK : {doc_path.name} metrics table is up to date.")
            return 0
        print(
            f"ECART : le tableau du {doc_path.name} diverge du disque.\n"
            f"Regenerer : python3 {GENERATOR}",
            file=sys.stderr,
        )
        return 1

    if current != updated:
        doc_path.write_text(updated, encoding="utf-8")
    print(f"OK : {doc_path.name} regenerated.")
    for key, value in data.items():
        print(f"  {key:<18}: {value}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
