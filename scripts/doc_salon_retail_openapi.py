#!/usr/bin/env python3
"""Documente les routes Salon / Retail / divers restees hors contrat OpenAPI.

Contexte : la consolidation du 2026-12-06 a ramene dans `main` les verticales
Salon et Retail (issues #10283, #10229) sans leur contrat OpenAPI. La garde
`check-openapi-route-coverage.py` (issue #1473) refuse toute route non
documentee : l'allowlist est vide par principe.

Ce script reutilise le parseur de la garde CI (source unique de verite) et
emet une operation OpenAPI correcte pour chaque couple (methode, chemin)
manquant, exactement comme `doc_remaining_openapi.py`.

Usage :
  python3 scripts/doc_salon_retail_openapi.py [--check]
"""

from __future__ import annotations

import argparse
import importlib
import sys
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[1]
OPENAPI_FILE = REPO_ROOT / "api" / "openapi.yaml"
TOOLS_DIR = REPO_ROOT / "dev-hub" / "tools"

# (fichier de routes, tag OpenAPI, description du tag)
MODULES = [
    (
        "modules/salon.php",
        "Salon",
        "BC-25 SALON — agenda, rendez-vous, clients, prestations et equipe du "
        "salon. Le tenant est resolu depuis le token ; les surfaces publiques "
        "(`/salon/me/*`, page publique) resolvent le salon par son slug.",
    ),
    (
        "modules/salon_public.php",
        "Salon",
        "BC-25 SALON — surfaces publiques : page d'un salon, disponibilites, "
        "prise de rendez-vous et adhesion, resolues par le slug du salon. "
        "Aucun token : le salon est identifie par son slug public.",
    ),
    (
        "modules/retail.php",
        "Retail",
        "BC-26 RETAIL — stock, unites, commandes fournisseur, receptions et "
        "inventaires du commerce de detail. Tenant-scoped.",
    ),
    (
        "modules/inventory.php",
        "Inventory",
        "Inventaire consolide multi-modules (stock agrege des verticales).",
    ),
    (
        "modules/restaurantmanager.php",
        "Restaurant",
        "Restaurant — allergenes produit (RBAC resource).",
    ),
]

# Description metier par (methode, chemin) — ce que le code fait vraiment.
DESCRIPTIONS: dict[tuple[str, str], str] = {
    ("get", "/salon/me/salons"): (
        "Salons rattaches au client connecte (multi-tenant). Le client peut "
        "frequenter plusieurs salons : la liste est resolue depuis ses profils."
    ),
    ("get", "/salon/me/{param}/context"): (
        "Contexte d'un salon pour le client : coordonnees, horaires et "
        "prestations visibles. 404 fail-closed si le salon n'existe pas."
    ),
    ("get", "/salon/me/{param}/appointments"): (
        "Rendez-vous du client connecte dans un salon donne."
    ),
    ("post", "/salon/me/{param}/appointments/{param}/cancel"): (
        "Annulation d'un rendez-vous par le client. Le delai d'annulation est "
        "verifie cote serveur."
    ),
    ("post", "/salon/me/{param}/appointments/{param}/reschedule"): (
        "Report d'un rendez-vous par le client sur un creneau libre."
    ),
    ("get", "/salon/me/{param}/appointments/{param}/slots"): (
        "Creneaux disponibles pour reporter un rendez-vous."
    ),
    ("get", "/salon/me/{param}/profile"): (
        "Profil du client dans un salon (preferences, historique court)."
    ),
    ("put", "/salon/me/{param}/profile"): (
        "Mise a jour du profil client dans un salon."
    ),
    ("get", "/salon/dashboard"): (
        "Tableau de bord du responsable de salon : rendez-vous du jour, "
        "chiffre d'affaires et alertes actionnables."
    ),
    ("get", "/salon/agenda"): (
        "Agenda du salon sur une plage de dates, par membre de l'equipe."
    ),
    ("post", "/salon/appointments"): (
        "Creation d'un rendez-vous par l'equipe. Le creneau est revalide cote "
        "serveur (pas de double reservation)."
    ),
    ("post", "/salon/appointments/{param}/status"): (
        "Changement de statut d'un rendez-vous (confirme, honore, absent, "
        "annule)."
    ),
    ("get", "/salon/clients"): "Liste des clients du salon (recherche, pagination).",
    ("get", "/salon/clients/{param}"): "Fiche client du salon.",
    ("post", "/salon/clients/{param}/notes"): (
        "Ajout d'une note interne sur un client (visible equipe uniquement)."
    ),
    ("get", "/salon/services"): "Catalogue des prestations du salon.",
    ("post", "/salon/services"): "Creation d'une prestation (duree, prix).",
    ("put", "/salon/services/{param}"): "Mise a jour d'une prestation.",
    ("delete", "/salon/services/{param}"): (
        "Suppression d'une prestation. Refusee si des rendez-vous futurs y "
        "sont rattaches."
    ),
    ("get", "/salon/staff"): "Equipe du salon et planning.",
    ("post", "/salon/staff"): "Ajout d'un membre de l'equipe.",
    ("get", "/retail/stock/oversells"): (
        "Lignes en survente (stock negatif) a arbitrer par le responsable."
    ),
    ("get", "/retail/suppliers"): "Fournisseurs du commerce de detail.",
    ("post", "/retail/suppliers"): "Creation d'un fournisseur.",
    ("get", "/retail/units"): "Unites de mesure utilisees par le catalogue.",
    ("post", "/retail/units"): "Creation d'une unite de mesure.",
    ("get", "/retail/purchase-orders"): "Commandes fournisseur (pagination, filtres).",
    ("post", "/retail/purchase-orders"): "Creation d'une commande fournisseur.",
    ("get", "/retail/receivings"): "Receptions de marchandise.",
    ("post", "/retail/receivings"): "Enregistrement d'une reception.",
    ("get", "/retail/inventory-counts"): "Campagnes d'inventaire physique.",
    ("post", "/retail/inventory-counts"): "Ouverture d'une campagne d'inventaire.",
    ("get", "/inventory/consolidated"): (
        "Stock consolide de toutes les verticales du tenant (retail, "
        "restaurant, pharmacie, fuel)."
    ),
    ("put", "/restaurant/products/{param}/allergens"): (
        "Declaration des allergenes d'un produit restaurant. Reserve au role "
        "disposant de la ressource `restaurant.products`."
    ),
    ("get", "/public/salon/{param}"): (
        "Page publique d'un salon : nom, adresse, horaires et prestations. "
        "Aucun token ; le salon est resolu par son slug, 404 fail-closed s'il "
        "n'est pas publie."
    ),
    ("get", "/public/salon/{param}/availability"): (
        "Creneaux disponibles d'un salon sur une plage de dates, calcules "
        "cote serveur depuis le planning de l'equipe."
    ),
    ("post", "/public/salon/{param}/appointments"): (
        "Prise de rendez-vous depuis la page publique. Le creneau est "
        "revalide cote serveur ; un creneau deja pris repond 422."
    ),
    ("post", "/public/salon/{param}/join"): (
        "Demande d'adhesion d'un visiteur a un salon (enregistrement de "
        "l'invitation, aucun e-mail n'est envoye)."
    ),
}


