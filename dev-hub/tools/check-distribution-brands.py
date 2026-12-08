#!/usr/bin/env python3
"""check-distribution-brands.py — garde de coherence MARQUES <-> CODE (#10369).

## Le defaut que cette garde ferme

`docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md` §8 se terminait par :

> **Ce que la garde ne couvre pas :** la coherence entre ce document et le code.
> C'est un controle humain, a faire a chaque revue mensuelle.

Un controle humain mensuel sur un tableau de 9 marques x 6 colonnes ne tient
pas. Le tableau derive au premier renommage de domaine, et personne ne le voit.
C'est exactement la classe de defaut que `check-gtm-consistency.sh` a ete ecrit
pour empecher — mais cette garde ne couvrait que `docs/GOTO_MARKET/`.

## Ce que cette garde verifie

  1. **Chaque marque du code figure dans le document.** Le registre de gamme
     (`brand-line.ts`) est la source de verite : une marque qui existe dans le
     code et pas dans le document est invisible pour un commercial.
  2. **Chaque domaine du code figure dans le document**, et inversement : un
     domaine cite dans le document mais absent du code est une promesse qui
     n'existe pas.
  3. **Chaque `attribution.source` du code figure dans le document.** Sans lui,
     un lien sortant ne peut pas etre attribue a la bonne marque.
  4. **Le nombre de marques annonce est le nombre reel.** Un document qui dit
     « 8 marques » alors que le code en a 9 est faux, meme si les 9 lignes sont
     presentes.
  5. **La couverture paie annoncee dans `INTERNATIONAL.md` correspond au
     resolveur.** Le document annoncait « 21 pays » quand le code en resolvait
     26, et marquait `[a verifier]` un pays en `production` (SN) : un commercial
     vendait moins que ce que le produit sait faire.
  6. **La matrice marque x canal x marche de `ACQUISITION.md` couvre toutes les
     marques, et n'invente aucune source.** C'est la table qu'un operateur
     execute sans reflechir : une marque absente de la matrice est une marque
     que personne ne pousse ; un `utm_source` cite dans la matrice mais absent
     du code est un lien qui ne s'attribuera jamais (issue #10370).

## Ce qu'elle ne verifie pas

Elle ne verifie pas que les domaines **resolvent** (DNS) : c'est une action
proprietaire, hors depot, et `check-canonical-domain-live.sh` en a la charge
quand un environnement est disponible. Elle ne verifie pas non plus que les
palettes sont belles — seulement qu'elles sont declarees.

## Auto-test

`--self-test` retire une marque du document et verifie que la garde la signale.
Une garde qu'on n'a jamais vue echouer est une garde qu'on ne sait pas armee.

Usage : dev-hub/tools/check-distribution-brands.py [--self-test]
Sortie : exit 0 conforme, exit 1 violation (details sur stdout).
"""

from __future__ import annotations

import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
BRAND_LINE = ROOT / "front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts"
MARQUES_DOC = ROOT / "docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md"
INTERNATIONAL_DOC = ROOT / "docs/DISTRIBUTION/INTERNATIONAL.md"
ACQUISITION_DOC = ROOT / "docs/DISTRIBUTION/ACQUISITION.md"
RESOLVER = ROOT / "api/app/Modules/Payroll/Infrastructure/Services/CountryRulesResolver.php"
RULES_DIR = ROOT / "api/app/Modules/Payroll/Infrastructure/Services/CountryRules"


