#!/usr/bin/env python3
"""Genere les prompts IA de production video pour TOUS les scripts.

Deux niveaux de prompts sont ecrits dans `scripts-video.json` :

  ai_agent_prompt  — le PROMPT COMPLET : un seul bloc qui produit la video
                     entiere d'un coup (role, livrable, decoupage, contraintes,
                     sorties, auto-controle).
  ai_prompts       — une LISTE de prompts cibles, un par tache de production
                     (hook, voix off, plans produit, sous-titres, miniature,
                     declinaisons sociales). Chacun est autonome : on le colle
                     dans un agent et il produit cette piece.

Les prompts sont derives des champs du script (hook, beats, cta, notes...) :
ils ne sont jamais ecrits a la main, donc ils ne peuvent pas deriver du script.
Ils sont ecrits SANS ACCENTS (convention des prompts IA du depot : ils sont lus
par un modele, pas par un humain a l'ecran).

Usage :
  python3 generate_ai_prompts.py            # met a jour scripts-video.json
  python3 generate_ai_prompts.py --check    # echoue si un prompt est desynchronise
"""
from __future__ import annotations

import argparse
import json
import sys
import unicodedata
from pathlib import Path

HERE = Path(__file__).resolve().parent
DATA = HERE / "scripts-video.json"

# Palette et typographie communes a tous les films (charte Leopardo).
PALETTE = ("fond nuit #0B1220, accent #2563EB, validation #16A34A, "
           "alerte #DC2626, neutre #94A3B8 ; typographie Inter, "
           "2 graisses maximum par plan")

CATEGORIE = "suite metier des entreprises de terrain"

CONTRAINTES = [
    f"Categorie = \"{CATEGORIE}\". Jamais \"logiciel RH\", \"SaaS RH\", "
    "\"HR software\", ni \"Business OS\".",
    "Chaque plan produit est une captation de l'application reellement livree, "
    "sur des donnees de demonstration fictives. Aucune maquette inventee, "
    "aucune fonction non livree.",
    "Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister "
    "dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.",
    "Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. "
    "Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) "
    "sont fictives et le restent a l'ecran.",
    "Aucune allegation de conformite legale, de certification ou de label non "
    "obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est "
    "implemente (jamais \"SSO SAML\", \"SCIM\", \"certifie\").",
    "Le film doit rester comprehensible sans son : chaque plan porte son texte "
    "a l'ecran.",
]


def sa(text: str) -> str:
    """Retire les accents (NFD -> suppression des marques)."""
    return "".join(
        c for c in unicodedata.normalize("NFD", str(text))
        if unicodedata.category(c) != "Mn"
    )


def slug_of(sid: str) -> str:
    return sid.lower().replace("-", "")


def beats_table(s: dict) -> str:
    rows = "\n".join(
        f"| {b['t']} | {sa(b['vo'])} | {sa(b['shot'])} | {sa(b.get('text', ''))} |"
        for b in s["beats"]
    )
    return ("| Temps | Voix off | Plan | Texte a l'ecran |\n"
            "|---|---|---|---|\n" + rows)


def build_complete_prompt(s: dict) -> str:
    """Le prompt complet : produit la video entiere d'un coup."""
    sid = s["id"]
    slug = slug_of(sid)
    contraintes = "\n".join(f"{i}. {c}" for i, c in enumerate(CONTRAINTES, 1))
    return (
        f"ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier "
        f"des entreprises de terrain. Tu produis la video {sid} a partir du script "
        f"ci-dessous, sans rien inventer.\n"
        f"\n"
        f"LIVRABLE : {sid} - \"{sa(s['title'])}\"\n"
        f"- Format {s['format']}, duree cible {s['duration']}, 25 fps, master 3840x2160 ; "
        f"declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)\n"
        f"- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard\n"
        f"- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)\n"
        f"- Palette : {PALETTE}\n"
        f"- Musique : {sa(s['music'])} ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA\n"
        f"\n"
        f"PUBLIC : {sa(s['audience'])}\n"
        f"OBJECTIF : {sa(s['objective'])}\n"
        f"ACCROCHE (0-3 s, doit tenir sans son) : \"{sa(s['hook'])}\"\n"
        f"\n"
        f"DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :\n"
        f"{beats_table(s)}\n"
        f"\n"
        f"CTA FINAL : {sa(s['cta'])}\n"
        f"\n"
        f"CONTRAINTES NON NEGOCIABLES :\n"
        f"{contraintes}\n"
        f"7. Consignes de tournage du script : {sa(s['notes'])}\n"
        f"\n"
        f"SORTIES ATTENDUES :\n"
        f"- leopardo_{slug}_{{lang}}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)\n"
        f"- leopardo_{slug}_{{lang}}_16x9_v1.srt et .vtt\n"
        f"- miniature 1280x720 et 1080x1920\n"
        f"- shot-list.csv (timecode, plan, source de la capture, statut)\n"
        f"\n"
        f"AUTO-CONTROLE AVANT LIVRAISON :\n"
        f"- duree reelle = {s['duration']} a +/- 2 %\n"
        f"- 0 occurrence de \"logiciel RH\", \"SaaS RH\", \"Business OS\"\n"
        f"- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date\n"
        f"- sous-titres relus, CTA et URL testes sur deux telephones\n"
        f"- versions 16:9 / 9:16 / 1:1 exportees"
    )


