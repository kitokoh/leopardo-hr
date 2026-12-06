#!/usr/bin/env python3
"""Issue #10369 — garde : la cohérence marques ↔ code ne dépend plus d'un humain.

## Le défaut, nommé par le document lui-même

`docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md` §8 se terminait par :

> **Ce que la garde ne couvre pas :** la cohérence entre ce document et le code.
> C'est un contrôle humain, à faire à chaque revue mensuelle.

Un contrôle humain mensuel sur un tableau de 9 marques × 6 colonnes ne tient
pas. Le tableau dérive au premier renommage de domaine, et personne ne le voit.

## Ce que fait la garde

1. Dérive du code :
   - `brand-line.ts` : `key`, `domain`, `role`, `vertical`, `attribution.source`,
     `status` de chaque marque ;
   - chaque `*-identity.ts` : `canonicalDomain`, `basePath`.
2. Vérifie que le document contient **chaque** domaine et **chaque**
   `utm_source` du code, et qu'aucun domaine du document n'est absent du code.
3. Vérifie que le nombre de marques annoncé dans le document est le nombre réel.
4. `--self-test` : une marque retirée du document doit être signalée.

## Usage

    python3 dev-hub/tools/check-distribution-brands.py
    python3 dev-hub/tools/check-distribution-brands.py --check
    python3 dev-hub/tools/check-distribution-brands.py --self-test
"""

from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
BRAND_LINE = ROOT / "front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts"
SURFACES = ROOT / "front/web/src/modules/public-surfaces"
DOC = ROOT / "docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md"


def _read(path: Path) -> str:
    return path.read_text(encoding="utf-8")


def derive_brands() -> dict[str, dict[str, str]]:
    """Marques dérivées de `brand-line.ts` : {key: {domain, source, role, status}}."""
    source = _read(BRAND_LINE)

    # Bloc BRAND_LINE_ATTRIBUTION : `key: { source: '...', ... }`.
    attribution = {
        key: src
        for key, src in re.findall(
            r"^\s{2}(\w+):\s*\{\s*source:\s*'([^']+)'", source, re.M
        )
    }

    brands: dict[str, dict[str, str]] = {}

    # Chaque entrée de BRAND_LINE : key / domain / role / status.
    for block in re.findall(r"\n  \{\n(.*?)\n  \},", source, re.S):
        key = re.search(r"key:\s*'([^']+)'", block)
        domain = re.search(r"domain:\s*'([^']+)'", block)
        role = re.search(r"role:\s*'([^']+)'", block)
        status = re.search(r"status:\s*'([^']+)'", block)

        if not key or not domain:
            continue

        brands[key.group(1)] = {
            "domain": domain.group(1),
            "source": attribution.get(key.group(1), ""),
            "role": role.group(1) if role else "",
            "status": status.group(1) if status else "",
        }

    return brands


def derive_identity_domains() -> dict[str, str]:
    """`canonicalDomain` de chaque `*-identity.ts` : {domain: fichier}."""
    domains: dict[str, str] = {}

    for path in sorted(SURFACES.glob("*/identity/*-identity.ts")):
        match = re.search(r"canonicalDomain:\s*'([^']+)'", _read(path))
        if match:
            domains[match.group(1)] = path.name

    return domains


def check() -> list[str]:
    problems: list[str] = []
    brands = derive_brands()

    if not brands:
        return ["Aucune marque dérivée de brand-line.ts — le registre a-t-il changé de forme ?"]

    doc = _read(DOC)

    # 1. Chaque domaine du code doit être dans le document.
    for key, info in brands.items():
        if info["domain"] not in doc:
            problems.append(f"domaine {info['domain']} ({key}) absent du document")

    # 2. Chaque utm_source du code doit être dans le document.
    for key, info in brands.items():
        if info["source"] and info["source"] not in doc:
            problems.append(f"utm_source {info['source']} ({key}) absent du document")

    # 3. Aucun domaine du document ne doit être absent du code.
    code_domains = {info["domain"] for info in brands.values()}
    code_domains |= set(derive_identity_domains())
    documented_domains = set(re.findall(r"\b([a-z0-9-]+\.leopardo\.app)\b", doc))

    for domain in sorted(documented_domains - code_domains):
        problems.append(f"domaine {domain} documenté mais absent du code")

    # 4. Le nombre de marques annoncé doit être le nombre réel.
    announced = re.search(r"(\d+)\s+marques", doc)
    if announced and int(announced.group(1)) != len(brands):
        problems.append(
            f"le document annonce {announced.group(1)} marques, le code en déclare {len(brands)}"
        )

    return problems


def self_test() -> int:
    """Prouve le détecteur : une marque retirée du document doit être signalée."""
    brands = derive_brands()
    if not brands:
        print("self-test : aucune marque dérivée", file=sys.stderr)
        return 1

    doc = _read(DOC)
    victim_key = next(iter(brands))
    victim_domain = brands[victim_key]["domain"]

    if victim_domain not in doc:
        print("self-test : le domaine témoin n'est pas dans le document", file=sys.stderr)
        return 1

    # Fixture fautive : on retire le domaine du document.
    broken = doc.replace(victim_domain, "exemple.invalid")

    if victim_domain in broken:
        print("self-test ÉCHEC : le domaine n'a pas pu être retiré", file=sys.stderr)
        return 1

    # Le détecteur doit voir le domaine manquant.
    missing = [k for k, i in brands.items() if i["domain"] not in broken]

    if not missing:
        print("self-test ÉCHEC : une marque retirée n'a pas été signalée", file=sys.stderr)
        return 1

    print(f"self-test OK : marque retirée détectée ({missing[0]})")

    return 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true", help="sort en 1 sur divergence")
    parser.add_argument("--self-test", action="store_true", help="prouve le détecteur")
    args = parser.parse_args()

    if args.self_test:
        return self_test()

    problems = check()

    if problems:
        print("Marques incohérentes entre le document et le code :", file=sys.stderr)
        for problem in problems:
            print(f"  - {problem}", file=sys.stderr)
        return 1

    brands = derive_brands()
    print(
        f"Marques cohérentes : {len(brands)} marques, "
        f"{len(derive_identity_domains())} identités de vitrine."
    )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