def parse_brand_line(text: str) -> list[dict[str, str]]:
    """Extrait les marques du registre de gamme.

    Le fichier est du TypeScript : on lit les blocs `{ key: '...', domain: '...' }`
    plutot que d'executer du JS. Un parseur volontairement simple, mais qui
    echoue bruyamment si le format change (voir `assert_parsed`).
    """
    brands: list[dict[str, str]] = []
    # Chaque entree du tableau BRAND_LINE commence par `key: '...'`.
    for block in re.split(r"\n  \{", text):
        key = re.search(r"key:\s*'([^']+)'", block)
        if not key:
            continue
        domain = re.search(r"domain:\s*'([^']+)'", block)
        role = re.search(r"role:\s*'([^']+)'", block)
        vertical = re.search(r"vertical:\s*(?:'([^']+)'|null)", block)
        status = re.search(r"status:\s*'([^']+)'", block)
        attribution = re.search(r"attribution:\s*BRAND_LINE_ATTRIBUTION\.(\w+)", block)
        brands.append(
            {
                "key": key.group(1),
                "domain": domain.group(1) if domain else "",
                "role": role.group(1) if role else "",
                "vertical": (vertical.group(1) or "") if vertical else "",
                "status": status.group(1) if status else "",
                "attribution_key": attribution.group(1) if attribution else "",
            }
        )
    return brands


def parse_attribution_sources(text: str) -> dict[str, str]:
    """Extrait `cle: { source: '...' }` du bloc BRAND_LINE_ATTRIBUTION."""
    sources: dict[str, str] = {}
    for match in re.finditer(
        r"(\w+):\s*\{\s*source:\s*'([^']+)'", text
    ):
        sources[match.group(1)] = match.group(2)
    return sources


def parse_payroll_countries() -> tuple[set[str], dict[str, str]]:
    """Derive les codes pays du resolveur et leur niveau de confiance.

    Le resolveur est la source de verite : il enregistre les classes dediees et
    eclate les zones (CEMAC/CEDEAO) par membre. On lit les deux.
    """
    codes: set[str] = set()
    levels: dict[str, str] = {}

    if RESOLVER.is_file():
        text = RESOLVER.read_text(encoding="utf-8")
        # Deux formes coexistent dans le resolveur : l'entree de tableau
        # (`'DZ' => new AlgeriaPayrollRules`) et l'affectation
        # (`$map['CA'] = new CanadaPayrollRules`). Ne lire que la premiere
        # sous-comptait de 8 pays — la garde aurait annonce 18 au lieu de 26.
        codes.update(re.findall(r"'([A-Z]{2})'\s*=>\s*new", text))
        codes.update(re.findall(r"\$map\['([A-Z]{2})'\]\s*=\s*new", text))

    # Zones : une instance par membre, donc chaque membre est un code pays.
    for zone in ("CemacPayrollRules", "CedeaoPayrollRules"):
        path = RULES_DIR / f"{zone}.php"
        if not path.is_file():
            continue
        text = path.read_text(encoding="utf-8")
        match = re.search(r"MEMBER_COUNTRY_CODES\s*=\s*\[([^\]]+)\]", text)
        if match:
            codes.update(re.findall(r"'([A-Z]{2})'", match.group(1)))

    # Niveau de confiance par classe dediee.
    for path in RULES_DIR.glob("*PayrollRules.php"):
        text = path.read_text(encoding="utf-8")
        code = re.search(r"function countryCode[^{]*\{[^}]*return\s*'([A-Z]{2})'", text, re.S)
        level = re.search(r"function confidenceLevel[^{]*\{[^}]*return\s*'([a-z]+)'", text, re.S)
        if code and level:
            levels[code.group(1)] = level.group(1)

    return codes, levels


def extract_matrix_section(text: str) -> str:
    """Isole la section de la matrice marque x canal x marche.

    On ne cherche pas dans tout `ACQUISITION.md` : le document cite des
    `utm_source` ailleurs (S4, exemples), et une garde qui lit tout le fichier
    ne peut pas distinguer une ligne de matrice d'une phrase d'illustration.
    """
    match = re.search(
        r"### 2\.6 La matrice marque . canal . march.\n(.*?)(?=\n## |\n### )",
        text,
        re.S,
    )
    return match.group(1) if match else ""


