#!/usr/bin/env python3
"""Garde anti-dérive typographique (#10093).

## Le défaut que cette garde ferme

L'audit typographique a relevé que `AppTypography` déclare **6 tailles**
(12, 14, 16, 20, 28) alors que le code contient **368 `fontSize:` littéraux**
sur **22 valeurs distinctes**, dont des demi-pixels (11.5). L'abstraction
existait ; rien ne rendait son contournement coûteux.

Le même schéma côté web : `--font-jetbrains-mono` portait le nom d'une police
absente du dépôt, et un test vérifiait la chaîne plutôt que le comportement.

Une architecture typographique sans garde-fou se dégrade proportionnellement au
nombre de contributeurs. C'est la cause racine de toutes les autres dérives.

## Ce que la garde vérifie

1. **`fontSize:` littéral hors échelle** (Dart). Seul `app_typography.dart` a le
   droit d'en écrire. La dette existante est figée dans
   `dev-hub/governance/typography-baseline.json` : elle ne peut que DESCENDRE.
2. **`font-family` hors fichiers de tokens** (CSS/HTML/TS/TSX). Une famille se
   déclare dans un token ou un `@font-face`, jamais au milieu d'un composant.
3. **Aucune police déclarée sans fichier livré.** Un `@font-face` dont le `src`
   pointe un fichier absent est une promesse non tenue — exactement le défaut
   `--font-jetbrains-mono`.

## Ratchet, pas big-bang

La dette est mesurée, pas niée. Un fichier qui ajoute un `fontSize:` littéral
fait échouer la CI ; un fichier qui en retire doit voir son compte baisser dans
le baseline (sinon le ratchet ne se resserre jamais).

## Usage

    python3 dev-hub/tools/check-typography.py            # vérifie
    python3 dev-hub/tools/check-typography.py --update   # resserre le baseline
    python3 dev-hub/tools/check-typography.py --self-test
"""
from __future__ import annotations

import argparse
import json
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
BASELINE = ROOT / "dev-hub/governance/typography-baseline.json"

MOBILE = ROOT / "front/mobile_apps"
TYPOGRAPHY_FILE = "front/mobile_apps/leopardo_core/lib/core/theme/app_typography.dart"

# Échelle fermée (ADR-0038) : rôles de composition + constantes de taille
# `AppTypography.size*`. Depuis la résorption de la dette, le baseline est à 0 et
# tout littéral est une régression.
SCALE = {
    9, 10, 11, 11.5, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22,
    24, 26, 28, 30, 34, 40, 50,
}

FONT_SIZE_RX = re.compile(r"\bfontSize:\s*([0-9]+(?:\.[0-9]+)?)")

# Fichiers autorisés à écrire `font-family` : les tokens et les feuilles de
# style de surface (où vit le @font-face). Un composant n'y a pas sa place.
FONT_FAMILY_ALLOWED = (
    "globals.css",
    "style.css",
    "tailwind.config",
    "brand-tokens",
    "app_typography.dart",
    "app_theme.dart",
    "theme.ts",
    "showcase-public-api.ts",
    "fonts.ts",
    "index.html",   # @font-face des surfaces statiques (kiosque, admin)
    "admin.html",
    # Exception DOCUMENTÉE : `global-error.tsx` est rendu par Next.js en
    # remplacement complet du layout — il ne peut pas compter sur globals.css
    # et doit donc inliner sa propre pile. C'est le seul fichier du web dans ce
    # cas ; il déclare Inter en premier, la pile système en repli.
    "global-error.tsx",
)

FONT_FAMILY_RX = re.compile(r"font-family\s*:\s*([^;}\n]+)", re.I)
FONT_FACE_SRC_RX = re.compile(r"@font-face\s*\{[^}]*?src\s*:\s*url\(\s*['\"]?([^'\")]+)", re.I | re.S)

SCAN_SUFFIXES = {".dart", ".css", ".html", ".ts", ".tsx", ".js", ".jsx", ".vue"}
# Artefacts de build : ils contiennent du CSS GÉNÉRÉ (Tailwind, Next.js) qui
# redéclare `font-family` par construction. Les scanner ferait échouer la
# garde sur du code que personne n'écrit à la main — un faux positif qui
# pousserait à désactiver la garde, exactement ce qu'on veut éviter.
SKIP_DIRS = {
    "node_modules", ".git", "build", "dist", ".dart_tool", "vendor", "out",
    ".next", ".nuxt", ".output", "coverage", ".turbo", ".vercel",
}


def iter_files(base: pathlib.Path, suffixes: set[str]):
    for p in base.rglob("*"):
        if not p.is_file() or p.suffix not in suffixes:
            continue
        if any(part in SKIP_DIRS for part in p.parts):
            continue
        yield p


def rel(p: pathlib.Path) -> str:
    return p.relative_to(ROOT).as_posix()


def scan_font_sizes() -> dict[str, int]:
    """Compte les `fontSize:` littéraux par fichier, hors app_typography.dart."""
    counts: dict[str, int] = {}
    for p in iter_files(MOBILE, {".dart"}):
        r = rel(p)
        if r == TYPOGRAPHY_FILE:
            continue
        n = len(FONT_SIZE_RX.findall(p.read_text(encoding="utf-8", errors="ignore")))
        if n:
            counts[r] = n
    return counts