def build_targeted_prompts(s: dict) -> list[dict]:
    """Prompts cibles : un par tache de production, chacun autonome."""
    sid = s["id"]
    slug = slug_of(sid)
    first = s["beats"][0] if s["beats"] else {"t": "0:00-0:03", "shot": "", "text": ""}
    shots = "\n".join(f"- {b['t']} : {sa(b['shot'])}" for b in s["beats"])
    texts = "\n".join(f"- {b['t']} : {sa(b.get('text', ''))}" for b in s["beats"])
    vo = "\n".join(f"- {b['t']} : {sa(b['vo'])}" for b in s["beats"])

    return [
        {
            "id": "hook",
            "label": "Accroche (0-3 s)",
            "prompt": (
                f"Genere le plan d'accroche de la video {sid} \"{sa(s['title'])}\".\n"
                f"Le plan doit tenir SANS SON : il se comprend image + texte seul.\n"
                f"Accroche a mettre a l'ecran : \"{sa(s['hook'])}\"\n"
                f"Plan prevu : {sa(first['shot'])}\n"
                f"Texte a l'ecran : {sa(first.get('text', ''))}\n"
                f"Format {s['format']}, 25 fps, palette {PALETTE}.\n"
                f"Contrainte : aucune promesse interdite, aucun chiffre non date."
            ),
        },
        {
            "id": "voix-off",
            "label": "Voix off (FR)",
            "prompt": (
                f"Genere la voix off FR de la video {sid} \"{sa(s['title'])}\".\n"
                f"Debit 150-165 mots/min, ton pose, jamais publicitaire criard.\n"
                f"Texte a lire, dans l'ordre des timecodes :\n{vo}\n"
                f"Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes."
            ),
        },
        {
            "id": "plans-produit",
            "label": "Plans produit (captations)",
            "prompt": (
                f"Genere la shot-list des plans produit de la video {sid}.\n"
                f"Chaque plan est une captation de l'application REELLEMENT livree, "
                f"sur des donnees de demonstration fictives. Aucune maquette inventee.\n"
                f"Plans a couvrir :\n{shots}\n"
                f"Sortie : shot-list.csv (timecode, plan, source de la capture, statut)."
            ),
        },
        {
            "id": "textes-ecran",
            "label": "Textes a l'ecran",
            "prompt": (
                f"Genere les incrustations texte de la video {sid}.\n"
                f"Le film doit rester comprehensible sans son : chaque plan porte son texte.\n"
                f"Textes prevus :\n{texts}\n"
                f"Typographie Inter, 2 graisses maximum par plan, palette {PALETTE}."
            ),
        },
        {
            "id": "sous-titres",
            "label": "Sous-titres (.srt / .vtt)",
            "prompt": (
                f"Genere les sous-titres de la video {sid} \"{sa(s['title'])}\".\n"
                f"Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.\n"
                f"Version sociale : sous-titres brules. Version web : fichiers separes.\n"
                f"Texte source :\n{vo}"
            ),
        },
        {
            "id": "miniature",
            "label": "Miniature (1280x720 + 1080x1920)",
            "prompt": (
                f"Genere la miniature de la video {sid} \"{sa(s['title'])}\".\n"
                f"Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).\n"
                f"Accroche lisible en petit : \"{sa(s['hook'])}\"\n"
                f"Palette {PALETTE}. Aucun logo client reel, aucun chiffre non date."
            ),
        },
        {
            "id": "declinaisons",
            "label": "Declinaisons sociales (9:16, 1:1)",
            "prompt": (
                f"Decline la video {sid} \"{sa(s['title'])}\" en formats sociaux.\n"
                f"Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).\n"
                f"Recadrage qui garde le texte a l'ecran lisible et le CTA visible.\n"
                f"CTA : {sa(s['cta'])}\n"
                f"Sortie : leopardo_{slug}_{{lang}}_9x16_v1.mp4 et _1x1_v1.mp4."
            ),
        },
    ]


def build_all(data: dict) -> dict:
    """Retourne {sid: {'ai_agent_prompt': str, 'ai_prompts': list}}."""
    out = {}
    for s in data["scripts"]:
        out[s["id"]] = {
            "ai_agent_prompt": build_complete_prompt(s),
            "ai_prompts": build_targeted_prompts(s),
        }
    return out


def main() -> None:
    ap = argparse.ArgumentParser()
    ap.add_argument("--check", action="store_true",
                    help="Ne rien ecrire ; echouer si un prompt est desynchronise.")
    args = ap.parse_args()

    data = json.loads(DATA.read_text(encoding="utf-8"))
    expected = build_all(data)

    if args.check:
        drift = []
        for s in data["scripts"]:
            exp = expected[s["id"]]
            if s.get("ai_agent_prompt") != exp["ai_agent_prompt"]:
                drift.append(f"{s['id']}:ai_agent_prompt")
            if s.get("ai_prompts") != exp["ai_prompts"]:
                drift.append(f"{s['id']}:ai_prompts")
        if drift:
            print("::error::prompts IA desynchronises : " + ", ".join(drift))
            sys.exit(1)
        print(f"prompts IA synchronises : {len(data['scripts'])} scripts.")
        return

    changed = []
    for s in data["scripts"]:
        exp = expected[s["id"]]
        if s.get("ai_agent_prompt") != exp["ai_agent_prompt"] or \
                s.get("ai_prompts") != exp["ai_prompts"]:
            s["ai_agent_prompt"] = exp["ai_agent_prompt"]
            s["ai_prompts"] = exp["ai_prompts"]
            changed.append(s["id"])

    DATA.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n",
                    encoding="utf-8")
    print(f"prompts IA regeneres : {len(changed)} script(s) "
          f"({', '.join(changed) if changed else 'aucun changement'}).")


if __name__ == "__main__":
    main()