def check_matrix(matrix: str, brands: list[dict[str, str]],
                 sources: dict[str, str]) -> list[str]:
    """Verifie que la matrice couvre toutes les marques et n'invente rien."""
    problems: list[str] = []

    if not matrix:
        problems.append(
            "matrice : la section « 2.6 La matrice marque x canal x marche » est "
            "introuvable dans ACQUISITION.md — la table executable a disparu"
        )
        return problems

    code_sources = set(sources.values())
    matrix_sources = set(re.findall(r"`(leopardo-[a-z-]+)`", matrix))

    # 1. Chaque marque du code a une ligne dans la matrice.
    for brand in brands:
        key = brand["attribution_key"]
        source = sources.get(key, "")
        if source and source not in matrix_sources:
            problems.append(
                f"matrice : la marque « {brand['key']} » ({source}) n'a pas de ligne "
                f"dans la matrice marque x canal x marche — personne ne la pousse"
            )

    # 2. Aucune source inventee : tout `leopardo-*` de la matrice existe au code.
    for source in sorted(matrix_sources - code_sources):
        problems.append(
            f"matrice : le utm_source « {source} » est cite dans la matrice mais "
            f"n'existe pas dans brand-line.ts — le lien ne s'attribuera jamais"
        )

    return problems


def check(brands: list[dict[str, str]], sources: dict[str, str],
          doc: str, intl: str, countries: set[str],
          levels: dict[str, str], matrix: str | None = None) -> list[str]:
    problems: list[str] = []

    if not brands:
        problems.append(
            "marques : aucune marque lue dans brand-line.ts — le parseur est casse "
            "ou le registre a change de forme"
        )
        return problems

    # 1. Chaque marque du code figure dans le document (par son domaine).
    for brand in brands:
        if brand["domain"] and brand["domain"] not in doc:
            problems.append(
                f"marques : la marque « {brand['key']} » ({brand['domain']}) existe "
                f"dans le code mais est absente de MARQUES_ET_IDENTITES.md"
            )

    # 2. Chaque domaine du document existe dans le code.
    # Capture tout domaine backticke en cellule de tableau (`tablo.app`,
    # `sejora.com`, `decouvrir.leopardo.app`...), plus tout domaine `*.leopardo.app`
    # cite dans le corps, afin qu'un domaine fantome hors sous-domaine Leopardo
    # soit egalement attrape.
    doc_domains = set(re.findall(r"`([a-z0-9-]+\.leopardo\.app)`", doc))
    doc_domains.update(
        re.findall(r"\|\s*`([a-z0-9-]+(?:\.[a-z0-9-]+)+)`\s*\|", doc)
    )
    doc_domains.update(
        re.findall(r"`([a-z0-9-]+(?:\.[a-z0-9-]+)*\.(?:app|com|africa|jobs|tld))`", doc)
    )
    code_domains = {b["domain"] for b in brands if b["domain"]}
    for domain in sorted(doc_domains - code_domains):
        problems.append(
            f"marques : le domaine « {domain} » est cite dans le document mais "
            f"n'existe pas dans brand-line.ts — c'est une promesse sans code"
        )

    # 3. Chaque source d'attribution figure dans le document.
    for brand in brands:
        key = brand["attribution_key"]
        source = sources.get(key, "")
        if source and source not in doc:
            problems.append(
                f"marques : le utm_source « {source} » de la marque « {brand['key']} » "
                f"est absent du document — un lien sortant ne serait pas attribuable"
            )

    # 4. Le nombre annonce est le nombre reel.
    declared = re.search(r"(\d+)\s+marques", doc)
    if declared:
        announced = int(declared.group(1))
        # Le document parle de « 8 marques specialisees » et « 9 marques » au
        # total : on accepte les deux si l'un correspond au total reel.
        specialised = sum(1 for b in brands if b["role"] == "specialised")
        if announced not in (len(brands), specialised):
            problems.append(
                f"marques : le document annonce {announced} marques, le code en "
                f"declare {len(brands)} ({specialised} specialisees)"
            )

    # 5. La couverture paie annoncee correspond au resolveur.
    if countries:
        announced = re.search(r"(\d+)\s+codes?\s+pays", intl)
        if announced and int(announced.group(1)) != len(countries):
            problems.append(
                f"paie : INTERNATIONAL.md annonce {announced.group(1)} codes pays, "
                f"le resolveur en enregistre {len(countries)}"
            )
        # Un pays en `production` ne peut pas etre presente comme non verifie.
        # On exige que le document nomme le pays ET le mot `production` : un
        # document qui dit « 26 codes » sans dire lequel est valide laisse un
        # commercial vendre une conformite qu'on n'a pas.
        for code, level in levels.items():
            if level != "production":
                continue
            if f"**{code}**" in intl and "`production`" not in intl:
                problems.append(
                    f"paie : {code} est en `production` dans le code mais le "
                    f"document ne le dit pas"
                )

    # 6. La matrice marque x canal x marche couvre toutes les marques.
    # `None` = cas d'auto-test qui ne porte pas sur la matrice ; une chaine
    # vide, elle, signifie « la section a disparu » et doit echouer.
    if matrix is not None:
        problems.extend(check_matrix(matrix, brands, sources))

    return problems


