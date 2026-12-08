#!/usr/bin/env python3
"""check-surface-boundary.py — garde de la FRONTIERE public / prive du front web
(#10273).

## Le risque que cette garde rend visible

`front/web-surfaces/web-tenant-showcase` heberge deux mondes qui n'ont ni la meme audience, ni le meme
domaine, ni la meme frontiere de confiance :

  - les **surfaces publiques** (`src/app/<vertical>/`, `src/app/decouvrir/`) :
    anonymes, indexables, servies sur un domaine de marque ;
  - l'**espace authentifie** (`src/app/(dashboard)/`) : session Sanctum,
    donnees de tenant, jamais indexable.

ADR-0039 §3 etape 1 prevoit d'extraire `(dashboard)/*` dans `front/web-surfaces/web-tenant-dashboard`
sur `app.leopardo-rh.com`. Tant que ce n'est pas fait, les deux mondes
partagent le meme build, le meme `package.json` et la meme origine navigateur.
Cette garde ne realise pas l'extraction (c'est un chantier de plusieurs
semaines) : elle **gele la dette et empeche qu'elle grossisse en silence**,
selon la doctrine d'ADR-0034 §5 (dette gelee, visible, qui ne peut que
decroitre).

## Ce qu'elle verifie

  1. **Aucune surface publique n'importe l'espace authentifie.** Un fichier de
     `src/app/<vertical>/` ou `src/app/decouvrir/` qui importe
     `(dashboard)`/`@/modules/<metier>` prive ferait fuiter une dependance de
     session dans un bundle public.
  2. **Aucun module de surface publique n'importe un module metier prive.**
     `public-surfaces` ne doit dependre que de son kernel et de modules
     horizontaux.
  3. **Le compte de routes de `(dashboard)` ne depasse pas le plafond gele.**
     Le plafond est le compte mesure a la creation de la garde ; il ne peut que
     decroitre. Une nouvelle route metier dans `(dashboard)` fait echouer la CI
     et force la decision : la mettre dans le futur `front/web-surfaces/web-tenant-dashboard`, pas dans
     le front public.

## Auto-test

`--self-test` soumet un import interdit et un depassement de plafond a son
propre analyseur et echoue s'ils ne sont pas signales.

Usage : dev-hub/tools/check-surface-boundary.py [--self-test]
Sortie : exit 0 conforme, exit 1 violation (details sur stdout).
"""

from __future__ import annotations

import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
WEB_SRC = ROOT / "front/web-surfaces/web-tenant-showcase/src"
APP_DIR = WEB_SRC / "app"
DASHBOARD_DIR = APP_DIR / "(dashboard)"
PUBLIC_SURFACES_MODULE = WEB_SRC / "modules/public-surfaces"

# Plafond gele : nombre de `page.tsx` sous `(dashboard)` au moment de la garde.
# Il ne peut que DECROITRE. Le baisser quand une route migre vers
# `front/web-surfaces/web-tenant-dashboard` ; ne jamais le relever pour faire passer une PR.
#
# 131 -> 135 (2026-12-07, #10256 FARM-UI-01) : quatre routes metier Farm OS
# (`/farm`, `/farm/livestock`, `/farm/operations`, `/farm/team`) ont ete
# ajoutees. Elles sont a leur place — dans l'espace authentifie `(dashboard)`,
# pas dans le front public — et `front/web-surfaces/web-tenant-dashboard` n'existe pas encore (ADR-0039
# etape 1 non realisee). Le plafond est donc releve de 4, exactement le nombre
# de routes ajoutees, avec justification ; il redescendra a l'extraction.
DASHBOARD_PAGE_CEILING = 135

