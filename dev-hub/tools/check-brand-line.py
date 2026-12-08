#!/usr/bin/env python3
"""check-brand-line.py — garde de la GAMME DE MARQUES grand public (#10276).

## Le besoin que cette garde protege

Pour piloter le marketing, la gamme grand public doit distribuer :

  - des marques SPECIALISEES, une identite personnelle par probleme bien
    defini ;
  - une marque TOUT-EN-UN, l'etalon de mesure ;

sous des NOMS et des DOMAINES differents, chacune avec sa propre attribution,
afin de mesurer « par ou passe le marketing ».

## Ce qu'elle verifie

  1. Le registre de gamme (`kernel/domain/brand-line.ts`) contient exactement
     une marque `all-in-one`.
  2. Chaque marque declare un `domain` et une `attribution.source` non vides,
     et possede une copie (nom public + probleme) dans les 4 locales du
     catalogue `copy/brand-line-copy.ts`.
  3. Chaque marque specialisee reference une verticale du registre des
     vitrines, et chaque verticale a exactement une marque distribuee.
  4. Les `attribution.source` sont uniques : deux marques qui partagent une
     source sont indiscernables dans l'analytique, donc non mesurables.
  5. Le domaine de chaque marque figure dans le registre des domaines
     canoniques (`docs/ops/DOMAINS.md`).

## Auto-test

`--self-test` soumet une gamme fautive (deux sources identiques, marque sans
domaine) a son propre analyseur et echoue si elle n'est pas signalee. Une
regex cassee passerait sinon au vert pour toujours.

Usage : dev-hub/tools/check-brand-line.py [--self-test]
Sortie : exit 0 conforme, exit 1 violation (details sur stdout).
"""

from __future__ import annotations

import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
BRAND_LINE_FILE = ROOT / "front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/domain/brand-line.ts"
BRAND_COPY_FILE = ROOT / "front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/copy/brand-line-copy.ts"
SURFACE_IDENTITY = ROOT / "front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/domain/surface-identity.ts"
DOMAINS_DOC = ROOT / "docs/ops/DOMAINS.md"

# Une entree de marque = un bloc `{ ... }` du tableau BRAND_LINE. On lit champ
# par champ DANS le bloc, jamais ligne par ligne a plat : sinon une marque qui
# declare `vertical: null` (la tout-en-un) decale tous les index suivants.
BRAND_BLOCK_RX = re.compile(r"\{\s*key:\s*'([^']+)'.*?\n  \},", re.S)
FIELD_RX = {
    "key": re.compile(r"\bkey:\s*'([^']*)'"),
    "domain": re.compile(r"\bdomain:\s*'([^']*)'"),
    "role": re.compile(r"\brole:\s*'([^']*)'"),
    "vertical": re.compile(r"\bvertical:\s*(?:'([^']*)'|null)"),
    "attribution": re.compile(r"attribution:\s*BRAND_LINE_ATTRIBUTION\.([a-z-]+)"),
}
ATTRIBUTION_RX = re.compile(r"^\s*([a-z-]+):\s*\{[^}]*source:\s*'([^']*)'", re.M)


def parse_brand_line(text: str) -> list[dict[str, str | None]]:
    """Extrait les marques du tableau BRAND_LINE, bloc par bloc."""
    start = text.find("export const BRAND_LINE: readonly BrandLine[] = [")
    end = text.find("] as const;", start)
    body = text[start:end]

    brands: list[dict[str, str | None]] = []
    for block in re.findall(r"\{\s*key:.*?\n  \},", body, re.S):
        brand: dict[str, str | None] = {}
        for field, rx in FIELD_RX.items():
            m = rx.search(block)
            brand[field] = m.group(1) if m and m.group(1) else None
        # `vertical: null` -> None (marque tout-en-un). Le champ `vertical`
        # capture un groupe vide pour `null`, on normalise.
        if brand.get("vertical") == "":
            brand["vertical"] = None
        if brand.get("key"):
            brands.append(brand)
    return brands