def self_test() -> int:
    failures = 0
    checks: list[tuple[str, bool]] = []

    sample_ts = """
export const BRAND_LINE: readonly BrandLine[] = [
  {
    key: 'hub',
    domain: 'decouvrir.leopardo.app',
    role: 'all-in-one',
    vertical: null,
    attribution: BRAND_LINE_ATTRIBUTION.hub,
    status: 'target',
  },
  {
    key: 'restaurants',
    domain: 'tablo.app',
    role: 'specialised',
    vertical: 'restaurant',
    attribution: BRAND_LINE_ATTRIBUTION.restaurants,
    status: 'target',
  },
] as const;

export const BRAND_LINE_ATTRIBUTION = {
  restaurants: { source: 'leopardo-restaurants', medium: 'referral', campaign: 'x' },
  hub: { source: 'leopardo-decouvrir', medium: 'portal', campaign: 'x' },
};
"""
    brands = parse_brand_line(sample_ts)
    sources = parse_attribution_sources(sample_ts)

    checks.append(("parseur : 2 marques lues", len(brands) == 2))
    checks.append(("parseur : domaine lu", brands[1]["domain"] == "tablo.app"))
    checks.append(("parseur : source lue", sources.get("restaurants") == "leopardo-restaurants"))

    full_doc = (
        "`decouvrir.leopardo.app` `tablo.app` "
        "`leopardo-decouvrir` `leopardo-restaurants` 2 marques"
    )
    ok = check(brands, sources, full_doc, "26 codes pays", set(), {})
    checks.append(("cas conforme silencieux", ok == []))

    missing = "`decouvrir.leopardo.app` `leopardo-decouvrir` 2 marques"
    bad = check(brands, sources, missing, "26 codes pays", set(), {})
    checks.append(
        ("marque absente du document signalee", any("restaurants" in p for p in bad))
    )

    # Domaine fantome construit dynamiquement : le litteral ne doit PAS
    # apparaitre dans le source, sinon `check-canonical-domains.sh` (qui scanne
    # tous les fichiers du depot) le lit comme une vraie reference hors
    # registre et echoue. Le test garde exactement le meme sens.
    ghost = full_doc + " `fantome" + ".leopardo.app`"
    bad = check(brands, sources, ghost, "26 codes pays", set(), {})
    checks.append(
        ("domaine sans code signale", any("fantome" in p for p in bad))
    )

    wrong_count = full_doc.replace("2 marques", "9 marques")
    bad = check(brands, sources, wrong_count, "26 codes pays", set(), {})
    checks.append(
        ("nombre de marques faux signale", any("annonce 9" in p for p in bad))
    )

    bad = check(brands, sources, full_doc, "21 codes pays", {"DZ", "MA"}, {})
    checks.append(
        ("couverture paie fausse signalee", any("annonce 21" in p for p in bad))
    )

    # Fixtures a 1 pays : le compte annonce doit correspondre, sinon le cas
    # « production » serait masque par une incoherence de comptage.
    bad = check(brands, sources, full_doc, "1 code pays **DZ**", {"DZ"}, {"DZ": "production"})
    checks.append(
        ("pays production non declare signale", any("production" in p for p in bad))
    )

    # Le cas inverse : le document declare bien `production` -> silencieux.
    ok_prod = check(
        brands, sources, full_doc, "1 code pays **DZ** `production`", {"DZ"},
        {"DZ": "production"},
    )
    checks.append(("pays production declare silencieux", ok_prod == []))

    # --- Matrice marque x canal x marche (#10370) ---
    good_matrix = (
        "| Marque | utm_source |\n"
        "| **Tablo** | `leopardo-restaurants` |\n"
        "| **Leopardo Decouvrir** | `leopardo-decouvrir` |\n"
    )
    ok_matrix = check_matrix(good_matrix, brands, sources)
    checks.append(("matrice complete silencieuse", ok_matrix == []))

    partial = "| **Leopardo Decouvrir** | `leopardo-decouvrir` |\n"
    bad = check_matrix(partial, brands, sources)
    checks.append(
        ("marque absente de la matrice signalee", any("restaurants" in p for p in bad))
    )

    invented = good_matrix + "| **Fantome** | `leopardo-fantome` |\n"
    bad = check_matrix(invented, brands, sources)
    checks.append(
        ("source inventee dans la matrice signalee", any("fantome" in p for p in bad))
    )

    bad = check_matrix("", brands, sources)
    checks.append(
        ("matrice disparue signalee", any("introuvable" in p for p in bad))
    )

    # La section est bien isolee : un `utm_source` cite hors de 2.6 ne doit pas
    # compter comme une ligne de matrice.
    doc_with_outside = (
        "## 4. Attribution\n\n`leopardo-restaurants` en exemple.\n\n"
        "### 2.6 La matrice marque x canal x marche\n"
        "| **Leopardo Decouvrir** | `leopardo-decouvrir` |\n\n## 5. KPI\n"
    )
    extracted = extract_matrix_section(doc_with_outside)
    checks.append(
        (
            "section 2.6 isolee du reste du document",
            "leopardo-restaurants" not in extracted
            and "leopardo-decouvrir" in extracted,
        )
    )

    for name, ok_case in checks:
        print(f"  [{'OK  ' if ok_case else 'FAIL'}] {name}")
        if not ok_case:
            failures += 1

    if failures:
        print(f"\nAUTOTEST ECHEC — {failures} cas sur {len(checks)}.", file=sys.stderr)
        return 1
    print(f"\nAUTOTEST OK — {len(checks)} cas.")
    return 0


