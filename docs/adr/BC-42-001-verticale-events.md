# ADR BC-44-001 — Verticale Événements : module DDD autonome et surface publique séparée

> Le chemin historique est conservé pour les liens existants. Événements est BC-44 et Production est BC-42.

- **Statut** : accepté
- **Date** : 2026-12-07
- **Périmètre** : `api/app/Modules/Events/**`, `api/routes/modules/events.php`,
  `api/database/migrations/tenant/*_events_*`,
  `front/dashboard/src/app/(dashboard)/evenements/**`,
  `front/web/src/app/evenements/**`, `shared/i18n/locales/*.json` (`eventsModule`)
- **Hors périmètre (intact)** : `Modules/Restaurant`, `Modules/Retail`,
  `Modules/Salon`, `Modules/Pages`, `Modules/Platform`
- **Branche** : `feat/events-vertical`
- **Documentation** : `docs/specifications/SOLUTION_EVENTS.md`

## Contexte

Le produit devait couvrir un besoin distinct des verticales existantes : un
organisateur gère des **rendez-vous datés et ponctuels** (mariage, concert,
conférence), pas un établissement permanent. Les verticales Restaurant, Retail
et Salon modélisent un lieu et un catalogue qui vivent dans la durée ; un
événement a un début, une fin, un quota de places et un contrôle d'accès à
l'entrée.

Trois options ont été examinées :

1. **Réutiliser `Modules/Retail`** en ajoutant un champ « date » sur le
   catalogue. Écarté : l'invariant « quota consommé à l'instant T » et le scan
   d'entrée n'ont aucun sens sur un catalogue de boutique ; on aurait pollué un
   agrégat sain avec des règles conditionnelles.
2. **Réutiliser `Modules/Pages`** pour la page publique. Écarté comme
   *propriétaire* du modèle : Pages rend des blocs, il ne doit pas connaître la
   billetterie. Mais Pages reste le socle de rendu si un tenant veut une page
   personnalisée.
3. **Créer une verticale `Events` autonome**, avec un module DDD propre et une
   surface publique séparée. **Retenu.**

## Décision

### 1. Un module DDD de plein droit

`Modules/Events` suit exactement la structure des autres verticales
(`Domain` / `Application` / `Infrastructure` / `Interfaces/Api`) et ne dépend
d'aucun autre module métier. Les dépendances vont dans un seul sens :
`Events → Core` (auth, tenant), jamais l'inverse.

Conséquence : une évolution de la billetterie ne peut pas casser Restaurant, et
un tenant qui n'a pas le flag `events` ne charge pas le module.

### 2. Deux surfaces, deux contrats

* **Espace organisateur** (`front/dashboard`) : authentifié, tenant, RBAC.
* **Surface publique** (`front/web` + routes `/api/v1/public/events*`) : sans
  auth, DTO strict, **404 uniforme**.

Le contrat public est délibérément pauvre : slug, titre, type, lieu, dates,
billetterie. Ni `id`, ni `company_id`, ni e-mail. Un DTO interne réutilisé tel
quel aurait fuité des identifiants — c'est exactement le défaut que la revue
de sécurité a relevé sur d'autres verticales.

### 3. Le 404 est une décision de sécurité

Brouillon, archivé, inconnu et tenant sans flag renvoient **le même** 404.
Distinguer ces cas (403 vs 404) permettrait d'énumérer les tenants existants et
l'état de leur publication. Le coût — un opérateur ne peut pas diagnostiquer un
lien mort depuis la réponse HTTP — est accepté et compensé par les logs
serveur.

### 4. La billetterie est un agrégat, pas une table

`EventOrder` porte l'idempotence (clé fournie par le client) et le contrôle de
quota dans une transaction. Sans cela, deux achats simultanés sur la dernière
place produisent une survente — le pire défaut possible pour un événement payant.

### 5. La vitrine est SSR et indexable

`/evenements` et `/evenements/{slug}` sont rendus côté serveur, avec
métadonnées dynamiques et JSON-LD `schema.org/Event`. Un annuaire en
client-only aurait été invisible pour les moteurs et pour les assistants IA,
alors que la découverte d'un événement passe précisément par là.

Le sitemap interroge l'annuaire **sous budget (15 s, best-effort)** : une API
lente ampute le sitemap au lieu de faire échouer le build Next (règle #9357).

## Conséquences

### Ce qui devient plus facile

* Ajouter un type d'événement = une valeur d'enum + une clé i18n ; aucune autre
  verticale n'est touchée.
* Le contrat public peut évoluer sans casser le dashboard (deux ressources
  distinctes).
* Un test de contrat HTTP suffit à verrouiller les 9 contrôleurs
  (`EventsControllerContractTest`), ce qui rend le ratchet Arch vert.

### Ce qui devient plus coûteux

* **Duplication assumée** : `front/web/src/lib/events-public-api.ts` recopie le
  pattern de `restaurants-public-api.ts` au lieu de l'abstraire. Assumé : deux
  fichiers de ~200 lignes valent mieux qu'une abstraction prématurée à trois
  verticales.
* **Deux chemins pour un même événement** : le dashboard et la vitrine lisent
  des ressources différentes. Toute évolution du modèle doit être répercutée
  dans `PublicEventResource` — oubli silencieux possible (champ absent de la
  page publique, sans erreur).
* **Pas de paiement en ligne** dans ce périmètre : la commande est enregistrée,
  le règlement reste manuel (`markPaid`). C'est un choix explicite, pas une
  dette cachée ; la page publique ne prétend jamais qu'un paiement a eu lieu.

## Alternatives non retenues

| Alternative | Raison du rejet |
|---|---|
| Réutiliser Retail avec un champ date | Invariants incompatibles (quota, scan, idempotence) |
| Faire porter le modèle par Pages | Couplage rendu ↔ billetterie |
| Annuaire client-only | Invisible pour le SEO et les assistants IA |
| 403 pour distinguer brouillon/archivé | Permet d'énumérer tenants et états |
