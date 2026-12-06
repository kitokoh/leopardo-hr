# Serveur MCP Leopardo

Serveur [Model Context Protocol](https://modelcontextprotocol.io) exposant les
outils de l'assistant Leopardo à des clients externes (IDE, CLI, agents).

Implémente l'**option 3 « pont hybride »** de l'ADR
[`0019-mcp-external-exposure-deferred.md`](../../docs/architecture/adr/0019-mcp-external-exposure-deferred.md)
et la phase 2 de
[`SOLUTION_COMMAND_ASSISTANT_MCP.md`](../../docs/specifications/SOLUTION_COMMAND_ASSISTANT_MCP.md) §12.

## Principe

Le serveur MCP **ne duplique rien** :

- il ne connaît **aucun nom d'outil en dur** — il lit le manifeste
  `manifest/tools.json`, produit par `php artisan ai:tools:manifest` depuis
  `AIToolDefinitionRegistry` (contrat A3, BC-23) ;
- il **n'accède jamais à la base** — il appelle l'API REST `/api/v1` et laisse
  Laravel rester le seul point d'autorisation (tenant → RBAC → Policy du BC →
  confirmation `PendingAction`).

```
client MCP ──stdio/HTTP──▶ leopardo-mcp ──HTTPS Bearer──▶ API Laravel /api/v1
                                │
                                └── manifest/tools.json (généré, versionné)
```

## Installation

```bash
cd dev-hub/mcp-server
npm ci
npm run build
```

## Configuration

| Variable | Option CLI | Rôle |
|---|---|---|
| `LEOPARDO_API_URL` | `--api-url` | URL de base de l'API (ex. `https://api.example.com`) |
| `LEOPARDO_API_TOKEN` | `--token` | Jeton Sanctum de l'utilisateur appelant |
| — | `--transport` | `stdio` (défaut) ou `http` |
| — | `--port` / `--host` | Écoute HTTP (défaut `8787` / `127.0.0.1`) |
| — | `--manifest` | Chemin du manifeste (défaut `manifest/tools.json`) |
| — | `--max-body-bytes` | Taille maximale du corps HTTP (défaut 1 Mio) |
| — | `--allowed-origins` | Origines autorisées, séparées par des virgules |

Le jeton n'est **jamais** committé : il est fourni par l'environnement.

## Lancement

```bash
# stdio — clients locaux (IDE, CLI)
LEOPARDO_API_URL=https://api.example.com LEOPARDO_API_TOKEN=... node dist/index.js

# Streamable HTTP — clients distants
LEOPARDO_API_URL=https://api.example.com LEOPARDO_API_TOKEN=... \
  node dist/index.js --transport http --port 8787
# POST /mcp  ·  GET /healthz
```

## Exemple de configuration client

```json
{
  "mcpServers": {
    "leopardo": {
      "command": "node",
      "args": ["/chemin/vers/dev-hub/mcp-server/dist/index.js"],
      "env": {
        "LEOPARDO_API_URL": "https://api.example.com",
        "LEOPARDO_API_TOKEN": "…"
      }
    }
  }
}
```

## Surface exposée