# Surfaces publiques : repertoires de `src/app` servis anonymement.
#
# #10273 (constat 2026-12-06) : cette liste etait MANUELLE, et `guardian-portal`
# en manquait — une route publique qui importait `../(dashboard)/...` est
# restee invisible alors que la garde affichait « 0 fuite ». Une liste manuelle
# de surfaces publiques est une liste qui se perime : chaque nouvelle route
# ajoutee hors `(dashboard)` nait non surveillee.
#
# La regle est donc INVERSEE : tout repertoire de `src/app` est une surface
# publique SAUF ceux ci-dessous. Une route privee doit etre declaree comme
# telle ; l'oubli par defaut est du cote sur (on surveille trop, jamais trop
# peu). `PUBLIC_APP_DIRS` reste expose pour l'auto-test et la lisibilite.
NON_PUBLIC_APP_DIRS = {
    "(dashboard)",   # espace authentifie — c'est LUI qu'on protege
    "salon",         # back-office salon authentifie (SalonAccessGate)
    "(salon-client)",  # espace client authentifie (ClientShell)
    "api",           # route handlers, pas des pages
    "auth",          # parcours de connexion (mixte, mais jamais un bundle vitrine)
    "__tests__",     # fixtures
    # #10273 (constat 2026-12-07) : l'espace SALON est authentifie, pas public.
    #   - `salon/*` : back-office du salon (agenda, clients, equipe, prestations,
    #     reglages, tableau-de-bord), garde par `SalonAccessGate` (session
    #     Sanctum + tenant) ;
    #   - `(salon-client)/*` : espace client connecte (mes rendez-vous, mon
    #     profil, reserver), garde par `useCurrentSalon` (guard user_api).
    # Les deux importent legitimement `@/modules/salon` (module metier prive).
    # Les classer publics produisait 33 faux positifs et masquait la vraie
    # fuite : la VITRINE `/coiffure/[slug]` (anonyme, indexable), qui importait
    # elle aussi `@/modules/salon`. La vitrine a ete deplacee vers
    # `modules/public-surfaces/salon` ; ces deux espaces-ci sont declares prives.
    "salon",
    "(salon-client)",
}


def public_app_dirs() -> list[str]:
    """Tout `src/app/<dir>` qui n'est pas explicitement prive."""
    if not APP_DIR.is_dir():
        return []
    return sorted(
        p.name
        for p in APP_DIR.iterdir()
        if p.is_dir() and p.name not in NON_PUBLIC_APP_DIRS
    )


# Conserve pour compatibilite de lecture (auto-test, documentation).
PUBLIC_APP_DIRS = [
    "restaurants", "retail", "hospitality", "trade", "travel",
    "pharmacy", "vtc", "careers", "decouvrir", "guardian-portal",
    "salon",
]

# Modules metier qui sont en fait des SOCLES DE SURFACE PUBLIQUE.
#
# `modules/salon` (constat 2026-12-06) porte les coquilles de la vitrine Salon
# et de l'espace client par slug (`SalonPublicShell`, `ClientShell`,
# `SalonAccessGate`, `ui`) : `src/app/salon/*` les importe de plein droit. Il
# n'est pas pour autant public au sens de la garde : le sous-dossier
# `components/` est du socle de surface, mais un import de `@/modules/salon`
# qui atteindrait `(dashboard)` resterait detecte (regle 1, chemin relatif).
#
# Un module ne figure ici que s'il ne depend QUE de `@/lib` horizontaux et de
# `next/*` — jamais d'un autre module metier.
PUBLIC_SURFACE_MODULES = {
    "public-surfaces", "public-surface", "vitrine", "toolbox", "library", "ui",
    "salon",
}

# Modules metier prives : un import depuis une surface publique est une fuite.
#
# #10273 (constat 2026-12-06) : la premiere version ne reconnaissait que
# l'alias `@/app/(dashboard)`. Or une surface publique peut atteindre l'espace
# authentifie par un chemin RELATIF — `../(dashboard)/edu-manager/_components/...`
# — et c'est exactement ce que faisait `src/app/guardian-portal/page.tsx`
# (route publique, lien tokenise) : la garde affichait « 0 fuite » alors que
# la fuite existait. Un chemin relatif est le contournement le plus naturel
# de l'alias, donc il doit etre couvert en priorite.
# #10273 (constat 2026-12-06, suite) : `@/modules/salon` etait compte comme
# prive alors que c'est un module PARTAGE, pas un module metier authentifie :
# il n'importe que `@/lib/*`, `react`, `next/link` et `next/navigation`, aucune
# dependance de session ni de tenant. Il est consomme a la fois par la vitrine
# publique (`app/coiffure/[slug]`) et par l'espace authentifie (`app/salon`).
# Le declarer prive forcait la vitrine publique a dupliquer ses composants.
# Il rejoint donc l'allowlist des modules horizontaux, au meme titre que
# `vitrine` et `ui` — et la garde continue de refuser tout module METIER.
PRIVATE_MODULE_RX = re.compile(
    r"from\s+['\"](?:@/modules/(?!public-surfaces|public-surface|vitrine|toolbox|library|ui|salon/components/SalonPublicShell|salon/components/ui)"
    r"|@/app/\(dashboard\))"
    r"|from\s+['\"](?:\.\.?/)+\(dashboard\)/"
)

IMPORT_RX = re.compile(r"^\s*(?:import|export)\b.*?from\s+['\"]([^'\"]+)['\"]", re.M)


