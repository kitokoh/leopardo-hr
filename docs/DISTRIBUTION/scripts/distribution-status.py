#!/usr/bin/env python3
"""Issue #9804 — mesure l'etat de la distribution depuis `SUIVI.md`.

## Pourquoi mesurer au lieu de saisir

Un tableau de bord saisi a la main est faux des le lendemain, et il ne dit jamais
ce qu'il ne sait pas. Ce script lit `SUIVI.md` et **derive** les compteurs, puis
signale les incoherences :

  - une action `publie` sans URL (la regle de verite de l'espace) ;
  - une action `publie` sans date ;
  - une URL `publie` qui n'est pas http(s) ;
  - une action `bloque` sans preuve (un blocage sans motif est une excuse) ;
  - un statut hors vocabulaire ;
  - un brief video reference dans `SUIVI.md` mais absent de `VIDEOS/briefs/` ;
  - une plateforme presente dans `PLATEFORMES.md` mais sans ligne self-serve
    dans `SUIVI.md` §2, ou l'inverse (#10158).

## Ce que le script mesure en plus depuis le 2026-12-02

Le registre porte **deux volets** (entreprise / self-serve) depuis l'ADR-GTM-001.
Le script les compte separement : un total unique de 30 actions « a faire »
melangeait la strategie principale et son canal secondaire, et laissait croire
que 30 fiches d'annuaire valaient un plan de vente.

Il lit aussi la section « Resultats » et rapporte l'avancement des prerequis
bloquants (P0) : c'est la seule metrique qui decide si la prospection peut
demarrer.

## Usage

    python3 docs/DISTRIBUTION/scripts/distribution-status.py
    python3 docs/DISTRIBUTION/scripts/distribution-status.py --check
    python3 docs/DISTRIBUTION/scripts/distribution-status.py --self-test

`--check` sort en 1 s'il existe au moins une incoherence : utilisable en garde CI.
"""

from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path

DISTRIBUTION = Path(__file__).resolve().parents[1]
SUIVI = DISTRIBUTION / "SUIVI.md"
BRIEFS = DISTRIBUTION / "VIDEOS" / "briefs"
PLATEFORMES = DISTRIBUTION / "REFERENCEMENT" / "PLATEFORMES.md"

# Issue #10158 — `PLATEFORMES.md` et `SUIVI.md` §2 decrivent les memes canaux.
# La regle est ecrite dans PLATEFORMES.md (« toute plateforme listee ici a une
# ligne dans SUIVI.md §2, et inversement ») mais n'etait verifiee par rien :
# une mention « Verifie le 2026-12-03 » est une verification humaine, fausse
# des le prochain ajout. Ces deux tables rendent la regle executable.
#
# Les libelles different legitimement entre les deux registres : PLATEFORMES
# porte le TYPE de plateforme (« GitHub (topics, social preview) »), SUIVI
# porte la CIBLE d'une action (« GitHub »). On normalise, on n'exige pas
# l'identite textuelle.
SUIVI_ALIASES = {
    # SUIVI cible -> cle PLATEFORMES normalisee
    "GitHub awesome-selfhosted": "awesome-selfhosted",
    "TikTok/Reels": "TikTok/Reels/Shorts",
}


def platform_key(label: str) -> str:
    """Cle de comparaison d'un libelle de plateforme.

    - retire le suffixe entre parentheses (« GitHub (topics, ...) » -> « GitHub ») ;
    - ramene les trois pages de vitrine a une seule cle (« Vitrine ») : ce sont
      trois actions distinctes sur la meme surface, et PLATEFORMES les liste
      separement alors que SUIVI les nomme par leur contenu ;
    - normalise les espaces autour de « / » (« TikTok / Reels » -> « TikTok/Reels »).
    """
    key = re.sub(r"\s*\([^)]*\)\s*$", "", label).strip()
    if "vitrine" in key.lower():
        return "Vitrine"
    key = re.sub(r"\s*/\s*", "/", key)
    return key.strip()


def parse_platforms(text: str) -> list[str]:
    """Extrait la premiere colonne des tableaux de PLATEFORMES.md."""
    platforms: list[str] = []
    for line in text.splitlines():
        stripped = line.strip()
        if not stripped.startswith("|"):
            continue
        cells = [c.strip() for c in stripped.strip("|").split("|")]
        if not cells or not cells[0]:
            continue
        if cells[0] in ("Plateforme", "---"):
            continue
        if all(set(c) <= set("-: ") for c in cells):
            continue
        platforms.append(cells[0])
    return platforms


