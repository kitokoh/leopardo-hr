#!/usr/bin/env python3
"""Insere le contrat OpenAPI des routes EVENTS dans api/openapi.yaml (#10291).

La garde `check-openapi-route-coverage.py` (issue #1473) refuse toute nouvelle
route non documentee : l'allowlist est vide par principe. Ce script ajoute les
operations manquantes, idempotent (ne reecrit pas un chemin deja present).
"""
from __future__ import annotations

import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parents[1]
SPEC = ROOT / "api" / "openapi.yaml"

TAG = "Events"

# (method, path, operationId, summary, secured, params, requestBody, responses)
OPS: list[dict] = []


def op(method, path, oid, summary, secured=True, params=None, body=None, responses=None):
    OPS.append(
        {
            "method": method,
            "path": path,
            "oid": oid,
            "summary": summary,
            "secured": secured,
            "params": params or [],
            "body": body,
            "responses": responses or ["200"],
        }
    )


EVENT_ID = ("event", "integer", "Identifiant de l'evenement.")

# ── Public ────────────────────────────────────────────────────────────────
op("get", "/v1/public/events", "api_public_events_index",
   "Annuaire public des evenements publies", secured=False,
   params=[("search", "string"), ("type", "string"), ("city", "string"), ("limit", "integer")])
op("get", "/v1/public/events/{slug}", "api_public_events_show",
   "Page publique d'un evenement", secured=False,
   params=[("slug", "string", "Slug public de l'evenement.")])
op("post", "/v1/public/events/{slug}/orders", "api_public_events_order",
   "Commander des billets (public)", secured=False,
   params=[("slug", "string", "Slug public de l'evenement.")],
   body="PublicEventOrderRequest", responses=["201", "404", "422"])
op("get", "/v1/public/events/{slug}/orders/{reference}", "api_public_events_order_show",
   "Suivre une commande par sa reference", secured=False,
   params=[("slug", "string", "Slug public de l'evenement."),
           ("reference", "string", "Reference publique de la commande.")],
   responses=["200", "404"])
op("post", "/v1/public/events/{slug}/rsvp/{token}", "api_public_events_rsvp",
   "Repondre a une invitation (jeton opaque)", secured=False,
   params=[("slug", "string", "Slug public de l'evenement."),
           ("token", "string", "Jeton d'invitation opaque.")],
   body="PublicEventRsvpRequest", responses=["200", "404", "422"])

# ── Gestion tenant ────────────────────────────────────────────────────────
op("get", "/v1/events", "api_events_index", "Lister les evenements du tenant",
   params=[("upcoming", "boolean"), ("status", "string"), ("per_page", "integer")])
op("post", "/v1/events", "api_events_store", "Creer un evenement",
   body="StoreEventRequest", responses=["201", "422"])
op("get", "/v1/events/{event}", "api_events_show", "Detail d'un evenement",
   params=[EVENT_ID], responses=["200", "404"])
op("patch", "/v1/events/{event}", "api_events_update", "Modifier un evenement",
   params=[EVENT_ID], body="UpdateEventRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}", "api_events_destroy", "Supprimer un evenement",
   params=[EVENT_ID], responses=["204", "404", "409"])
op("post", "/v1/events/{event}/publish", "api_events_publish",
   "Publier un evenement (cree la page publique)", params=[EVENT_ID], responses=["200", "404", "409"])
op("post", "/v1/events/{event}/unpublish", "api_events_unpublish",
   "Depublier un evenement (retire la page publique)", params=[EVENT_ID], responses=["200", "404", "409"])
op("post", "/v1/events/{event}/archive", "api_events_archive",
   "Archiver un evenement (fin d'evenement)", params=[EVENT_ID], responses=["200", "404", "409"])
op("get", "/v1/events/{event}/stats", "api_events_stats",
   "Tableau de bord de l'organisateur", params=[EVENT_ID], responses=["200", "404"])

op("get", "/v1/events/{event}/ticket-types", "api_events_ticket_types_index",
   "Lister les types de billets", params=[EVENT_ID], responses=["200", "404"])
op("post", "/v1/events/{event}/ticket-types", "api_events_ticket_types_store",
   "Creer un type de billet", params=[EVENT_ID], body="StoreTicketTypeRequest",
   responses=["201", "404", "422"])