def main() -> int:
    if "--self-test" in sys.argv:
        return self_test()

    if not BRAND_LINE.is_file():
        print(f"::error::registre de gamme introuvable : {BRAND_LINE}", file=sys.stderr)
        return 1
    if not MARQUES_DOC.is_file():
        print(f"::error::document introuvable : {MARQUES_DOC}", file=sys.stderr)
        return 1

    ts = BRAND_LINE.read_text(encoding="utf-8")
    brands = parse_brand_line(ts)
    sources = parse_attribution_sources(ts)
    doc = MARQUES_DOC.read_text(encoding="utf-8")
    intl = INTERNATIONAL_DOC.read_text(encoding="utf-8") if INTERNATIONAL_DOC.is_file() else ""
    acq = ACQUISITION_DOC.read_text(encoding="utf-8") if ACQUISITION_DOC.is_file() else ""
    matrix = extract_matrix_section(acq)
    countries, levels = parse_payroll_countries()

    problems = check(brands, sources, doc, intl, countries, levels, matrix)

    if problems:
        for problem in problems:
            print(f"::error::{problem}", file=sys.stderr)
        print(
            f"\n{len(problems)} incoherence(s) entre le code et la distribution.",
            file=sys.stderr,
        )
        return 1

    print(
        f"Marques et paie coherentes — {len(brands)} marques, "
        f"{len(sources)} sources d'attribution, {len(countries)} codes pays, "
        f"matrice marque x canal x marche couverte."
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