def check_platform_parity(
    rows: list[dict[str, str]], platforms_text: str
) -> list[str]:
    """Verifie que les deux registres couvrent les memes plateformes.

    Retourne la liste des ecarts. Un ecart est un defaut, pas un oubli mineur :
    une plateforme presente dans un seul registre sort du suivi sans que
    personne ne le voie.
    """
    problems: list[str] = []

    declared = {platform_key(p) for p in parse_platforms(platforms_text)}
    if not declared:
        return problems  # Fichier absent ou vide : rien a comparer.

    tracked: set[str] = set()
    for row in rows:
        if row["Volet"] != "self-serve":
            continue
        cible = row["Cible"].strip()
        if cible in EMPTY:
            continue
        tracked.add(SUIVI_ALIASES.get(cible, platform_key(cible)))

    for missing in sorted(declared - tracked):
        problems.append(
            f"plateforme « {missing} » listee dans PLATEFORMES.md mais sans ligne "
            f"self-serve dans SUIVI.md §2 (fiche sans action)"
        )

    for orphan in sorted(tracked - declared):
        problems.append(
            f"cible « {orphan} » suivie dans SUIVI.md §2 mais absente de "
            f"PLATEFORMES.md (action sans fiche)"
        )

    return problems


STATUSES = ("à faire", "fait", "publié", "bloqué", "abandonné")
COLUMNS = (
    "Action",
    "Volet",
    "Catégorie",
    "Objet",
    "Cible",
    "Statut",
    "URL",
    "Date",
    "Owner",
    "Preuve",
)
VOLETS = ("entreprise", "self-serve")
EMPTY = ("", "—", "-")


def parse_rows(text: str) -> list[dict[str, str]]:
    """Extrait les lignes de tous les tableaux d'actions (ignore en-tete et separateur).

    Le registre contient plusieurs tableaux (un par phase, plus le volet
    self-serve). On ne retient que ceux dont l'en-tete commence par `Action` :
    la section « Resultats » a un autre en-tete et ne doit pas etre comptee
    comme une action de distribution.
    """
    rows: list[dict[str, str]] = []
    in_action_table = False

    for line in text.splitlines():
        stripped = line.strip()
        if not stripped.startswith("|"):
            in_action_table = False
            continue

        cells = [c.strip() for c in stripped.strip("|").split("|")]

        if cells and cells[0] == "Action":
            in_action_table = True
            continue

        if not in_action_table:
            continue

        # Ligne de separation |---|---|...
        if all(set(c) <= set("-: ") for c in cells):
            continue

        if len(cells) < len(COLUMNS):
            cells += [""] * (len(COLUMNS) - len(cells))

        rows.append(dict(zip(COLUMNS, cells)))

    return rows


def parse_results(text: str) -> list[dict[str, str]]:
    """Extrait la section « Resultats » (metrique, cible, valeur, source, date)."""
    rows: list[dict[str, str]] = []
    in_results = False

    for line in text.splitlines():
        stripped = line.strip()
        if not stripped.startswith("|"):
            in_results = False
            continue

        cells = [c.strip() for c in stripped.strip("|").split("|")]

        if cells and cells[0] == "Métrique":
            in_results = True
            continue

        if not in_results:
            continue

        if all(set(c) <= set("-: ") for c in cells):
            continue

        if len(cells) < 5:
            cells += [""] * (5 - len(cells))

        rows.append(
            {
                "metrique": cells[0],
                "cible": cells[1],
                "valeur": cells[2],
                "source": cells[3],
                "date": cells[4],
            }
        )

    return rows