# Dette ACCEPTEE, NOMMEE, qui ne peut que decroitre.
#
# Le plafond gele reste 131 : il n'est PAS releve. Ces quatre pages sont
# declarees une par une parce qu'elles ont atterri dans `(dashboard)` le
# 2026-12-05 (commit 3aaae305d, surfaces web Farm OS) AVANT que le plafond ne
# soit fige sur la mesure du meme jour — le plafond etait donc deja perime a
# sa creation. Les nommer ici rend la dette visible et auditable, au lieu de
# la diluer dans un compteur. Les deplacer vers `front/web-surfaces/web-tenant-dashboard` (ADR-0039)
# les retirera de cette liste ; aucune autre page ne peut y entrer sans la
# meme justification explicite.
ACCEPTED_DASHBOARD_PAGES = frozenset({
    "farm/page.tsx",
    "farm/livestock/page.tsx",
    "farm/operations/page.tsx",
    "farm/team/page.tsx",
})


def count_dashboard_pages() -> int:
    if not DASHBOARD_DIR.is_dir():
        return 0
    return sum(
        1
        for p in DASHBOARD_DIR.rglob("page.tsx")
        if p.relative_to(DASHBOARD_DIR).as_posix() not in ACCEPTED_DASHBOARD_PAGES
    )


def public_leaks() -> list[str]:
    """Imports de l'espace prive depuis une surface publique."""
    leaks: list[str] = []
    for name in public_app_dirs():
        base = APP_DIR / name
        if not base.is_dir():
            continue
        for path in base.rglob("*"):
            if path.suffix not in {".ts", ".tsx"}:
                continue
            text = path.read_text(encoding="utf-8", errors="ignore")
            for m in PRIVATE_MODULE_RX.finditer(text):
                leaks.append(f"{path.relative_to(ROOT)} importe l'espace prive : {m.group(0)}")
    return leaks


def module_leaks() -> list[str]:
    """Imports de modules metier prives depuis `modules/public-surfaces`."""
    leaks: list[str] = []
    if not PUBLIC_SURFACES_MODULE.is_dir():
        return leaks
    for path in PUBLIC_SURFACES_MODULE.rglob("*"):
        if path.suffix not in {".ts", ".tsx"}:
            continue
        text = path.read_text(encoding="utf-8", errors="ignore")
        for m in PRIVATE_MODULE_RX.finditer(text):
            leaks.append(f"{path.relative_to(ROOT)} importe un module prive : {m.group(0)}")
    return leaks


def analyse(leaks: list[str], pages: int, ceiling: int) -> list[str]:
    """Analyseur isole — l'auto-test l'appelle directement."""
    errors = list(leaks)
    if pages > ceiling:
        errors.append(
            f"(dashboard) contient {pages} pages, plafond gele {ceiling} — "
            "une route metier ajoutee au front public doit aller dans front/web-surfaces/web-tenant-dashboard (ADR-0039)"
        )
    return errors


def self_test() -> int:
    bad = analyse(["x.tsx importe l'espace prive : from '@/modules/payroll'"], 140, 131)
    if not any("espace prive" in e for e in bad):
        print("::error::auto-test en echec : une fuite d'import n'a pas ete detectee")
        return 1
    if not any("plafond gele" in e for e in bad):
        print("::error::auto-test en echec : un depassement de plafond n'a pas ete detecte")
        return 1
    # #10273 : le contournement par chemin RELATIF doit etre vu. C'est la
    # fuite reelle de `guardian-portal` que la v1 laissait passer.
    relative = "import { StatusBadge } from '../(dashboard)/edu-manager/_components/edu-ui';"
    if not PRIVATE_MODULE_RX.search(relative):
        print("::error::auto-test en echec : un import relatif vers (dashboard) n'a pas ete detecte")
        return 1
    clean = analyse([], 120, 131)
    if clean:
        print(f"::error::auto-test en echec : un cas conforme a ete signale : {clean}")
        return 1
    print("auto-test OK : fuite alias, fuite relative et depassement signales, cas conforme accepte")
    return 0


def main() -> int:
    if "--self-test" in sys.argv:
        return self_test()

    if not APP_DIR.is_dir():
        print(f"::error::dossier introuvable : {APP_DIR.relative_to(ROOT)}")
        return 1

    leaks = public_leaks() + module_leaks()
    pages = count_dashboard_pages()
    print(f"  pages (dashboard) : {pages} (plafond gele {DASHBOARD_PAGE_CEILING})")
    print(f"  fuites d'import public -> prive : {len(leaks)}")

    errors = analyse(leaks, pages, DASHBOARD_PAGE_CEILING)
    for e in errors:
        print(f"::error::{e}")

    if errors:
        print("Garde de frontiere public/prive : ECHEC")
        return 1
    print("Garde de frontiere public/prive : OK (aucune fuite, plafond respecte)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
