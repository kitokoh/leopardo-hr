# Production — Spécification de la verticale fabrication sur commande (BC-42)

**Statut :** Tranche 1 implémentée (socle domaine, API, RBAC producteur, outil mobile) — extensions planifiées
**Bounded context :** BC-42 PRODUCTION
**Code solution :** `production` (feature flag `companies.features.production`, gate `module.production`)
**Issues :** #10050 (constat), #10051 à #10059
**Branche de travail :** `mission/bc42-production-commandes`

---

## 1. Objet

Le besoin d'origine est un **outil mobile permettant à un team de travailler** sur de la
fabrication sur commande :

> si un collaborateur se déclare producteur, il doit pouvoir gérer la production de ses
> différentes commandes ; si le produit n'est pas en stock, l'outil doit permettre à ses
> collaborateurs ayant accès de recevoir une commande venant de l'espace grand public, ou une
> commande initiée directement par un collaborateur ayant le droit de découper la production en
> faisant intervenir si besoin des fournisseurs et des employés pour des tâches données, jusqu'à
> la production, la validation de la qualité, et même la livraison et son suivi.

La verticale Production couvre la chaîne **commande → découpage → approvisionnement → production →
qualité → sortie de production**, et s'arrête volontairement à la **publication d'un fait**
consommé par Delivery (BC-26) pour la livraison et son suivi.

## 2. Ce qui n'existait pas avant cette mission

Vérifié dans le code, pas supposé :