def analyse(rows: list[dict[str, str]], briefs_dir: Path) -> tuple[dict, list[str]]:
    by_status: dict[str, int] = {s: 0 for s in STATUSES}
    by_category: dict[str, dict[str, int]] = {}
    by_volet: dict[str, dict[str, int]] = {v: {s: 0 for s in STATUSES} for v in VOLETS}
    problems: list[str] = []

    for row in rows:
        status = row["Statut"]
        category = row["Catégorie"] or "(sans categorie)"
        volet = row["Volet"] or "(sans volet)"

        if status not in STATUSES:
            problems.append(
                f"statut inconnu « {status} » pour « {row['Action']} » "
                f"(attendu : {', '.join(STATUSES)})"
            )
            continue

        if volet not in VOLETS:
            problems.append(
                f"volet inconnu « {volet} » pour « {row['Action']} » "
                f"(attendu : {', '.join(VOLETS)})"
            )

        by_status[status] += 1
        by_category.setdefault(category, {s: 0 for s in STATUSES})[status] += 1
        if volet in by_volet:
            by_volet[volet][status] += 1

        url = row["URL"].strip()
        has_url = url not in EMPTY

        if status == "publié" and not has_url:
            problems.append(f"« {row['Action']} » est publié sans URL — la règle de vérité l'interdit")

        if status == "publié" and has_url and not url.startswith(("http://", "https://")):
            problems.append(f"« {row['Action']} » est publié avec une URL qui n'est pas http(s) : {url}")

        if status == "publié" and row["Date"].strip() in EMPTY:
            problems.append(f"« {row['Action']} » est publié sans date")

        # Un blocage sans motif est une excuse, pas une information.
        if status == "bloqué" and row["Preuve"].strip() in EMPTY:
            problems.append(f"« {row['Action']} » est bloqué sans preuve — indiquer ce qui manque")

        # Un brief video doit exister sur disque si l'action en produit un.
        # On se fie au mot « vidéo » dans l'intitulé, pas à la catégorie : une
        # « démonstration » peut être un scénario de démo live, qui n'a pas de
        # brief vidéo et n'en a pas besoin.
        if "vidéo" in row["Action"].lower():
            if briefs_dir.is_dir() and not any(briefs_dir.glob(f"*{row['Objet']}*")):
                problems.append(
                    f"« {row['Action']} » : aucun brief video pour l'objet « {row['Objet']} » "
                    f"(attendu dans {briefs_dir.name}/)"
                )

    return {
        "by_status": by_status,
        "by_category": by_category,
        "by_volet": by_volet,
        "total": len(rows),
    }, problems


def p0_progress(rows: list[dict[str, str]]) -> tuple[int, int]:
    """Avancement des prerequis bloquants : (verts, total)."""
    prereqs = [r for r in rows if r["Catégorie"] == "prérequis"]
    green = [r for r in prereqs if r["Statut"] == "fait"]
    return len(green), len(prereqs)


