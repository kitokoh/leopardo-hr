#!/usr/bin/env python3
"""Enregistre les notes de recette du run de distribution (2026-12-02).

Deux cas d'usage ont ete REELLEMENT exerces pendant ce run, sur une API locale
Laravel 12 + PostgreSQL 15 + PostGIS montee pour l'occasion :

  UC-37  Onboarding — provisioning d'un essai guide
         POST /api/v1/trial/signup  -> 200 (code de verification emis)
         POST /api/v1/trial/verify  -> 201 (tenant + manager + essai 14 j)
         GET  /api/v1/me/balance    -> 200 (jeton accepte, solde d'essai lisible)

  UC-12  Vitrine publique / demande d'essai
         La surface publique d'essai a ete exercee (elle ne l'avait jamais ete).

Le script respecte le schema v2 : chaque modification ajoute une entree
horodatee a `historique` et met a jour les champs de tete. Idempotent : si une
entree du meme auteur et de la meme date existe deja, rien n'est duplique.
"""
from __future__ import annotations

import json
from pathlib import Path

HERE = Path(__file__).resolve().parent
NOTES = HERE / "notes-humaines.json"

DATE = "2026-12-02T09:10:00Z"
AUTEUR = "QA Agent (Teamily)"

UPDATES = {
    "UC-37": {
        "note_humaine": 4,
        "observation_humaine": (
            "Execute pour la premiere fois (2026-12-02). Parcours self-service "
            "complet verifie sur API locale : POST /api/v1/trial/signup -> 200 "
            "(code de verification emis) ; POST /api/v1/trial/verify -> 201 "
            "(tenant + manager + essai 14 jours crees) ; GET /api/v1/me/balance "
            "-> 200 (jeton accepte, solde d'essai lisible). Aucun humain dans la "
            "boucle : c'est le socle de la distribution naturelle. Reserve : le "
            "rate limiter exige un cache partage (CACHE_STORE=file en local) ; "
            "en production Redis est requis, sinon le verify repond en mode "
            "degrade."
        ),
    },
    "UC-12": {
        "note_humaine": 4,
        "observation_humaine": (
            "Surface publique d'essai exercee (2026-12-02), ce qui manquait au "
            "run precedent. La demande d'essai aboutit a un tenant provisionne "
            "sans intervention humaine (voir UC-37). La vitrine publique reste "
            "a couvrir cote rendu navigateur."
        ),
    },
}


def main() -> None:
    data = json.loads(NOTES.read_text(encoding="utf-8"))
    notes = data.setdefault("notes", {})
    changed = 0
    for uc, upd in UPDATES.items():
        node = notes.setdefault(uc, {"historique": []})
        hist = node.setdefault("historique", [])
        already = any(h.get("date") == DATE and h.get("auteur") == AUTEUR
                      for h in hist)
        if already:
            continue
        node["note_humaine"] = upd["note_humaine"]
        node["observation_humaine"] = upd["observation_humaine"]
        node["auteur"] = AUTEUR
        node["date_modification"] = DATE
        hist.append({
            "date": DATE,
            "auteur": AUTEUR,
            "note_humaine": upd["note_humaine"],
            "observation_humaine": upd["observation_humaine"],
            "action": "mise_a_jour",
        })
        changed += 1

    meta = data.setdefault("_meta", {})
    meta["derniere_evaluation"] = DATE
    meta["evaluation_par"] = AUTEUR
    meta["methode"] = (
        "API locale Laravel 12 + PostgreSQL 15 + PostGIS montee pour ce run. "
        "Run de distribution (2026-12-02) : parcours self-service d'essai "
        "exerce de bout en bout (signup -> verify -> /me/balance), plus "
        "verification de la generation de l'espace GH (196 pages, 38 scripts, "
        "266 prompts IA cibles)."
    )

    NOTES.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n",
                     encoding="utf-8")
    print(f"notes de recette : {changed} cas mis a jour.")


if __name__ == "__main__":
    main()