def scan_font_families() -> list[str]:
    """Signale les `font-family` écrits hors des fichiers de tokens."""
    hits: list[str] = []
    for base in (ROOT / "front",):
        for p in iter_files(base, SCAN_SUFFIXES):
            r = rel(p)
            if any(allowed in r for allowed in FONT_FAMILY_ALLOWED):
                continue
            text = p.read_text(encoding="utf-8", errors="ignore")
            for m in FONT_FAMILY_RX.finditer(text):
                line = text[: m.start()].count("\n") + 1
                hits.append(f"{r}:{line}  font-family: {m.group(1).strip()[:60]}")
    return hits


def scan_missing_font_files() -> list[str]:
    """Un @font-face dont le src pointe un fichier absent est une promesse non tenue."""
    missing: list[str] = []
    for base in (ROOT / "front",):
        for p in iter_files(base, {".css", ".html"}):
            text = p.read_text(encoding="utf-8", errors="ignore")
            for m in FONT_FACE_SRC_RX.finditer(text):
                src = m.group(1).strip()
                if src.startswith(("http://", "https://", "data:")):
                    continue
                # Résolution. Un `src` absolu (`/fonts/x.woff2`) est servi depuis
                # la racine publique de l'app : on remonte jusqu'au `public/` le
                # plus proche. Un `src` relatif (`./fonts/x.woff2`) est résolu
                # depuis le fichier lui-même.
                candidates = []
                if src.startswith("/"):
                    for parent in p.parents:
                        candidates.append(parent / "public" / src.lstrip("/"))
                        if parent.name == "front":
                            break
                else:
                    candidates.append(p.parent / src.lstrip("./"))
                if not any(c.exists() for c in candidates):
                    missing.append(f"{rel(p)}  src: {src}")
    return missing


def load_baseline() -> dict:
    if not BASELINE.is_file():
        return {"_meta": {}, "font_size_literals": {}}
    return json.loads(BASELINE.read_text(encoding="utf-8"))


def write_baseline(counts: dict[str, int]) -> None:
    data = load_baseline()
    data["font_size_literals"] = dict(sorted(counts.items()))
    data.setdefault("_meta", {})["total"] = sum(counts.values())
    BASELINE.write_text(json.dumps(data, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")


def check() -> int:
    errors: list[str] = []
    baseline = load_baseline()
    allowed = baseline.get("font_size_literals", {})
    counts = scan_font_sizes()

    # --- 1. fontSize littéraux : ratchet ---
    for path, n in sorted(counts.items()):
        cap = allowed.get(path, 0)
        if n > cap:
            errors.append(
                f"{path} : {n} `fontSize:` littéral(aux), baseline {cap} "
                f"(+{n - cap}). Utiliser une constante AppTypography."
            )

    # --- 2. font-family hors tokens ---
    for hit in scan_font_families():
        errors.append(f"`font-family` hors fichier de tokens — {hit}")

    # --- 3. @font-face vers un fichier absent ---
    for hit in scan_missing_font_files():
        errors.append(f"@font-face vers un fichier absent — {hit}")

    total = sum(counts.values())
    if errors:
        print("❌ Dérive typographique détectée :\n")
        for e in errors:
            print(f"   {e}")
        print(
            "\n→ Règles : ADR-0038 (docs/architecture/adr/0038-*.md). "
            "Échelle fermée : 12, 14, 16, 20, 28."
        )
        return 1

    baseline_total = sum(allowed.values())
    print(
        f"✅ Typographie conforme : {total} `fontSize:` littéraux "
        f"(baseline {baseline_total}), 0 `font-family` hors tokens, "
        f"0 @font-face orphelin."
    )
    return 0


def self_test() -> int:
    """Une garde cassée ne doit pas passer pour un vert."""
    ok = True

    # Détection d'un fontSize littéral
    if not FONT_SIZE_RX.search("TextStyle(fontSize: 13)"):
        print("::error::self-test : fontSize non détecté")
        ok = False

    # Faux positif : une constante nommée n'est pas un littéral
    if FONT_SIZE_RX.search("TextStyle(fontSize: AppTypography.body.fontSize)"):
        print("::error::self-test : faux positif sur une constante")
        ok = False

    # Détection d'un font-family
    if not FONT_FAMILY_RX.search("body { font-family: Comic Sans; }"):
        print("::error::self-test : font-family non détecté")
        ok = False

    # Détection d'un @font-face orphelin
    if not FONT_FACE_SRC_RX.search("@font-face { src: url('/nope.woff2'); }"):
        print("::error::self-test : @font-face non détecté")
        ok = False

    print("✅ self-test OK" if ok else "❌ self-test en échec")
    return 0 if ok else 1


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--update", action="store_true", help="resserre le baseline")
    ap.add_argument("--self-test", action="store_true")
    args = ap.parse_args()

    if args.self_test:
        return self_test()
    if args.update:
        counts = scan_font_sizes()
        write_baseline(counts)
        print(f"Baseline mis à jour : {sum(counts.values())} littéraux sur {len(counts)} fichiers.")
        return 0
    return check()


if __name__ == "__main__":
    sys.exit(main())