def load_parser():
    sys.path.insert(0, str(TOOLS_DIR))
    return importlib.import_module("check-openapi-route-coverage")


def spec_path(raw_path: str) -> str:
    for prefix in ("/v1/api/v1", "/api/v1", "/api", "/v1"):
        if raw_path.startswith(prefix):
            stripped = raw_path[len(prefix):]
            return stripped if stripped.startswith("/") else "/" + stripped
    return raw_path


def named_path(path: str, params: list[str]) -> str:
    """Remplace les `{param}` par le nom reel du parametre quand il est connu."""
    out = path
    for name in params:
        out = out.replace("{param}", "{" + name + "}", 1)
    return out


def tag_for(file: str, path: str) -> str:
    for module_file, tag, _ in MODULES:
        if file == module_file:
            return tag
    if path.startswith("/salon") or path.startswith("/public/salon"):
        return "Salon"
    if path.startswith("/retail"):
        return "Retail"
    if path.startswith("/inventory"):
        return "Inventory"
    if path.startswith("/restaurant"):
        return "Restaurant"
    return "Platform Admin"


def collect_routes(parser) -> dict[str, dict[str, dict]]:
    wanted = {f for f, _, _ in MODULES}
    out: dict[str, dict[str, dict]] = {}
    for route in parser.parse_routes():
        if route["file"] not in wanted:
            continue
        params = list(route.get("params") or [])
        path = named_path(spec_path(route["path"]), params)
        tag = tag_for(route["file"], path)
        entry = out.setdefault(tag, {}).setdefault(path, {"verbs": [], "params": params})
        if route["method"] not in entry["verbs"]:
            entry["verbs"].append(route["method"])
    return out


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--check", action="store_true")
    args = ap.parse_args()

    parser = load_parser()
    routes = collect_routes(parser)

    # Reutilise les helpers du script existant (rendu + insertion).
    sys.path.insert(0, str(REPO_ROOT / "scripts"))
    doc = importlib.import_module("doc_remaining_openapi")
    doc.DESCRIPTIONS.update(DESCRIPTIONS)

    text = OPENAPI_FILE.read_text(encoding="utf-8")
    ops = doc.existing_operations(text)

    blocks: dict[str, list[str]] = {}
    missing = 0
    for tag, paths in routes.items():
        for path, entry in sorted(paths.items()):
            key = doc.normalize_path(path)
            todo = [v for v in entry["verbs"] if (v, key) not in ops]
            if not todo:
                continue
            missing += len(todo)
            blocks[path] = [doc.render_operation(v, path, tag, entry["params"]) for v in sorted(todo)]

    print(f"operations manquantes : {missing}")
    if args.check:
        return 1 if missing else 0
    if not blocks:
        print("Rien a inserer.")
        return 0

    text = doc.insert_paths(text, blocks)
    text = doc.ensure_tags(text)
    OPENAPI_FILE.write_text(text, encoding="utf-8")
    print(f"{len(blocks)} chemins inseres")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