def self_test() -> int:
    failures = 0

    sample = """# Suivi

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| A | entreprise | publicité | pointage | LinkedIn | à faire | — | — | Oui | — |
| B | self-serve | référencement | produit | G2 | publié | https://x | 2026-11-01 | Humain | — |
| C | self-serve | référencement | produit | G2 | publié | — | — | Humain | — |
| D | entreprise | publicité | paie | X | termine | — | — | Oui | — |
| E | entreprise | prérequis | contrôle | DSI | bloqué | — | — | Oui | — |
| F | entreprise | prérequis | paie | DAF | fait | — | — | Oui | — |
| G | entreprise | référencement | produit | G2 | publié | ftp://x | 2026-11-01 | Humain | — |

## 3. Résultats

| Métrique | Cible 6 mois | Valeur | Source | Mesuré le |
|---|---|---|---|---|
| Pilotes payants signés | 1 | 0 | Contrat | 2026-12-02 |
"""
    rows = parse_rows(sample)
    data, problems = analyse(rows, Path("/nonexistent"))
    results = parse_results(sample)
    green, total = p0_progress(rows)

    checks = [
        ("7 lignes lues", len(rows) == 7),
        ("statut à faire compte", data["by_status"]["à faire"] == 1),
        ("statut publié compte", data["by_status"]["publié"] == 3),
        ("statut bloqué compte", data["by_status"]["bloqué"] == 1),
        ("statut inconnu non compte", data["by_status"]["fait"] == 1),
        ("publié sans URL signalé", any("sans URL" in p for p in problems)),
        ("publié sans date signalé", any("sans date" in p for p in problems)),
        ("URL non http signalée", any("n'est pas http" in p for p in problems)),
        ("bloqué sans preuve signalé", any("bloqué sans preuve" in p for p in problems)),
        ("statut inconnu signalé", any("statut inconnu" in p for p in problems)),
        ("catégories agrégées", "référencement" in data["by_category"]),
        ("volets agrégés", data["by_volet"]["entreprise"]["bloqué"] == 1),
        ("résultats lus", len(results) == 1 and results[0]["valeur"] == "0"),
        ("prérequis comptés", (green, total) == (1, 2)),
    ]

    # Issue #10158 — la garde de correspondance PLATEFORMES <-> SUIVI.
    # On prouve les deux sens : une fiche sans action, une action sans fiche,
    # et le cas conforme (aucun ecart).
    parity_rows = parse_rows(
        """| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Fiche G2 | self-serve | référencement | produit | G2 | à faire | — | — | Humain | — |
| Fiche GitHub | self-serve | référencement | produit | GitHub | publié | https://x | 2026-12-03 | Oui | — |
| Fiche awesome | self-serve | référencement | produit | GitHub awesome-selfhosted | à faire | — | — | Oui | — |
| Fiche vitrine | self-serve | référencement | produit | Vitrine | à faire | — | — | Oui | — |
"""
    )
    parity_ok = """| Plateforme | Type | Statut | URL | Date | Owner |
|---|---|---|---|---|---|
| GitHub (topics, social preview) | dépôt | publié | https://x | 2026-12-03 | Oui |
| G2 | avis B2B | à faire | — | — | Humain |
| awesome-selfhosted | liste GitHub | à faire | — | — | Oui |
| Page vitrine — alternatives | SEO | à faire | — | — | Oui |
"""
    parity_missing = parity_ok + "| AlternativeTo | annuaire | à faire | — | — | Oui |\n"
    # « action sans fiche » : G2 est suivi dans SUIVI mais absent de PLATEFORMES.
    parity_orphan = """| Plateforme | Type | Statut | URL | Date | Owner |
|---|---|---|---|---|---|
| GitHub (topics, social preview) | dépôt | publié | https://x | 2026-12-03 | Oui |
| awesome-selfhosted | liste GitHub | à faire | — | — | Oui |
| Page vitrine — alternatives | SEO | à faire | — | — | Oui |
"""

    ok_problems = check_platform_parity(parity_rows, parity_ok)
    missing_problems = check_platform_parity(parity_rows, parity_missing)
    orphan_problems = check_platform_parity(parity_rows, parity_orphan)

    checks += [
        ("parite plateformes : cas conforme silencieux", ok_problems == []),
        (
            "parite plateformes : fiche sans action signalee",
            any("fiche sans action" in p for p in missing_problems),
        ),
        (
            "parite plateformes : action sans fiche signalee",
            any("action sans fiche" in p for p in orphan_problems),
        ),
        (
            "parite plateformes : alias awesome-selfhosted resolu",
            not any("awesome-selfhosted" in p for p in ok_problems),
        ),
        (
            "parite plateformes : vitrine agregee",
            not any("Vitrine" in p for p in ok_problems),
        ),
    ]

    for name, ok in checks:
        print(f"  [{'OK  ' if ok else 'FAIL'}] {name}")
        if not ok:
            failures += 1

    if failures:
        print(f"\nAUTOTEST ECHEC — {failures} cas sur {len(checks)}.", file=sys.stderr)
        return 1
    print(f"\nAUTOTEST OK — {len(checks)} cas.")
    return 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true")
    parser.add_argument("--self-test", action="store_true")
    parser.add_argument("--suivi", default=str(SUIVI))
    parser.add_argument("--plateformes", default=str(PLATEFORMES))
    args = parser.parse_args()

    if args.self_test:
        return self_test()

    suivi = Path(args.suivi)
    if not suivi.is_file():
        print(f"ERREUR — fichier introuvable : {suivi}", file=sys.stderr)
        return 2

    text = suivi.read_text(encoding="utf-8")
    rows = parse_rows(text)
    data, problems = analyse(rows, BRIEFS)
    results = parse_results(text)
    green, total = p0_progress(rows)

    # Issue #10158 — la regle « PLATEFORMES <-> SUIVI » devient executable.
    plateformes = Path(args.plateformes)
    if plateformes.is_file():
        problems.extend(
            check_platform_parity(rows, plateformes.read_text(encoding="utf-8"))
        )

    print(f"Actions suivies : {data['total']}")
    print("")
    print("Par volet :")
    for volet in VOLETS:
        counts = data["by_volet"][volet]
        detail = " · ".join(f"{s}={counts[s]}" for s in STATUSES if counts[s])
        print(f"  {volet:<12} {detail or '—'}")
    print("")
    print("Par statut :")
    for status in STATUSES:
        print(f"  {status:<12} {data['by_status'][status]:>3}")
    print("")
    print("Par categorie :")
    for category in sorted(data["by_category"]):
        counts = data["by_category"][category]
        detail = " · ".join(f"{s}={counts[s]}" for s in STATUSES if counts[s])
        print(f"  {category:<20} {detail}")

    print("")
    print(f"Prerequis bloquants (P0) verts : {green}/{total}")
    if green < total:
        print("  -> prospection entreprise NON ouverte (regle du plan §2).")

    if results:
        print("")
        print("Resultats declares :")
        for r in results:
            print(f"  {r['metrique']:<48} {r['valeur']:>6} / cible {r['cible']}")

    if problems:
        print("")
        print(f"INCOHERENCES ({len(problems)}) :", file=sys.stderr)
        for problem in problems:
            print(f"  - {problem}", file=sys.stderr)
        return 1 if args.check else 0

    print("")
    print("Aucune incoherence.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