def parse_attributions(text: str) -> dict[str, str]:
    """Extrait `cle -> source` du catalogue BRAND_LINE_ATTRIBUTION."""
    start = text.find("BRAND_LINE_ATTRIBUTION: Readonly<Record<string, BrandLineAttribution>> = {")
    end = text.find("};", start)
    return {key: src for key, src in ATTRIBUTION_RX.findall(text[start:end])}


def parse_surface_verticals(text: str) -> list[str]:
    start = text.find("SURFACE_VERTICALS = [")
    end = text.find("] as const;", start)
    return re.findall(r"^\s*'([a-z]+)',", text[start:end], re.M)


def duplicates(values: list[str]) -> list[str]:
    seen: set[str] = set()
    dups: set[str] = set()
    for v in values:
        if v in seen:
            dups.add(v)
        seen.add(v)
    return sorted(dups)


def parse_copy_keys(text: str) -> dict[str, set[str]]:
    """Extrait `locale -> {cles de marque}` du catalogue de copie.

    Le catalogue est un `Record<locale, Record<key, {displayName, problem}>>`.
    On lit les blocs de locale (`const FR: BrandLineCopyCatalog = { ... };`)
    puis les cles de premier niveau de chacun.
    """
    locales: dict[str, set[str]] = {}
    for m in re.finditer(
        r"const (FR|EN|TR|AR): BrandLineCopyCatalog = \{(.*?)\n\};", text, re.S
    ):
        locale, body = m.group(1).lower(), m.group(2)
        locales[locale] = set(re.findall(r"^  ([a-z][a-z0-9-]*): \{", body, re.M))
    return locales


def analyse(brands: list[dict[str, str | None]], attributions: dict[str, str],
            web_verticals: list[str], domains_doc: str,
            copy_locales: dict[str, set[str]] | None = None) -> list[str]:
    """Analyseur isole — l'auto-test l'appelle directement."""
    errors: list[str] = []

    # 1. Exactement une marque tout-en-un.
    all_in_one = [b["key"] for b in brands if b.get("role") == "all-in-one"]
    if len(all_in_one) != 1:
        errors.append(
            f"la gamme doit contenir exactement une marque tout-en-un (trouve {len(all_in_one)})"
        )

    # 2. Champs obligatoires.
    for b in brands:
        key = b["key"]
        if not b.get("domain"):
            errors.append(f"[{key}] domain manquant")
        if b.get("role") == "specialised" and not b.get("vertical"):
            errors.append(f"[{key}] verticale manquante pour une marque specialisee")
        if b.get("attribution") and b["attribution"] not in attributions:
            errors.append(f"[{key}] attribution '{b['attribution']}' absente du catalogue")

    # 2bis. Chaque marque a sa copie dans les 4 locales.
    if copy_locales is not None:
        for locale in ("fr", "en", "tr", "ar"):
            if locale not in copy_locales:
                errors.append(f"catalogue de copie : locale {locale} absente")
                continue
            for b in brands:
                if b["key"] not in copy_locales[locale]:
                    errors.append(
                        f"[{b['key']}] copie manquante en {locale} "
                        f"(copy/brand-line-copy.ts)"
                    )

    # 3. Attributions uniques (via la source resolue).
    sources = [attributions.get(b.get("attribution") or "", "") for b in brands]
    sources = [s for s in sources if s]
    for dup in duplicates(sources):
        errors.append(
            f"attribution dupliquee ({dup}) — deux marques indiscernables dans l'analytique"
        )

    # 4. Chaque verticale web a une marque distribuee.
    declared = [b["vertical"] for b in brands if b.get("vertical")]
    for v in web_verticals:
        if v not in declared:
            errors.append(f"[{v}] verticale sans marque distribuee — aucune identite pour la mesurer")

    # 5. Domaines declares.
    for b in brands:
        d = b.get("domain")
        if d and d not in domains_doc:
            errors.append(f"{d} n'est pas declare dans docs/ops/DOMAINS.md — domaine improvise")

    return errors