| Recherche | Résultat avant la mission |
| :--- | :--- |
| `production_order`, `work_order`, `manufacturing`, `bill_of_material` dans `api/app` | aucune occurrence |
| Route contenant `production` dans `api/routes/modules/*.php` | aucune (hors `marketing/ai/suggest-production-brief`, sans rapport) |
| Entrée `production` dans `ModuleRegistry` | absente |
| Écran ou module `production` dans `front/mobile_expo` | absent |
| Référentiel fournisseur/matière réutilisable | absent (Pharmacy a ses achats, Retail son stock — aucun n'est un ordre de fabrication) |

Les verticales existantes (Restaurant, Retail, Pharmacy, Trade, Farm OS) gèrent des **produits
stockés** : elles savent vendre ce qu'elles ont. Aucune ne sait **fabriquer ce qu'elle n'a pas**,
découper une commande en tâches affectées, ni bloquer une sortie sur un contrôle qualité.

## 3. Périmètre implémenté (Tranche 1)

### 3.1 Domaine (`api/app/Modules/Production/Domain`)

| Élément | Rôle |
| :--- | :--- |
| `ProductionOrderRequest` | Demande de commande sur mesure, `source` = `public` ou `staff`, statut `received` → `converted` |
| `ProductionWorkOrder` | Ordre de production : référence `OF-…`, statut, avancement calculé, `materialsCovered()`, `hasPassedQualityCheck()` |
| `ProductionTask` | Tâche de la gamme : `kind` (preparation, transformation, finishing, inspection, packaging), `is_required`, `assigned_employee_id`, `isAssignedTo()` |
| `ProductionMaterialRequirement` | Besoin matière par ordre : requis / disponible / couvert / `shortfall()` |
| `ProductionMaterialOrder` + lignes | Bon de commande fournisseur, `idempotency_key` unique par tenant |
| `ProductionQualityCheck` | Contrôle qualité : `passed` / `failed` + motif de défaut |
| `ProductionProducerProfile` | Déclaration « je suis producteur », `declared_at`, révocable |
| `ProductionWorkshop`, `ProductionSupplier` | Référentiel propre au module (ateliers, fournisseurs) |
| `WorkOrderStatus` (enum) | `planned`, `awaiting_materials`, `in_progress`, `quality_pending`, `released`, `delivered`, `cancelled` |
| `ProductionStateMachine` | Seul endroit qui décide d'une transition ; `afterMaterialsCovered()` |
| `AvailabilityVerdict` | Verdict explicable : `available`, `make_to_order`, `make_to_order_awaiting_materials` + pénuries nommées |
| `ProductionReference` | Références non séquentielles (`OF-2026-XXXXXX`, `DR-…`, `BC-…`) |

### 3.2 Application (`Application/Actions`, `Application/Services`)

11 actions et 2 services, tous sans dépendance à un framework :

`CreateOrderRequestAction`, `CreateWorkOrderAction`, `StartWorkOrderAction`, `ReleaseWorkOrderAction`,
`AddTaskAction`, `AssignTaskAction`, `CompleteTaskAction`, `RecordQualityCheckAction`,
`CreateMaterialOrderAction`, `ReceiveMaterialOrderAction`, `DeclareProducerAction` ;
`ProductionAvailabilityService`, `MaterialRequirementPlanner`.

Deux ports isolent l'infrastructure :

- `TransactionRunner` — les actions ne nomment jamais `DB` (garde `check-layer-purity.sh`) ;
- `Shared\Contracts\Inventory\StockAvailabilityContract` — Production n'importe aucun modèle
  Retail (garde `check-module-isolation.sh`) ; l'implémentation
  (`RetailStockAvailabilityProvider`) vit dans Retail, propriétaire de la donnée.

### 3.3 API (`api/routes/modules/production.php`)

**Publique** (sans compte, `throttle:shop-public`, tenant résolu par slug, fail-closed) :

- `POST /v1/public/production/{slug}/order-requests`
- `GET  /v1/public/production/{slug}/order-requests/{reference}`

**Privée** (`auth:sanctum`, `tenant`, `module.production`) :

- `GET  /v1/production/availability`
- `POST /v1/production/order-requests`
- `POST /v1/production/order-requests/{id}/work-order`
- `GET  /v1/production/work-orders` · `GET /{id}`
- `POST /v1/production/work-orders/{id}/start` · `/release`
- `POST /v1/production/work-orders/{id}/tasks` · `/tasks/{task}/assign` · `/tasks/{task}/complete`
- `POST /v1/production/work-orders/{id}/quality-checks`
- `POST /v1/production/work-orders/{id}/material-orders` · `POST /material-orders/{id}/receive`
- `GET  /v1/production/producers/me` · `POST /v1/production/producers/me`

### 3.4 RBAC

- `ProductionWorkOrderPolicy` et `ProductionOrderRequestPolicy` vérifient la **fonction**
  (producteur actif) et le **périmètre d'atelier** via `EmployeeResourceAssignment`
  (`resource_type = production_workshop`, niveau `operate` minimum, `satisfies()`).
- Un producteur ne voit que les ordres de son atelier ; un employé non producteur reçoit 403.
- `api.manager` n'est **pas** appliqué au groupe : un producteur n'est pas un manager.

### 3.5 Outil mobile (`front/mobile_expo/leopardo_mobile_expo`)

- `src/api/production.ts` — 13 appels aux endpoints réels, champs recopiés des FormRequests.
- `src/screens/modules/ProductionScreen.tsx` — « Mes ordres » : avancement, matière incomplète
  signalée, tâches affectées avec bouton « Terminer », état « pas encore producteur » avec le
  geste de déclaration.
- Module `production` dans le catalogue mobile, la verticale, `MANAGER_MODULE_ROLES` et les types ;
  parité stricte avec `front/web-surfaces/web-tenant-showcase/src/lib/client-features.ts`.

### 3.6 Enregistrements

Manifest, `ModuleRegistry`, `config/feature-flags.php`, `Company::KNOWN_MODULES`, gate
`module.production`, provider, policies, registre BC-42, matrice de dépendances, route-owners,
`CODEOWNERS`, suite phpunit `Production`.

## 4. Règles métier non négociables

1. **Aucune sortie de production sans qualité conforme.** `release` refuse tant qu'un contrôle
   `passed` n'existe pas (`PRODUCTION_QUALITY_NOT_PASSED`).
2. **Aucune sortie sans tâches obligatoires terminées** (`PRODUCTION_REQUIRED_TASKS_INCOMPLETE`).
3. **Aucun démarrage sans matière couverte** (`PRODUCTION_MATERIALS_NOT_COVERED`).
4. **Un contrôle qualité en échec renvoie l'ordre en production**, il ne l'annule pas.
5. **Le canal public crée une demande, jamais un ordre de production** : le découpage reste un
   geste de collaborateur habilité.
6. **Idempotence** : réception d'un bon fournisseur et déclaration producteur sont rejouables sans
   doublon ; le bon fournisseur porte une `idempotency_key` unique par tenant.

## 5. Hors périmètre (assumé)

- Ordonnancement automatique d'atelier (le collaborateur ordonne les tâches).
- Référentiel de nomenclature par produit : la nomenclature est **déclarée** au découpage
  (`bill_of_materials`), pas déduite d'un catalogue — un référentiel vide aurait affiché
  « 0 matière » pour tout.
- Comptabilité analytique de production et coût de revient industriel.
- Gestion de parc machine et maintenance.
- La livraison elle-même : elle appartient à Delivery (BC-26). Production **émet**
  `ProductionReleased` à la sortie de production, mais **aucun consommateur n'existe encore
  côté Delivery** (`grep -rn ProductionReleased api/app/Modules/Delivery` ne renvoie rien).
  Le branchement Delivery → Production reste donc à faire : tant qu'il n'est pas écrit, la
  sortie de production ne crée aucune livraison, et le suivi de livraison décrit dans le
  besoin n'est pas couvert de bout en bout.

## 6. Vérification

| Contrôle | Commande | État |
| :--- | :--- | :--- |
| Tests du module | `php artisan test --testsuite Production` | 25 tests verts |
| Pureté des couches | `dev-hub/tools/check-layer-purity.sh api` | vert |
| Isolation des modules | `dev-hub/tools/check-module-isolation.sh api` | vert |
| Conventions d'actions | `dev-hub/tools/check-actions-convention.sh api` | vert |
| Registre BC | `dev-hub/tools/check-bounded-context-registry.sh .` | vert |
| Matrice de dépendances | `dev-hub/tools/check-bounded-context-dependencies.sh .` | vert |
| Route owners | `dev-hub/tools/check-route-owner-guard.sh .` | vert |
| Parité front | `dev-hub/tools/check-front-shared-parity.sh .` | vert |
| Typecheck mobile | `npx tsc --noEmit` (dans `leopardo_mobile_expo`) | vert |
