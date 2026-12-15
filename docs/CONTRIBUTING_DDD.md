# Guide de contribution — Architecture DDD Backend

## Règle principale

> **Tout nouveau code métier va dans `api/app/Modules/<NomDuModule>/`.**

⚠️ **`api/app/Http/Controllers/Api/V1/` et `api/app/Models/` sont entièrement supprimés** (bilan
PR #824 + phase 2, voir `api/ARCHITECTURE.md` section «Nettoyage complet») — pas de code legacy
à y éviter, ces dossiers n'existent plus du tout.

Dossiers encore en coexistence partielle — ne pas y ajouter de nouveau code :

| Dossier legacy | Remplacé par |
|---|---|
| ~~`api/app/Services/`~~ — répertoire **supprimé** (2026-08-11, #1728), ne rien y ajouter | `Modules/<Name>/Infrastructure/Services/` |
| `api/app/Exceptions/` (base `DomainException` partagée, encore étendue par des modules) | `Modules/<Name>/Domain/Exceptions/` |

## Modules existants (46 modules)

| Module | Domaine couvert |
|---|---|
| `Production` | Verticale production sur commande (BC-42) : ateliers, fournisseurs, profils producteurs, demandes de commande (canal collaborateur et espace grand public), ordres de production decoupes en taches affectees, besoins matiere et commandes fournisseur, controles qualite, liberation avec emission de `ProductionReleased` consomme par Delivery (#10050..#10060) |
| `Paiements` | Socle de paiement interne (BC-38) : wallets a solde derive du ledger, ledger en partie double immuable, transactions idempotentes, registre de fournisseurs administrable (type = code / instance = configuration), `ProviderResolver` par pays/devise/tenant, commissions, reconciliation, rail simulateur (#8680..#8694) |
| `Showcase` | Site vitrine public 1-clic du tenant (BC-27) : moteur de sections + thèmes, publication draft/published, consultation publique isolée 0 donnée interne (#6864/#6865) |
| `Pages` | Présence publique par établissement (BC PAGES) : agrégat `Page` lié à un `Site`, publication et vérification de propriété indépendantes, contrat de blocs extensible fourni par les BC verticaux (`core.*`, schéma strict, allowlist d'URL, renderer absent ⇒ omission avec télémétrie) (#8723/#8724) |
| `Catalog` | Catalogue produits B2B des tenants producteurs/fournisseurs (BC-28) : catégories, produits (prix indicatifs minor units + devise), publication, demandes de devis (#6879/#6880) |
| `Branding` | Enseigne (Brand) d'un tenant et surfaces publiques spécialisées par verticale (BC-41, mission multi-brand) : agrégat `Brand` (slug, identité, palette WCAG, domaine, statut), `SurfaceProfileRegistry` (11 profils verticaux + repli générique), résolution publique par slug, backfill idempotent, isolation tenant stricte |
| `Library` | Bibliothèque numérique publique et professionnelle (BC-40, mission Leopardo Library) : catalogue public (livres, guides, manuels, documents), fiche, lecteur, téléchargement à URL temporaire signée, signalement de contenu, gestion des ressources par un tenant (workflow éditorial brouillon → publié → archivé), isolation tenant stricte |
| `Communication` | Boîte mail connectée + IA (BC-29) : OAuth Gmail serveur, sync des fils, classification IA, relances et réponses assistées — squelette R0 (#7684/#7685), spec `MODULE_COMMUNICATION_EMAIL_IA.md` |
| `Absence` | Demandes de congés, soldes, approbations |
| `Attendance` | Pointage, ZKTeco, anomalies, géofencing |
| `Billing` | Abonnements, webhooks Stripe, facturation |
| `Cabinet` | Gestion documentaire, partage |
| `Cameras` | Surveillance, streaming |
| `CRM` | CRM client : consentements, segments, campagnes, canaux de communication (issues #5722/#5723/#5724/#5726) |
| `CRM` | CRM client tenant-scoped (V0 #5705→#5716, V1 #5717→#5731) — module DDD isolé du CRM commercial Platform/Marketing |
| `Connectors` | Intégrations externes (BC-14) : catalogue dynamique de connecteurs, connexions plateforme et tenant, validation de schéma, testeur de connexion, index d'intégration par module (CONNECT-001..006) |
| `Delivery` | Livraison générique multi-tenant : colis, tournées, livreurs, tracking, COD, contrats sources (DELIVERY-101..208, BC-26) |
| `EduManager` | Verticale scolaire BC-16 : inscriptions, classes, notes, frais, portail guardian, marketing admissions |
| `HealthManager` | Verticale santé BC-30 : services médicaux, praticiens, patients, rendez-vous, consultations, hospitalisations, facturation des soins |
| `HospitalityManager` | Verticale hôtellerie & locatif BC-32 : établissements, inventaire (types de chambres, unités), équipe par site, réservations guichet et en ligne, baux et loyers (HOSP-001..008, #7943→#7950) |
| `Restaurant` | Solutions restaurant publiques BC-25 (enquêtes) |
| `RestaurantManager` | Verticale restauration BC-25 : commandes, menus, livraisons, fidélité, promotions, kiosque |
| `Retail` | Module vendeur générique BC-17 : produits, catégories, publication (fondations #7672) |
| `Salon` | Verticale salon de coiffure BC-43 : prestations, coiffeurs, horaires, congés, rendez-vous, fiches clients, vitrine publique et espace client (SALON-001, #10239→#10242) |
| `Events` | Verticale événements BC-44 : événements, billetterie (types, commandes, billets, QR signé), check-in, invités/RSVP, budget, prestataires, checklist, page publique et vitrine `/evenements` (EVT-01→EVT-09, #10284→#10292) |
| `SearchIntelligence` | Growth & Search Intelligence BC-33 : SEO technique, SEA, AEO, GEO, contenu marketing, veille concurrentielle, connecteurs GSC/GA4/Ads (GSI-1..GSI-12, #8512→#8523) |
| `EdgeSync` | Synchronisation offline/mobile (structure spécialisée, hors squelette DDD standard) |
| `Events` | Verticale Evenements (BC-44) : catalogue d'evenements, types de billets, commandes et billets, invites, taches, lignes budgetaires, fournisseurs, check-ins — 9 tables sous RLS tenant, surfaces publique et back-office (#10284) |
| `Expense` | Notes de frais employés |
| `Fleet` | Véhicules, trajets, affectations |
| `FuelStation` | Verticale station-service — stations, pompes, cuves, compteurs, shifts, caisse, ventes (FUEL-001..008) |
| `Fundraising` | Verticale cagnottes solidaires BC-33 : liens publics de collecte, contributions carte Stripe / mobile money / manuel, webhooks idempotents, reversements au bénéficiaire (#8379) |
| `Geo` | Core géospatial transverse (BC-34) — PostGIS, distance, plus-proches (GEO-01..07) |
| `Growth` | Programme partenaires, référencement, payout |
| `HR` | Employés, départements, contrats, évaluations, formations |
| `Marketing` | Vitrine, leads, campagnes |
| `Notification` | Notifications in-app, dispatch FCM/APNs |
| `Onboarding` | Provisioning entreprise, QR onboarding |
| `Payroll` | Paie, bulletins, avances, loans |
| `Planning` | Planning, congés approbation side-manager |
| `Platform` | Super-admin plateforme, gestion tenants |
| `Recruitment` | Offres, candidats, entretiens |
| `RestaurantManager` | Verticale restauration (BC-25) : référentiel (branches/tables/produits), POS/caisse, commandes, réservations, stock & achats (COGS), livraison, fidélité, promotions, rapports |
| `RestaurantManager` | Verticale restaurant — livraison, fidélité, promotions, rapports, réservations, notifications (BC-25, RESTO-*) |
| `Restaurant` | Solution sectorielle restaurant : questionnaire de pré-qualification public, pack suggéré (manifest Core/Solutions) |
| `Accounting` | Comptabilité : plan comptable, grand livre, écritures, facturation, export FEC |
| `TravelAgency` | Verticale agences de voyages : référentiel pays/villes/gare/bureaux, manifest de solution activable par tenant (TRAVEL-101..108, 201..203) |
| `Vtc` | Verticale VTC/taxi (BC-35) : réservation de courses, dispatch au chauffeur disponible le plus proche via le core `geo`, tarification, suivi temps réel (VTC-01..07) |
| `VerinoxCommerce` | Comptes clients Verinox, adhésions et support authentifié, isolés des tenants employeurs Leopardo (BC-45) |
| `FarmOs` | Verticale agricole Farm OS (BC-37) : exploitations et parcelles, cycles culturaux et calendrier des travaux, travailleurs et équipes, intrants et stock, matériel, cheptel, récoltes et traçabilité, achats et ventes, coûts et rentabilité, tableau de bord d'exploitation — 13 outils activables par CAPACITÉS (`farm_capabilities`), module requis `rh` |
| `Trade` | Verticale International Trade OS (BC-36) : noyau commercial partagé import/export et B2B domestique — profils professionnels, catalogue et spécifications produits, demandes d'achat, RFQ multi-fournisseurs, offres commerciales, commandes, cotations transport, calcul de coût rendu, aide à la préparation documentaire, suivi des transactions (TRADE-001..011) |
| `Pharmacy` | Verticale officines de pharmacie (BC-30) : référentiel produits (DCI, formes, dosages), stock par lots/péremptions FEFO, achats fournisseurs, ventes comptoir, ordonnances et ordonnancier des produits contrôlés (PHARMA-001..007) |
| `Accounting` | Comptabilité : plan comptable, grand livre, écritures, facturation, export FEC |
| `Delivery` | Livraisons dernier-kilomètre : colis, tournées, livreurs, POD, tracking, COD, rapports (BC-26 DELIVERY) |

> Liste vivante — voir `docs/ARCHITECTURE_STATUS.md` section 1 pour l'état de complétude
> (Domain/Contracts/Application/Infra/Interfaces/Tests) de chaque module.

## Créer un nouveau module

```bash
cd api
php artisan make:module <NomPascalCase>
```

Le scaffolding génère automatiquement la structure DDD complète + routes + ServiceProvider.

## Structure d'un module

```
Modules/<Name>/
├── Application/
│   ├── Actions/        # Cas d'usage (une classe = une action métier)
│   ├── DTOs/           # Objets de transfert en entrée des Actions
│   ├── Queries/        # Requêtes lecture seule
│   └── Listeners/      # Listeners d'événements
├── Domain/
│   ├── Models/         # Entités Eloquent du domaine
│   ├── ValueObjects/   # Value Objects immutables
│   ├── Events/         # Événements du domaine
│   ├── Exceptions/     # Exceptions métier (étendent DomainException)
│   └── Enums/          # Enums du domaine
├── Infrastructure/
│   ├── Services/       # Implémentations des services
│   ├── Repositories/   # Requêtes DB complexes
│   └── Exports/        # Exports Excel/PDF
├── Interfaces/
│   └── Api/V1/
│       ├── Controllers/ # Controllers (injectent les Actions)
│       ├── Requests/    # Form Requests de validation
│       └── Resources/   # API Resources (transformation des sorties)
└── Providers/
    └── <Name>ServiceProvider.php
```

## Conventions de nommage

| Élément | Pattern | Exemple |
|---|---|---|
| **Action** | Verbe + Nom | `CreateEmployee`, `ApproveAbsence` |
| **DTO** | ActionName + DTO | `CreateEmployeeDTO`, `RequestAbsenceDTO` |
| **Exception** | Description + Exception | `InsufficientLeaveBalanceException` |
| **Controller** | Resource + Controller | `AbsenceController` |
| **Service** | Resource + Service | `AbsenceService`, `PayrollService` |

## Enregistrement d'un nouveau module

Après `php artisan make:module`, vérifier :

1. **`api/bootstrap/providers.php`** — ServiceProvider ajouté
2. **`api/routes/api.php`** — `require __DIR__.'/modules/<name>.php'` ajouté

## Coexistence legacy / nouveau

Les controllers (`app/Http/Controllers/Api/V1/`) et modèles (`app/Models/`) legacy ont déjà été
entièrement supprimés (PR #824 + phase 2) — toutes les routes pointent vers les modules DDD.
Ce qui reste en coexistence partielle aujourd'hui :
- ~~`app/Services/`~~ supprimé (2026-08-11, #1728) — aucun nouveau code dans ce répertoire
- `app/Exceptions/` (base `DomainException` partagée, encore étendue par certains modules)

Pour une nouvelle feature sur un domaine déjà migré : étendre le module DDD correspondant. Pour un
service historique encore référencé : vérifier s'il doit être migré vers
`Modules/<Name>/Infrastructure/Services/` avant d'y ajouter de la logique.