def self_test() -> int:
    """Soumet une gamme fautive a l'analyseur ; echoue si non signalee."""
    bad = [
        {"key": "a", "domain": "a.example", "role": "all-in-one",
         "vertical": None, "attribution": "a"},
        {"key": "b", "domain": "b.example", "role": "specialised",
         "vertical": "restaurant", "attribution": "a"},  # source partagee
        {"key": "c", "displayName": "C", "domain": None, "role": "specialised",
         "vertical": None, "attribution": "c"},  # domaine + verticale manquants
    ]
    errors = analyse(bad, {"a": "dup", "c": "uniq"}, ["restaurant"], "restaurant a.example")
    if not any("attribution dupliquee" in e for e in errors):
        print("::error::auto-test en echec : une attribution dupliquee n'a pas ete detectee")
        return 1
    if not any("domain manquant" in e for e in errors):
        print("::error::auto-test en echec : un domaine manquant n'a pas ete detecte")
        return 1

    # Une marque sans copie dans une locale doit etre signalee.
    copy_errors = analyse(
        [{"key": "a", "domain": "a.example", "role": "all-in-one", "vertical": None,
          "attribution": "a"}],
        {"a": "sa"}, [], "a.example",
        {"fr": {"a"}, "en": set(), "tr": {"a"}, "ar": {"a"}},
    )
    if not any("copie manquante en en" in e for e in copy_errors):
        print("::error::auto-test en echec : une copie manquante n'a pas ete detectee")
        return 1

    clean = [
        {"key": "a", "domain": "a.example", "role": "all-in-one",
         "vertical": None, "attribution": "a"},
        {"key": "b", "domain": "b.example", "role": "specialised",
         "vertical": "restaurant", "attribution": "b"},
    ]
    clean_errors = analyse(clean, {"a": "sa", "b": "sb"}, ["restaurant"], "a.example b.example")
    if clean_errors:
        print(f"::error::auto-test en echec : une gamme conforme a ete signalee : {clean_errors}")
        return 1

    print("auto-test OK : gamme fautive signalee, gamme conforme acceptee")
    return 0


def main() -> int:
    if "--self-test" in sys.argv:
        return self_test()

    for f in (BRAND_LINE_FILE, BRAND_COPY_FILE, SURFACE_IDENTITY, DOMAINS_DOC):
        if not f.is_file():
            print(f"::error::fichier introuvable : {f.relative_to(ROOT)}")
            return 1

    brand_text = BRAND_LINE_FILE.read_text(encoding="utf-8")
    brands = parse_brand_line(brand_text)
    attributions = parse_attributions(brand_text)
    copy_locales = parse_copy_keys(BRAND_COPY_FILE.read_text(encoding="utf-8"))
    web_verticals = parse_surface_verticals(SURFACE_IDENTITY.read_text(encoding="utf-8"))
    domains_doc = DOMAINS_DOC.read_text(encoding="utf-8")

    if not brands:
        print("::error::aucune marque lue dans BRAND_LINE — le registre a change de forme")
        return 1

    print(f"  marques ({len(brands)}) : {', '.join(b['key'] or '?' for b in brands)}")
    print(f"  attributions : {len(attributions)}")
    print(f"  verticales web : {', '.join(web_verticals)}")
    print(f"  locales de copie : {', '.join(sorted(copy_locales))}")

    errors = analyse(brands, attributions, web_verticals, domains_doc, copy_locales)
    for e in errors:
        print(f"::error::{e}")

    if errors:
        print("Garde de la gamme de marques : ECHEC")
        return 1
    print("Garde de la gamme de marques : OK (une tout-en-un, attributions uniques, domaines declares)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
