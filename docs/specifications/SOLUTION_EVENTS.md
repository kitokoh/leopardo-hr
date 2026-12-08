# Spécification — SOLUTION_EVENTS (verticale Événements)

- **Statut** : livré (EVT-01 → EVT-09)
- **Date** : 2026-12-07
- **Épic** : #10283
- **ADR** : [`docs/adr/BC-42-001-verticale-events.md`](../adr/BC-42-001-verticale-events.md)
- **Périmètre** : `api/app/Modules/Events/**`, `api/routes/modules/events.php`,
  `api/database/migrations/tenant/*_events_*`, `front/web-surfaces/web-tenant-dashboard/src/app/(dashboard)/evenements/**`,
  `front/web-surfaces/web-tenant-showcase/src/app/evenements/**`, `front/web-surfaces/web-tenant-showcase/src/lib/events-public-api.ts`,
  `shared/i18n/locales/{fr,en,ar,tr}.json` (bloc `eventsModule`)

## 1. Objectif

Permettre à un organisateur (entreprise, salle, agence) de piloter de bout en
bout un événement : création, billetterie ou invitation, contrôle d'accès à
l'entrée, budget/prestataires/checklist, et une page publique partageable qui
sert de vitrine et de point de vente.

Cas d'usage couverts : mariage, cérémonie, concert, conférence, festival,
événement d'entreprise, événement sportif, autre.

## 2. Modèle de domaine

Module DDD `Modules/Events`, isolé comme les autres verticales
(`Interfaces/Api` → `Application` → `Domain` ← `Infrastructure`).

| Agrégat / entité | Invariants protégés |
|---|---|
| `Event` | `slug` unique par tenant ; un événement `published` a toujours un `starts_at` ; `archived` est terminal |
| `EventTicketType` | `price_minor >= 0` ; `min_per_order <= max_per_order` ; `quota` jamais négatif |
| `EventOrder` | idempotent par `idempotency_key` ; total = somme des lignes ; jamais plus de billets que le quota restant |
| `EventTicket` | `code` QR signé, unique ; un ticket `checked_in` ne se re-scanne pas |
| `EventGuest` | `seats >= 1` ; RSVP ∈ {pending, accepted, declined, maybe} |
| `EventTask` | `due_at` optionnel ; une tâche en retard est calculée, jamais stockée |
| `EventBudgetLine` | `planned_minor >= 0`, `actual_minor >= 0` |
| `EventVendor` | statut ∈ {prospect, confirmed, declined} |

### Invariants vérifiés par test

| Invariant | Test |
|---|---|
| Pas de survente sous concurrence | `tests/Feature/Events/EventsInvariantsTest.php` |
| Idempotence de la commande | idem |
| Double scan refusé | idem |
| Code de billet forgé refusé (signature) | idem |
| Scan sur un autre événement refusé | idem |
| 404 uniforme (brouillon / archivé / inconnu / tenant sans flag) | `tests/Feature/Events/PublicEventSurfaceTest.php` |
| Contrat HTTP des 9 contrôleurs | `tests/Feature/Events/EventsControllerContractTest.php` |

## 3. Contrats publics

Toutes les routes sont préfixées `/api/v1`. Les routes tenant exigent
`auth:sanctum` + `tenant` + `module.events` ; les écritures ajoutent
`api.manager`.

### Routes organisateur (authentifiées)

| Méthode | Route | Rôle |
|---|---|---|
| GET/POST | `/events` | Lister / créer |
| GET/PATCH/DELETE | `/events/{event}` | Détail / modifier / supprimer |
| POST | `/events/{event}/publish` · `/unpublish` · `/archive` | Cycle de vie |
| GET/POST | `/events/{event}/ticket-types` | Billetterie |
| GET/POST | `/events/{event}/orders` | Commandes |
| POST | `/events/{event}/check-ins` | Scan d'entrée |
| GET/POST | `/events/{event}/guests` | Invités / RSVP |
| GET/POST | `/events/{event}/tasks` | Checklist |
| GET/POST | `/events/{event}/budget-lines` | Budget |
| GET/POST | `/events/{event}/vendors` | Prestataires |

### Routes publiques (sans auth, DTO strict)

| Méthode | Route | Réponse |
|---|---|---|
| GET | `/public/events` | Annuaire des événements **publiés** (filtres `search`, `type`, `city`, `limit`) |
| GET | `/public/events/{slug}` | Profil public + types de billets |
| GET | `/public/events/{slug}/orders/{reference}` | Suivi de commande par référence |
| POST | `/public/events/{slug}/orders` | Achat sans compte |
| GET/POST | `/public/events/{slug}/rsvp` | Réponse à une invitation |

**Aucune donnée interne** ne sort par ces routes : ni `id`, ni `company_id`,
ni e-mail d'acheteur. Le slug est la seule clé publique.

Un événement brouillon, archivé, inconnu ou appartenant à un tenant sans le
flag `events` renvoie **404 uniforme** — la page publique ne peut pas
distinguer ces cas, donc aucune énumération de tenants n'est possible.

## 4. Cycle de vie

```
draft ──publish──> published ──archive──> archived (terminal)
   ^                   │
   └────unpublish──────┘
```

* **Publication** : rend l'événement visible dans `/public/events` et sur
  `/evenements/{slug}`. Le lien public est copiable depuis le dashboard
  (`eventsModule.copyLink`).
* **Archivage** : la page publique repasse en 404, les données sont conservées
  (obligations comptables) mais plus servies.
* **Suppression en fin d'événement** (EVT-04) : `DELETE /events/{event}`
  supprime l'agrégat ; les commandes et billets suivent en cascade contrôlée.

## 5. Surfaces

| Surface | Emplacement | Nature |
|---|---|---|
| Espace organisateur | `front/web-surfaces/web-tenant-dashboard/src/app/(dashboard)/evenements/**` | Hub, liste, détail (onglets : vue d'ensemble, billetterie, commandes, invités, budget, prestataires, checklist, check-in) |
| Vitrine publique | `front/web-surfaces/web-tenant-showcase/src/app/evenements/page.tsx` | Annuaire SSR indexable |
| Fiche publique | `front/web-surfaces/web-tenant-showcase/src/app/evenements/[slug]/page.tsx` | SSR + JSON-LD `schema.org/Event` |
| Accès public (données) | `front/web-surfaces/web-tenant-showcase/src/lib/events-public-api.ts` | Fetch serveur, 404 fail-closed, cache 60 s |
| Sitemap | `front/web-surfaces/web-tenant-showcase/src/app/sitemap.ts` | `/evenements` + fiches, sous budget 15 s |

## 6. i18n

Toutes les chaînes d'interface vivent dans `shared/i18n/locales/*.json`, bloc
`eventsModule`, décliné en **fr / en / ar / tr** avec de vraies traductions
(pas de copie du français — leçon #10071). `front/web-surfaces/web-tenant-showcase` consomme le catalogue
via `t(locale, 'eventsModule.…')` après `node shared/i18n/sync/sync-web.js`.

Aucun littéral français n'est codé en dur dans une réponse d'API exposée.

## 7. Hors périmètre

* Paiement en ligne réel : la commande publique est enregistrée, le règlement
  se fait selon le moyen de paiement du tenant (`markPaid` côté organisateur).
* Application mobile dédiée : la verticale est servie par le web et le
  dashboard ; `leopardo_core` ne porte pas d'écran Événements.