op("patch", "/v1/events/{event}/ticket-types/{ticketType}", "api_events_ticket_types_update",
   "Modifier un type de billet",
   params=[EVENT_ID, ("ticketType", "integer", "Identifiant du type de billet.")],
   body="UpdateTicketTypeRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}/ticket-types/{ticketType}", "api_events_ticket_types_destroy",
   "Supprimer un type de billet",
   params=[EVENT_ID, ("ticketType", "integer", "Identifiant du type de billet.")],
   responses=["204", "404", "409"])

op("get", "/v1/events/{event}/orders", "api_events_orders_index",
   "Lister les commandes", params=[EVENT_ID, ("per_page", "integer")], responses=["200", "404"])
op("post", "/v1/events/{event}/orders", "api_events_orders_store",
   "Enregistrer une commande (guichet)", params=[EVENT_ID], body="StoreOrderRequest",
   responses=["201", "404", "422"])
op("post", "/v1/events/{event}/orders/{order}/mark-paid", "api_events_orders_mark_paid",
   "Marquer une commande payee",
   params=[EVENT_ID, ("order", "integer", "Identifiant de la commande.")],
   responses=["200", "404", "409"])
op("post", "/v1/events/{event}/orders/{order}/cancel", "api_events_orders_cancel",
   "Annuler une commande",
   params=[EVENT_ID, ("order", "integer", "Identifiant de la commande.")],
   responses=["200", "404", "409"])
op("get", "/v1/events/{event}/tickets", "api_events_tickets_index",
   "Lister les billets emis", params=[EVENT_ID], responses=["200", "404"])

op("post", "/v1/events/{event}/check-ins", "api_events_check_ins_store",
   "Valider un billet a l'entree", params=[EVENT_ID], body="StoreCheckInRequest",
   responses=["200", "404", "422"])
op("get", "/v1/events/{event}/check-ins", "api_events_check_ins_index",
   "Journal de presence", params=[EVENT_ID], responses=["200", "404"])

op("get", "/v1/events/{event}/guests", "api_events_guests_index",
   "Lister les invites", params=[EVENT_ID], responses=["200", "404"])
op("post", "/v1/events/{event}/guests", "api_events_guests_store",
   "Ajouter un invite", params=[EVENT_ID], body="StoreGuestRequest",
   responses=["201", "404", "422"])
op("post", "/v1/events/{event}/guests/import", "api_events_guests_import",
   "Importer une liste d'invites", params=[EVENT_ID], body="ImportGuestsRequest",
   responses=["200", "404", "422"])
op("patch", "/v1/events/{event}/guests/{guest}", "api_events_guests_update",
   "Modifier un invite",
   params=[EVENT_ID, ("guest", "integer", "Identifiant de l'invite.")],
   body="UpdateGuestRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}/guests/{guest}", "api_events_guests_destroy",
   "Supprimer un invite",
   params=[EVENT_ID, ("guest", "integer", "Identifiant de l'invite.")],
   responses=["204", "404"])

op("get", "/v1/events/{event}/tasks", "api_events_tasks_index",
   "Lister la checklist de production", params=[EVENT_ID], responses=["200", "404"])
op("post", "/v1/events/{event}/tasks", "api_events_tasks_store",
   "Ajouter une tache", params=[EVENT_ID], body="StoreTaskRequest",
   responses=["201", "404", "422"])
op("patch", "/v1/events/{event}/tasks/{task}", "api_events_tasks_update",
   "Modifier une tache",
   params=[EVENT_ID, ("task", "integer", "Identifiant de la tache.")],
   body="UpdateTaskRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}/tasks/{task}", "api_events_tasks_destroy",
   "Supprimer une tache",
   params=[EVENT_ID, ("task", "integer", "Identifiant de la tache.")],
   responses=["204", "404"])

op("get", "/v1/events/{event}/budget-lines", "api_events_budget_index",
   "Lister les lignes de budget", params=[EVENT_ID], responses=["200", "404"])
op("post", "/v1/events/{event}/budget-lines", "api_events_budget_store",
   "Ajouter une ligne de budget", params=[EVENT_ID], body="StoreBudgetLineRequest",
   responses=["201", "404", "422"])
