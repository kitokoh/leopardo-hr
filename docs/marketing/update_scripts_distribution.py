#!/usr/bin/env python3
"""Aligne les scripts video sur la strategie de distribution naturelle.

Trois corrections, appliquees a `scripts-video.json` (source de verite) :

1. POSITIONNEMENT — retire toute occurrence de « logiciel RH » utilisee comme
   categorie (regle #7428, `docs/REFERENTIEL_PRODUIT/MESSAGE.md`).

2. CTA AUTO-SERVICE — un CTA qui « demande une demonstration » exige un humain :
   il contredit la distribution naturelle. Les CTA de conversion deviennent
   auto-servis (essai 14 jours, sans carte ; activation d'un pack depuis le site
   produit). Les CTA d'onboarding et de contenu restent inchanges.

3. RATTACHEMENT A LA BOUCLE — chaque script recoit un objet `distribution`
   (etape de la boucle + canaux de diffusion), pour que l'espace relie chaque
   film a la distribution et non plus seulement a la production.

Idempotent : relancer le script ne change rien de plus.
"""
from __future__ import annotations

import json
from pathlib import Path

HERE = Path(__file__).resolve().parent
DATA = HERE / "scripts-video.json"

# --- 1. Positionnement : reformulations imposees -------------------------
POSITIONNEMENT = {
    "VID-01": {
        "objective": (
            "Faire comprendre en 90 secondes qu'un groupe n'a pas un probleme de "
            "paie isolee mais un probleme de paie eclatee et d'heures non "
            "prouvees. Le trio paie multi-entites / pointage / controle occupe "
            "les 72 premieres secondes ; la suite metier n'apparait qu'au beat 6, "
            "en catalogue. Film maitre dont derivent les cuts 30 s et 15 s."
        ),
    },
}

# --- 2. CTA auto-service -------------------------------------------------
# Cle = CTA actuel exact ; valeur = CTA auto-service.
CTA_SELF_SERVE = {
    "Demander une demonstration sur vos donnees — kitokoh.github.io/leopardo-hr":
        "Commencer l'essai 14 jours, sans carte — leopardo-rh.com/essai",
    "Bouton unique : Demander une demonstration.":
        "Bouton unique : Commencer l'essai 14 jours, sans carte.",
    "Telecharger la grille de comparaison, puis reserver 20 minutes de demo.":
        "Telecharger la grille de comparaison, puis commencer l'essai 14 jours.",
    "Demander une demo manager de 20 minutes.":
        "Commencer l'essai 14 jours, sans carte.",
    "Demander une demo RH de 20 minutes.":
        "Commencer l'essai 14 jours, sans carte.",
    "Demander une demo paie de 20 minutes.":
        "Commencer l'essai 14 jours, sans carte.",
    "Demander la liste des pays couverts et leur statut.":
        "Voir la liste des pays couverts et leur statut sur le site produit.",
    "Demander une demo terrain avec simulation de coupure reseau.":
        "Essayer le pointage hors-ligne : essai 14 jours, sans carte.",
    "Demander une demo comptabilite de 20 minutes.":
        "Commencer l'essai 14 jours, sans carte.",
    "Creer une vitrine de demonstration, puis demander une demo.":
        "Creer une vitrine de demonstration, puis commencer l'essai 14 jours.",
}

# --- 3. Rattachement a la boucle de distribution -------------------------
# etape = etape de la boucle (decouvrir / essayer / adopter / payer / relayer)
# canaux = ou le film est diffuse
DISTRIBUTION_PAR_CATEGORIE = {
    "presentation-solution": {
        "etape": "decouvrir",
        "canaux": ["YouTube", "LinkedIn", "Site produit"],
    },
    "verticales": {
        "etape": "decouvrir",
        "canaux": ["YouTube", "SEO verticale", "Annuaires"],
    },
    "personas": {
        "etape": "adopter",
        "canaux": ["Onboarding produit", "YouTube"],
    },
    "fonctionnalites": {
        "etape": "essayer",
        "canaux": ["YouTube", "SEO fonctionnalite", "Site produit"],
    },
    "formats-courts": {
        "etape": "decouvrir",
        "canaux": ["TikTok", "Reels", "Shorts", "LinkedIn"],
    },
}


def main() -> None:
    data = json.loads(DATA.read_text(encoding="utf-8"))
    n_pos = n_cta = n_dist = 0

    for s in data["scripts"]:
        sid = s["id"]

        # 1. Positionnement
        for field, new_val in POSITIONNEMENT.get(sid, {}).items():
            if s.get(field) != new_val:
                s[field] = new_val
                n_pos += 1

        # 2. CTA auto-service
        cta = s.get("cta", "")
        if cta in CTA_SELF_SERVE:
            s["cta"] = CTA_SELF_SERVE[cta]
            n_cta += 1

        # 3. Rattachement a la boucle
        dist = DISTRIBUTION_PAR_CATEGORIE.get(s.get("category"))
        if dist and s.get("distribution") != dist:
            s["distribution"] = dist
            n_dist += 1

    DATA.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n",
                    encoding="utf-8")
    print(f"scripts alignes : {n_pos} positionnement, {n_cta} CTA auto-service, "
          f"{n_dist} rattachements a la boucle.")


if __name__ == "__main__":
    main()