- **Outils** (`tools/list`) : les `AIToolDefinition` du manifeste A3 **et** les
  outils CRUD générés depuis `api/openapi.yaml` (issue #9746) — 341 outils au
  total aujourd'hui (9 A3 + 332 générés).
- **Ressources** (`resources/list`) :
  - `leopardo://tools/catalog` — le manifeste complet ;
  - `leopardo://tools/{name}/schema` — schémas d'entrée/sortie d'un outil.

### Métadonnées d'outil (issue #10352)

Chaque outil publié porte, en plus de `name`/`description`/`inputSchema` :

- **`annotations`** — `readOnlyHint` (vrai ssi `sensitivity === "read"`),
  `destructiveHint` (vrai pour un `DELETE`), `idempotentHint` (vrai pour
  `GET`/`PUT`/`DELETE`), `openWorldHint: false` (surface fermée) ;
- **`outputSchema`** — quand le manifeste A3 le déclare ;
- **`title`** — nom lisible dérivé du nom d'outil.

Un agent peut ainsi savoir qu'un outil est destructif **sans** interpréter son
nom, et lire un résultat typé.

### Pagination (issue #10354)

`tools/list` est **paginé** (50 outils par page) : la réponse porte un
`nextCursor` à suivre jusqu'à épuisement. Sans pagination, les 341 schémas
saturaient le contexte de l'agent. Le serveur déclare aussi des `instructions`
(initialisation) qui rappellent la règle de sensibilité et la pagination.

### Résultats et erreurs (issue #10353)

Un succès renvoie le texte JSON **et** `structuredContent` (l'objet typé). Une
erreur porte un **code stable** en tête du message — `[TOOL_UNKNOWN]`,
`[TOOL_NOT_MAPPED]`, `[TOOL_NOT_CONFIRMABLE]`, `[MISSING_PATH_PARAM]`,
`[API_ERROR]`, `[NETWORK_ERROR]` — pour qu'un agent décide de réessayer ou
d'alerter sans re-parser un texte libre.

### Les deux sources d'outils

| Source | Fichier | Produit par |
|---|---|---|
| Contrat A3 | `manifest/tools.json` | `php artisan ai:tools:manifest` |
| Surface CRUD | `manifest/openapi-tools.json` | `python3 dev-hub/tools/generate-mcp-openapi-tools.py` |

**Le contrat A3 gagne toujours** en cas de collision de nom : un outil déclaré
par un BC propriétaire porte une sémantique métier que le générateur ne peut pas
déduire d'un verbe HTTP.

Le générateur n'expose pas les ~1 950 opérations de la spec : il filtre par
allowlist de tags (RH/plateforme + verticales Travel, Restaurant, FuelStation et
Retail — #9751, #10405), par verbe
CRUD (les endpoints d'action — `/approve`,
`/lock`, `/confirm`… — restent sur `PendingAction`) et exclut `/public/*` et
`/webhooks/*`.

## Tests

| Commande | Portée |
|---|---|
| `npm test` | suite unitaire + transports (aucun accès réseau) |
| `npm run test:integration` | **bout-en-bout** contre une instance Laravel réelle (#10404) |

Le test d'intégration ne mocke pas `fetch` : il appelle `POST /api/v1/ai/actions/propose`
sur l'instance décrite par `MCP_IT_BASE_URL` / `MCP_IT_TOKEN` (voir
`scripts/it-up.sh`, qui démarre l'API de test, migre, seed et imprime les
variables). Il est ignoré quand ces variables sont absentes, donc `npm test`
reste vert hors ligne ; en CI, la commande est documentée ci-dessus.

> 📘 Guide complet (configuration, branchement IDE, dépannage) :
> [`docs/GUIDES/GUIDE_SERVEUR_MCP.md`](../../docs/GUIDES/GUIDE_SERVEUR_MCP.md).

## Sécurité — règle de sensibilité

La sensibilité est **déclarée par le BC propriétaire**, jamais décidée par le
serveur MCP :

| `sensitivity` | Comportement du serveur MCP |
|---|---|
| `read` | exécution directe (Laravel applique RBAC + Policy) |
| `write` / `send` (outil A3) | **proposition** : `POST /api/v1/ai/actions/propose` crée une action en attente et renvoie son `pending_action_id` — jamais d'exécution directe (issue #10351) |
| `write` + `route.action: true` | **proposition** : idem, pour les endpoints d'action générés (issue #9753) |
| `write` généré sans handler | **refus** `[TOOL_NOT_CONFIRMABLE]` : aucun pending fantôme (fail-closed) |

Un outil déclaré sans route REST mappée est refusé (fail-closed), de même
qu'une réponse `403` de l'API.

### Outils A3 write/send (issue #10351)

`absence_decision`, `shift_assign` et `notify_team` ont un handler de
confirmation côté API (`config('ai.write_tools')` + `WriteActionRunner`). Le
serveur les **propose** donc au lieu de les refuser : `tools/call` appelle
`POST /api/v1/ai/actions/propose` et renvoie le `pending_action_id` à confirmer
par un humain. Auparavant, ils étaient refusés sec avec un message qui invitait
à confirmer une action jamais proposée.

### Outils d'action (issue #9753)

Les endpoints d'action (`/approve`, `/publish`, `/rotate`…) sont générés avec
`--include-actions` et portent `route.action: true`. `tools/call` les route vers
`POST /api/v1/ai/actions/propose` : Laravel applique le RBAC, vérifie que
l'outil a un handler de confirmation, stocke l'action en attente et renvoie son
identifiant. **Aucun effet métier** tant qu'un humain n'a pas confirmé.

Le serveur MCP n'a aucun accès base : c'est cet endpoint qui fait le pont avec
`PendingActionStore`, sans dupliquer la logique de stockage.

## Régénérer le manifeste

Après tout ajout/modification d'`AIToolDefinition` :

```bash
cd api
php artisan ai:tools:manifest --output=../dev-hub/mcp-server/manifest/tools.json
```

Après toute modification de `api/openapi.yaml` :

```bash
python3 dev-hub/tools/generate-mcp-openapi-tools.py --include-actions
```

`--include-actions` est requis : le manifeste versionné inclut les outils
d'action (issue #9753), et la garde CI compare avec la même option.

Les gardes CI `dev-hub/tools/check-mcp-manifest-drift.sh` et
`dev-hub/tools/check-mcp-openapi-tools-drift.sh` (job *Hygiene Guards*) échouent
si un manifeste versionné diverge de sa source.

## Tests

```bash
npm run typecheck
npm test
```

La suite inclut un test d'**intégration** du transport Streamable HTTP
(`src/transports/http.integration.test.ts`, issue #9747) : vrai serveur sur port
éphémère, handshake, `tools/list`, `tools/call`, `/healthz`, 404 ; un test de
**durcissement** HTTP (`src/transports/http.hardening.test.ts`, issue #10355) :
limite de corps, `Origin`, `405` ; et un test des **métadonnées et de la
pagination** (`src/server.test.ts`, issues #10352 et #10354).