op("patch", "/v1/events/{event}/budget-lines/{budgetLine}", "api_events_budget_update",
   "Modifier une ligne de budget",
   params=[EVENT_ID, ("budgetLine", "integer", "Identifiant de la ligne de budget.")],
   body="UpdateBudgetLineRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}/budget-lines/{budgetLine}", "api_events_budget_destroy",
   "Supprimer une ligne de budget",
   params=[EVENT_ID, ("budgetLine", "integer", "Identifiant de la ligne de budget.")],
   responses=["204", "404"])

op("get", "/v1/events/{event}/vendors", "api_events_vendors_index",
   "Lister les prestataires", params=[EVENT_ID], responses=["200", "404"])
op("post", "/v1/events/{event}/vendors", "api_events_vendors_store",
   "Ajouter un prestataire", params=[EVENT_ID], body="StoreVendorRequest",
   responses=["201", "404", "422"])
op("patch", "/v1/events/{event}/vendors/{vendor}", "api_events_vendors_update",
   "Modifier un prestataire",
   params=[EVENT_ID, ("vendor", "integer", "Identifiant du prestataire.")],
   body="UpdateVendorRequest", responses=["200", "404", "422"])
op("delete", "/v1/events/{event}/vendors/{vendor}", "api_events_vendors_destroy",
   "Supprimer un prestataire",
   params=[EVENT_ID, ("vendor", "integer", "Identifiant du prestataire.")],
   responses=["204", "404"])


def render() -> str:
    lines: list[str] = []
    # Un chemin YAML ne peut apparaitre qu'UNE fois : on regroupe les methodes
    # (GET + POST sur /v1/events, etc.) sous la meme cle.
    grouped: dict[str, list[dict]] = {}
    for o in OPS:
        grouped.setdefault(o["path"], []).append(o)

    for path, ops in grouped.items():
        lines.append(f"  {path}:")
        for o in ops:
            lines.append(f"    {o['method']}:")
            lines.append(f"      operationId: {o['oid']}")
            lines.append("      tags:")
            lines.append(f"      - {TAG}")
            lines.append(f"      summary: {o['summary']}")
            if o["secured"]:
                lines.append("      security:")
                lines.append("      - BearerAuth: []")
            else:
                lines.append("      security: []")
            if o["params"]:
                lines.append("      parameters:")
                for p in o["params"]:
                    name, typ = p[0], p[1]
                    desc = p[2] if len(p) > 2 else None
                    lines.append(f"      - name: {name}")
                    lines.append("        in: path" if name in ("event", "slug", "reference", "token",
                                                              "ticketType", "order", "guest", "task",
                                                              "budgetLine", "vendor") else "        in: query")
                    if name in ("event", "slug", "reference", "token", "ticketType", "order", "guest",
                                "task", "budgetLine", "vendor"):
                        lines.append("        required: true")
                    if desc:
                        lines.append(f"        description: {desc}")
                    lines.append("        schema:")
                    lines.append(f"          type: {typ}")
            if o["body"]:
                lines.append("      requestBody:")
                lines.append("        required: true")
                lines.append("        content:")
                lines.append("          application/json:")
                lines.append("            schema:")
                lines.append(f"              $ref: '#/components/schemas/{o['body']}'")
            lines.append("      responses:")
            for code in o["responses"]:
                if code == "200":
                    lines.append("        '200':")
                    lines.append("          description: Succes")
                elif code == "201":
                    lines.append("        '201':")
                    lines.append("          description: Cree")
                elif code == "204":
                    lines.append("        '204':")
                    lines.append("          description: Supprime")
                elif code == "404":
                    lines.append("        '404':")
                    lines.append("          description: Introuvable (404 uniforme sur la surface publique)")
                elif code == "409":
                    lines.append("        '409':")
                    lines.append("          description: Conflit metier (etat incompatible)")
                elif code == "422":
                    lines.append("        '422':")
                    lines.append("          $ref: '#/components/responses/Validation422'")
    return "\n".join(lines) + "\n"


def main() -> None:
    text = SPEC.read_text(encoding="utf-8")
    if "/v1/events:" in text:
        print("EVENTS_OPENAPI_ALREADY_PRESENT")
        return

    block = render()
    marker = "\ncomponents:\n"
    idx = text.index(marker)
    text = text[:idx] + "\n" + block + text[idx:]
    SPEC.write_text(text, encoding="utf-8")
    print(f"EVENTS_OPENAPI_INSERTED ({len(OPS)} operations)")


if __name__ == "__main__":
    main()
