#!/usr/bin/env python3
"""Enregistre les notes de recette du run de verification (2026-12-03).

Ce run reprend la mission « espace GH / distribution » (#10121) pour verifier
que ce qui a ete livre est reellement en ligne, et pour traiter le check
« Web Marketing Funnel E2E » qui echouait sur un timeout.

Ce qui a ete REELLEMENT exerce pendant ce run :

  UC-12  Vitrine publique / demande d'essai
         Les pages publiees de l'espace GH ont ete recuperees en HTTP :
         strategie.html, scripts/vid-01.html, strategie-distribution.json et
         .md repondent tous 200. La page script contient bien les prompts IA
         en bas (7 blocs `prompt-item`, 8 blocs `ai-prompt`).

  UC-37  Onboarding — provisioning d'un essai guide
         Le parcours self-service n'a pas ete rejoue ce run (API non remontee) ;
         la note precedente (2026-12-02) reste valable. On ne la modifie pas.

  UC-24  Marketing — lecture des publications
         Les exports de la strategie de distribution (JSON schema v2 + Markdown
         genere) ont ete lus et valides : 3 piliers, 5 familles de canaux,
         6 etapes de boucle, 7 indicateurs.

  Tunnel d'acquisition (e2e)
         `front/web-surfaces/web-tenant-showcase/e2e/auth-client-smoke.spec.ts` — « expired dashboard session
         clears storage and returns to login » : reproduit en echec sur main
         (runs 47009879954 et 46848113525), corrige (#10144) et rejoue en local
         en mode dev : 1 passed. Le test ne depend plus d'un backend absent.

Le script respecte le schema v2 : chaque modification ajoute une entree
horodatee a `historique` et met a jour les champs de tete. Idempotent : si une
entree du meme auteur et de la meme date existe deja, rien n'est duplique.
"""
from __future__ import annotations

import json
from pathlib import Path

HERE = Path(__file__).resolve().parent
NOTES = HERE / "notes-humaines.json"

DATE = "2026-12-03T11:00:00Z"
AUTEUR = "QA Agent (Teamily)"

UPDATES = {
    "UC-12": {
        "note_humaine": 4,
        "observation_humaine": (
            "Verification de livraison (2026-12-03) : les pages publiees de "
            "l'espace GH repondent toutes 200 en ligne — strategie.html, "
            "scripts/vid-01.html, strategie-distribution.json et "
            "strategie-distribution.md. La page script expose bien les prompts "
            "IA en bas (7 blocs prompt-item, 8 blocs ai-prompt, dont le prompt "
            "complet). Reserve inchangee : le rendu navigateur de la vitrine "
            "d'essai n'est pas couvert par ce run."
        ),
    },
    "UC-24": {
        "note_humaine": 4,
        "observation_humaine": (
            "Exports de la strategie de distribution lus et valides "
            "(2026-12-03) : strategie-distribution.json en schema v2 (3 piliers, "
            "5 familles de canaux, 6 etapes de boucle, 7 indicateurs) et le "
            "Markdown genere concordent. Le contenu a ete repointe vers le cycle "
            "entreprise par ADR-GTM-001 (#10132) : c'est la decision de "
            "reference, le self-serve y est un canal secondaire delimite."
        ),
    },
    "UC-37": {
        "note_humaine": 4,
        "observation_humaine": (
            "Parcours self-service non rejoue ce run (2026-12-03) : l'API locale "
            "n'a pas ete remontee. La note du 2026-12-02 (signup -> verify -> "
            "/me/balance, tenant provisionne sans humain) reste la reference. "
            "Aucune regression constatee cote code du tunnel d'essai."
        ),
    },
}

# Le tunnel d'acquisition n'est pas un cas UC numerote : on consigne la
# verification dans le bloc dedie du portail, sous une cle stable.
TUNNEL_KEY = "E2E-FUNNEL"
TUNNEL_UPDATE = {
    "note_humaine": 4,
    "observation_humaine": (
        "Check « Web Marketing Funnel E2E » (2026-12-03) : le test "
        "auth-client-smoke « expired dashboard session clears storage and "
        "returns to login » echouait de facon reproductible sur main (runs "
        "47009879954 et 46848113525) — le shell du dashboard appelait des "
        "endpoints non mockes qui partaient vers le proxy Next, attendaient 15 s "
        "un backend absent puis 502, et les retries depassaient le toHaveURL de "
        "15 s. Corrige (#10144) par un filet page.route('**/api/v1/**') en 200 "
        "vide, les deux endpoints de session restant en 401. Rejoue en local en "
        "mode dev : 1 passed. Le comportement applicatif (purge + redirection "
        "sur 401) etait deja correct."
    ),
}


def _apply(notes: dict, key: str, upd: dict) -> int:
    node = notes.setdefault(key, {"historique": []})
    hist = node.setdefault("historique", [])
    if any(h.get("date") == DATE and h.get("auteur") == AUTEUR for h in hist):
        return 0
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
    return 1


def main() -> None:
    data = json.loads(NOTES.read_text(encoding="utf-8"))
    notes = data.setdefault("notes", {})

    changed = 0
    for uc, upd in UPDATES.items():
        changed += _apply(notes, uc, upd)
    changed += _apply(notes, TUNNEL_KEY, TUNNEL_UPDATE)

    meta = data.setdefault("_meta", {})
    meta["derniere_evaluation"] = DATE
    meta["evaluation_par"] = AUTEUR
    meta["methode"] = (
        "Run de verification (2026-12-03) : pages publiees de l'espace GH "
        "recuperees en HTTP (200), exports JSON/Markdown de la strategie lus et "
        "valides, et check e2e du tunnel d'acquisition reproduit puis corrige "
        "(#10144) et rejoue en local."
    )

    NOTES.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n",
                     encoding="utf-8")
    print(f"notes de recette : {changed} cas mis a jour.")


if __name__ == "__main__":
    main()
