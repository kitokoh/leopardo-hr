#!/usr/bin/env python3
"""Mesure la disponibilité des domaines des marques verticales (#10546).

## Le defaut que cet outil ferme

`docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md` declare un nom public par verticale
grand public, et `check-canonical-domains.sh` porte un registre de domaines avec
trois statuts (`live`, `target`, `deprecated`). Rien, entre les deux, ne dit si
le domaine de marque est **acquerable**. Une decision de renommage se prend donc
sur un nom dont personne ne sait s'il est libre — et `tablo.app` comme
`sejora.com` se sont revele pris apres coup (#10535).

## Ce qu'il fait

Pour chaque marque declaree, interroge le **registre RDAP** de son TLD et rend
un statut mesure, jamais devine :

  - `available`    : RDAP repond 404 sur le domaine ;
  - `registered`   : RDAP repond 200 avec un objet `domain` ;
  - `unknown`      : aucune reponse exploitable (reseau, TLD sans RDAP) — le
                     statut honnete, qui ne doit jamais etre lu comme « libre ».

## Ce qu'il ne fait PAS

Il n'achete rien et ne reserve rien. Une absence de DNS ne prouve RIEN : un
domaine parque sans zone A existe. Seul RDAP fait foi, et c'est pourquoi cet
outil n'interroge que RDAP.

## Controle de validite (obligatoire)

Un endpoint RDAP faux rend 404 pour TOUT, donc annonce « disponible » pour tout.
`--self-test` le prouve : chaque endpoint doit rendre `registered` sur un
domaine de controle connu (`google.app`, `google.africa`, `google.com`). Sans ce
controle, la mesure est un mensonge credible.

Usage :
    python3 dev-hub/tools/check-brand-domain-availability.py
    python3 dev-hub/tools/check-brand-domain-availability.py --json
    python3 dev-hub/tools/check-brand-domain-availability.py --self-test
"""
from __future__ import annotations

import argparse
import json
import sys
import urllib.error
import urllib.request

# Endpoint RDAP par TLD. Un endpoint qui n'est pas dans cette table n'est PAS
# devine : il rend `unknown`, parce qu'une URL RDAP inventee rend 404 pour tout
# et ferait passer chaque domaine pour libre.
RDAP_ENDPOINTS = {
    "com": "https://rdap.verisign.com/com/v1/domain/{}",
    "app": "https://pubapi.registry.google/rdap/domain/{}",
    "africa": "https://rdap.nic.africa/rdap/domain/{}",
}

# Domaines de controle : connus comme enregistres. Si l'un d'eux n'est pas vu
# `registered`, l'endpoint de son TLD est casse et toute sa colonne est fausse.
CONTROL_DOMAINS = {
    "com": "google.com",
    "app": "google.app",
    "africa": "google.africa",
}

# Nom public par verticale (source : docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md
# et front/web/src/modules/public-surfaces/copy/surfaces-copy.ts).
BRANDS = {
    "restaurant": "zawqa",
    "retail": "tijaroq",
    "hospitality": "rouvana",
    "trade": "daryli",
    "travel": "rihlo",
    "pharmacy": "pharmax",
    "vtc": "rimaya",
    "careers": "khedma",
}

TLDS = ("app", "com", "africa")
TIMEOUT = 15


def rdap_status(domain: str) -> str:
    """Statut RDAP mesure d'un domaine : available | registered | unknown."""
    tld = domain.rsplit(".", 1)[-1]
    endpoint = RDAP_ENDPOINTS.get(tld)
    if endpoint is None:
        return "unknown"
    try:
        with urllib.request.urlopen(endpoint.format(domain), timeout=TIMEOUT) as r:
            body = r.read(4096).decode("utf-8", "replace")
            return "registered" if '"objectClassName"' in body else "unknown"
    except urllib.error.HTTPError as e:
        if e.code == 404:
            return "available"
        return "unknown"
    except Exception:
        return "unknown"


def check_endpoints() -> list[str]:
    """Rend la liste des TLD dont l'endpoint RDAP est casse (controle)."""
    broken = []
    for tld, control in CONTROL_DOMAINS.items():
        if rdap_status(control) != "registered":
            broken.append(tld)
    return broken


def measure() -> dict:
    broken = check_endpoints()
    rows = {}
    for vertical, brand in BRANDS.items():
        rows[vertical] = {"brand": brand, "domains": {}}
        for tld in TLDS:
            domain = f"{brand}.{tld}"
            # Un TLD dont l'endpoint est casse rend `unknown` : on ne peut pas
            # affirmer « libre » sur une mesure qui n'a pas eu lieu.
            rows[vertical]["domains"][domain] = "unknown" if tld in broken else rdap_status(domain)
    return {"broken_tlds": broken, "rows": rows}


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--json", action="store_true")
    ap.add_argument("--self-test", action="store_true")
    args = ap.parse_args()

    if args.self_test:
        broken = check_endpoints()
        for tld in broken:
            print(f"ROUGE — endpoint RDAP casse pour .{tld}")
        if not broken:
            print(f"VERT — {len(CONTROL_DOMAINS)} endpoints RDAP valides "
                  f"({', '.join(CONTROL_DOMAINS.values())} vus `registered`)")
        return 1 if broken else 0

    data = measure()
    if args.json:
        print(json.dumps(data, indent=2, ensure_ascii=False))
        return 0

    if data["broken_tlds"]:
        print("ATTENTION — endpoints RDAP casses : "
              f"{', '.join('.' + t for t in data['broken_tlds'])} (colonne inutilisable)\n")
    header = f"{'Verticale':<13} {'Marque':<9} " + " ".join(f"{'.' + t:<11}" for t in TLDS)
    print(header)
    print("-" * len(header))
    for vertical, row in data["rows"].items():
        cells = []
        for tld in TLDS:
            status = row["domains"][f"{row['brand']}.{tld}"]
            cells.append(f"{status:<11}")
        print(f"{vertical:<13} {row['brand']:<9} " + " ".join(cells))
    return 0


if __name__ == "__main__":
    sys.exit(main())
