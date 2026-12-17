# Cartographie historique des Bounded Contexts

> Cet audit historique est conservé pour ses constats datés. Pour les 44 contextes actuels, voir le [tableau vérifié](#7-vérification-des-api-par-domaine-métier-2026-12-12) en section 7. Farm OS a depuis été fusionné ([PR #8572](https://github.com/kitokoh/leopardo-hr/pull/8572)) et reste classé en cours dans le registre.

**Dépôt :** `kitokoh/leopardo-hr`
**Date de l'audit :** 2026-10-20
**Périmètre :** les 37 entrées du registre canonique `dev-hub/governance/bounded-context-registry.json`
**Nature :** audit constaté (état du code au commit `5bdd2b146` de `main`), pas un plan théorique.

> Ce document répond à deux questions : **ce qui est déjà fait**, et **ce qui reste à faire**.
> Il ne remplace pas `BOUNDED-CONTEXT-REGISTRY-AGENT-PLAN.md` (qui définit les responsabilités)
> ni `BOUNDED-CONTEXT-DEEP-MATURITY-BACKLOG.md` (qui définit les 12 dimensions de profondeur D1–D12) :
> il mesure l'écart entre ces référentiels et le code réellement présent.

---

## 1. Ce qu'est un bounded context dans ce projet

Un BC est une **frontière métier et technique** : il possède son vocabulaire, ses modèles, ses migrations
Laravel, ses routes, ses Policies, ses événements et son propriétaire. L'architecture reste un
**modular monolith Laravel dans un monorepo**, pas des microservices.

Concrètement, un BC se matérialise par :

| Artefact | Emplacement |
|---|---|
| Code métier | `api/app/Modules/<Nom>` ou `api/app/Core/<Nom>` |
| Routes | `api/routes/modules/*.php` |
| Migrations | `api/database/migrations/{public,tenant}` |
| Événements | `App\Modules\<Nom>\Domain\Events` |
| Tests | `api/tests/{Unit,Feature}/Modules/<Nom>` |
| Propriété | lignes `CODEOWNERS` |

**Le registre est une autorité machine-readable**, pas une documentation libre : il est contrôlé en CI.

---

## 2. État du référentiel de gouvernance

| Contrôle | Commande | Résultat constaté |
|---|---|---|
| Cohérence registre (structure, dépendances, chemins, CODEOWNERS, routes, migrations) | `bash dev-hub/tools/check-bounded-context-registry.sh .` | ✅ **vert** — 37 BCs |
| Matrice de dépendances inter-contextes | `bash dev-hub/tools/check-bounded-context-dependencies.sh .` | ✅ **vert** — 145 arêtes autorisées, 0 import hors contrat |
| Parité docs / architecture | `bash dev-hub/tools/check-architecture-docs-parity.sh .` | ✅ **vert** — 37 modules ×4, 0 fantôme |
| Domaines canoniques | `bash dev-hub/tools/check-canonical-domains.sh .` | ✅ **vert** |
| Catalogue d'événements (**garde CI réelle**) | `python3 dev-hub/tools/check-event-catalogue.py .` | ✅ **vert** — 27 événements synchronisés |

**Conclusion référentiel : sain.** Les 5 chemins déclarés `planned` et absents (`Modules/Documents`,
`Modules/Reporting`, deux répertoires front `restaurant`, un front `hospitality`) le sont **légitimement** :
la garde n'exige l'existence que des chemins `active`.

> ⚠️ Note d'exploitation : `dev-hub/tools/check-event-catalogue.sh` est **obsolète** (il valide un
> `event-catalogue.yaml` legacy et remonte 24 faux positifs). La CI (`architecture-check.yml`) exécute
> le `.py`. Il ne faut donc pas se fier au `.sh` pour juger l'état du catalogue.

---

## 3. Cartographie des 37 BC

**Règle de statut appliquée** (mesurable, reproductible) :

- **`fait`** — code livré **et** au moins 1 test sous `api/tests` **et** au moins 1 événement au catalogue.
- **`partiel`** — code livré, mais une preuve manque (tests absents, ou événement non catalogué).
- **`manquant`** — aucun code : le BC n'existe qu'à l'état planifié.

Colonnes : `PHP` = fichiers `.php` du ou des modules ; `U/F` = tests unitaires / fonctionnels ;
`Rt` = fichiers de routes déclarés ; `Év` = événements au catalogue possédés par ce BC.

| BC | Nom | Prio | Statut constaté | PHP | U/F | Rt | Év |
|---|---|---|---:|---:|---:|---:|---:|
| BC-01 | PLATFORM | P0 | `partiel` | 133 | 1/36 | 0 | 0 |
| BC-02 | TENANT | P0 | `partiel` | 17 | 0/0 | 0 | 1 |
| BC-03 | IDENTITY | P0 | `partiel` | 83 | 0/0 | 2 | 0 |
| BC-04 | HR | P1 | `fait` | 107 | 4/25 | 3 | 5 |
| BC-05 | WORKFORCE | P1 | `fait` | 192 | 8/47 | 3 | 3 |
| BC-06 | LEAVE | P1 | `partiel` | 6 | 0/0 | 1 | 3 |
| BC-07 | PAYROLL | P0 | `fait` | 160 | 5/65 | 1 | 4 |
| BC-08 | ACCOUNTING | P0 | `partiel` | 131 | 0/45 | 1 | 0 |
| BC-09 | EXPENSE | P2 | `partiel` | 10 | 0/3 | 1 | 0 |
| BC-10 | RECRUITMENT | P2 | `partiel` | 29 | 0/0 | 0 | 1 |
| BC-11 | CRM | P1 | `fait` | 215 | 2/30 | 1 | 1 |
| BC-12 | GROWTH | P1 | `fait` | 94 | 0/30 | 2 | 1 |
| BC-13 | COMMS | P0 | `partiel` | 55 | 0/4 | 0 | 0 |
| BC-14 | INTEGRATION | P0 | `partiel` | 19 | 0/0 | 1 | 0 |
| BC-15 | FUEL | P0 | `fait` | 183 | 1/10 | 0 | 1 |
| BC-16 | EDU | P1 | `partiel` | 174 | 0/41 | 1 | 0 |
| BC-17 | RETAIL | P3 | `fait` | 87 | 0/9 | 0 | 1 |
| BC-18 | FIELD | P2 | `partiel` | 33 | 1/2 | 0 | 0 |
| BC-19 | DEVICE | P1 | `partiel` | 56 | 3/11 | 1 | 0 |
| BC-20 | DOCUMENTS | P1 | `partiel` | 22 | 0/5 | 1 | 0 |
| BC-21 | BILLING | P2 | `fait` | 62 | 0/21 | 1 | 2 |
| BC-22 | ANALYTICS | P1 | `manquant` | 0 | 0/0 | 0 | 0 |
| BC-23 | AI | P2 | `partiel` | 79 | 0/0 | 0 | 0 |
| BC-24 | TRAVEL | P1 | `partiel` | 390 | 0/0 | 1 | 0 |
| BC-25 | RESTAURANT | P1 | `fait` | 406 | 2/75 | 2 | 1 |
| BC-26 | DELIVERY | P1 | `fait` | 71 | 3/19 | 1 | 1 |
| BC-27 | SHOWCASE | P1 | `partiel` | 43 | 1/7 | 0 | 0 |
| BC-28 | CATALOG | P0 | `fait` | 38 | 1/10 | 0 | 2 |
| BC-29 | COMMUNICATION | P1 | `partiel` | 66 | 0/7 | 1 | 0 |
| BC-30 | PHARMACY | P1 | `partiel` | 67 | 0/7 | 1 | 0 |
| BC-31 | HEALTH | P1 | `partiel` | 103 | 0/8 | 1 | 0 |
| BC-32 | HOSPITALITY | P1 | `partiel` | 54 | 0/0 | 1 | 0 |
| BC-33 | FUNDRAISING | P1 | `partiel` | 61 | 1/8 | 1 | 0 |
| BC-34 | GEO | P1 | `partiel` | 19 | 5/7 | 1 | 0 |
| BC-35 | VTC | P1 | `partiel` | 75 | 3/13 | 1 | 0 |
| BC-36 | TRADE | P1 | `partiel` | 80 | 6/6 | 1 | 0 |
| BC-38 | PAIEMENTS | P1 | `partiel` | 41 | 0/3 | 1 | 0 |

### Synthèse chiffrée

| Indicateur | Valeur |
|---|---|
| BC au registre | **37** (numérotation BC-01 → BC-38, **BC-37 absent sur `main`**) |
| BC `fait` | **11** (BC-04, 05, 07, 11, 12, 15, 17, 21, 25, 26, 28) |
| BC `partiel` | **25** |
| BC `manquant` | **1** (BC-22 ANALYTICS) |
| BC ayant au moins un événement catalogué | **13 / 37** |
| Modules métier sur disque couverts par le registre | **37 / 37 — 100 %** |
| Arêtes de dépendance autorisées contrôlées | **145**, 0 violation |
| Rapports de maturité présents sur disque | **34** dans `docs/architecture/maturity/` |

---

## 4. Écarts constatés

### É1 — BC-37 Farm OS livré mais **non mergé** (écart principal)

Le contexte agricole **BC-37 Farm OS** existe intégralement sur la branche `bc/bc-37-farm-os`
(38 commits, **171 fichiers, +24 264 lignes**), avec PR **#8572** ouverte, mais **absent du registre sur `main`**.
Cela explique la numérotation à trou : `… BC-36, BC-38` sans BC-37.

Contenu de la branche :
- module complet `api/app/Modules/FarmOs` (élevage, récoltes, intrants, matériel, finance, offline, assistant)
- contrat OpenAPI des routes `/farm/*`, 47 routes
- **13 fichiers de tests** (Feature + Unit), dont isolation multi-tenant et concurrence de stock
- déclaration BC-37 dans `bounded-context-registry.json` et `bounded-context-dependencies.json`
- dossier de conception Phase 10 (`docs/mission-farm-os/`, TAD, TRD, AppFlow, UIX, schéma, plan)
- `docs/GESTION_PROJET/REGISTRE_SCENARIOS_TESTS.md` mis à jour

**C'est la seule fonctionnalité métier livrée qui n'atteint pas `main`.**

### É2 — Catalogue d'événements : sain, mais couverture inégale

La garde est verte (27 événements). En revanche **24 BC ne possèdent aucun événement de domaine**,
dont des BC structurants : BC-01 PLATFORM, BC-03 IDENTITY, BC-08 ACCOUNTING, BC-13 COMMS, BC-14 INTEGRATION.
C'est un écart de maturité (dimension **D1 — Domaine**), pas une violation CI.

### É3 — Incohérence de propriétaire dans le catalogue

L'entrée `CRM` est déclarée propriétaire `BC-17 CRM`, alors que **BC-17 = RETAIL** et **CRM = BC-11**
dans le registre. Le libellé du catalogue contredit le registre canonique.

### É4 — Index de maturité périmé

`docs/architecture/BOUNDED-DEPTH-ISSUES-INDEX.json` déclare **26 issues**, dont seulement **5** au statut
`audited`. Or **34 rapports de maturité** existent dans `docs/architecture/maturity/`.
L'index ne reflète donc pas l'état réel, et **12 BC n'y figurent pas du tout**
(BC-27 → BC-36, BC-38). Un lecteur de l'index sous-estime massivement le travail réalisé.

### É5 — Issues dupliquées Farm OS

Les issues **#8549 → #8559** (10 issues, **ouvertes**) dupliquent **#8560 → #8570** (**fermées**), qui
portent les mêmes titres T0.1 → T5.1. Le travail correspondant est déjà implémenté sur la branche BC-37.
Elles créent un faux reste-à-faire.

### É6 — BC-22 ANALYTICS inexistant

`api/app/Modules/Reporting` n'existe pas. Seul chemin `planned` parmi les BC P1 sans aucun code.
Tous les indicateurs et read models dépendent encore des BC producteurs.

---

## 5. Ce qui reste à faire — par priorité

| # | Action | Nature | Priorité | Réf. |
|---|---|---|---|---|
| 1 | Merger la PR **#8572** (BC-37 Farm OS) une fois les checks requis verts, puis supprimer la branche | Livraison | **P0** | É1 |
| 2 | Resynchroniser `BOUNDED-DEPTH-ISSUES-INDEX.json` avec les 34 rapports sur disque et couvrir les 12 BC manquants | Gouvernance | **P1** | É4 |
| 3 | Fermer les issues dupliquées #8549–#8559 en renvoyant vers #8560–#8570 | Hygiène | **P1** | É5 |
| 4 | Corriger le propriétaire `CRM` du catalogue (`BC-17` → `BC-11`) | Gouvernance | **P2** | É3 |
| 5 | Doter les BC P0/P1 sans événement d'un vocabulaire d'événements (BC-01, 03, 08, 13, 14) | Domaine (D1) | **P2** | É2 |
| 6 | Créer BC-22 ANALYTICS (`Modules/Reporting`) | Implémentation | **P3** | É6 |
| 7 | Retirer ou réaligner `check-event-catalogue.sh` sur le `.py` | Outillage | **P3** | §2 |

---

## 6. Méthode de reproduction

```bash
# 1. Référentiel
bash dev-hub/tools/check-bounded-context-registry.sh .
bash dev-hub/tools/check-bounded-context-dependencies.sh .
bash dev-hub/tools/check-architecture-docs-parity.sh .

# 2. Catalogue d'événements (garde CI réelle)
python3 dev-hub/tools/check-event-catalogue.py .

# 3. Mesure du code et des tests par BC
python3 - <<'PY'
import json, os
reg = json.load(open('dev-hub/governance/bounded-context-registry.json'))
for bc in reg['bounded_contexts']:
    mods = [os.path.basename(p['path']) for p in bc['paths']
            if p['path'].startswith('api/app/Modules/')]
    php = sum(1 for m in mods for r, _, fs in os.walk(f'api/app/Modules/{m}')
              for f in fs if f.endswith('.php'))
    print(bc['code'], bc['name'], len(bc['paths']), php,
          len(bc['routes']), len(bc['events']))
PY
```

**Limite de mesure assumée :** le décompte de tests est fait par correspondance de répertoire
(`api/tests/{Unit,Feature}/Modules/<Nom>`). Un BC dont les tests sont nommés hors de cette convention
apparaît à 0 alors qu'il peut être couvert — c'est notamment à vérifier pour **BC-24 TRAVEL**
(390 fichiers PHP, 0 test détecté dans `TravelAgency`, alors qu'un audit dédié existe).

---

## 7. Vérification des API par domaine métier (2026-12-12)

Mise à jour du 12 décembre 2026 : le registre est passé de 37 à **44 domaines**. La cartographie
des sections 3 à 5 reste la mesure d'octobre ; cette section porte la vérification de décembre,
domaine par domaine, établie à partir du registre canonique et du code de référence.

Inventaire établi le 12 décembre 2026 à partir du [registre canonique](../../dev-hub/governance/bounded-context-registry.json) et du [code GitHub fusionné](https://github.com/kitokoh/leopardo-hr/commit/6bad761db7a1b91fbdc758aa3abddc65c070b177), commit de fusion de la PR [#10528](https://github.com/kitokoh/leopardo-hr/pull/10528).

### Preuves et périmètre

- Les gardes structurelles du registre et des dépendances ont passé sur le [commit de référence](https://github.com/kitokoh/leopardo-hr/actions/runs/48937411866/job/150514122898).
- Sur `c7ba6f731f`, l’étape **Verify write replay, roles and tenant isolation** a exécuté **120 tests et 583 assertions, sans échec ni test ignoré**. Le JUnit couvre les frontières d’architecture, le pointage, le rejeu, les rôles et la MFA, la séparation client/équipe Salon, les portefeuilles de deux entreprises, les politiques RLS sous un rôle non privilégié, la restauration du contexte tenant et la commande publique restaurant. [Job GitHub](https://github.com/kitokoh/leopardo-hr/actions/runs/48963660113/job/150598536623) · [JUnit GitHub](https://github.com/kitokoh/leopardo-hr/actions/runs/48963660113/artifacts/16612695387).
- Sur le commit de fusion `6bad761db7a1b91fbdc758aa3abddc65c070b177`, le job **Backend (PHP 8.4 + PostgreSQL 16 + Redis 7)** a réussi. [Job GitHub](https://github.com/kitokoh/leopardo-hr/actions/runs/49167135964/job/153852770466). Le workflow post-fusion global n’était pas entièrement vert : **Composer Audit** a signalé deux avis Symfony le 16 décembre (CVE-2026-149619 et CVE-2026-149621). La mise à jour du verrou Composer a été fusionnée par la PR [#10577](https://github.com/kitokoh/leopardo-hr/pull/10577), commit `9e4010e38254f3ca01649a0fee4d29834d25a98d` ; son audit Composer et son backend complet passent (44 min 08 s). Le run de couverture post-fusion `49167135982` a expiré à 90 min 17 s sans verdict ; le plafond mesuré est corrigé dans la PR [#10584](https://github.com/kitokoh/leopardo-hr/pull/10584), fusionné au commit `3411c11b7df0aa8dc1f4d354e93027eb715fb803`. La mesure post-fusion sur le main final `9e4010e38254f3ca01649a0fee4d29834d25a98d` est en cours dans le [run GitHub #49975785778](https://github.com/kitokoh/leopardo-hr/actions/runs/49975785778). Aucun résultat de couverture ne peut encore être déclaré.
- Le lint, la compilation et la recette Playwright de l’administration ont réussi sur `c7ba6f731f`. [Run Web Admin](https://github.com/kitokoh/leopardo-hr/actions/runs/48963660158). Les lignes « Inventaire du code » correspondent à une preuve de présence de code, de routes ou de contrats.
- Les contrôles ciblés couvrent les permissions d’administration, la MFA, la séparation entre clientèle et équipe Salon, les portefeuilles de deux entreprises et la commande publique restaurant. Ils ne couvrent pas toutes les opérations exposées par les 44 domaines.
- Le rejeu du pointage intervient après les autorisations du contrôleur. Sa clé inclut l’entreprise résolue, l’identité active, le jeton et l’empreinte de la requête. PostgreSQL enregistre la réservation, l’écriture et son résultat dans la même transaction. La garantie transactionnelle porte sur les écritures utilisant cette connexion PostgreSQL.
- Un rapport historique indexé décrit le périmètre de l’audit passé. Les **26 contextes avec un rapport indexé** incluent Analytics, dont le module est planifié. Le registre compte **42 domaines actifs, Farm OS en cours et Analytics planifié**.

### Tableau des 44 domaines

| Domaine | Objectif | Réalisation dans le dépôt | Preuve observée ou test ciblé |
|---|---|---|---|
| BC-01 PLATFORM | Gérer entreprises, plans, administrateurs, provisioning et fonctions globales. | **Actif**. Administration, provisioning et permissions plateforme câblés. Matrice de refus complète par rôle à confirmer. | Rapport indexé. `PlatformPermissionMatrixDeploymentTest / LastAdministratorAndPlatformMfaTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Platform) · [#5859](https://github.com/kitokoh/leopardo-hr/issues/5859) |
| BC-02 TENANT | Isoler les entreprises et gérer leur contexte actif. | **Actif**. TenantManager et scopes présents. La suite ciblée exerce l’isolation du rejeu, des portefeuilles Paiements et des rendez-vous Salon. Elle inclut aussi les tests RLS sous un rôle dédié. Le rôle et les politiques réellement employés en production restent à contrôler. | Rapport indexé. `IdempotencyMiddlewareTest / PaymentCrossTenantIsolationTest / SalonApiTest / RlsTenantIsolationTest / RlsSensitiveTablesLot6Test / TenantManagerStandardizationTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Core/Tenant) |
| BC-03 IDENTITY | Gérer comptes, sessions, rôles, invitations et permissions. | **Actif**. Gardes et permissions distinctes. La suite ciblée exerce les rôles plateforme et la séparation client/équipe Salon. | Rapport indexé. `LastAdministratorAndPlatformMfaTest / PlatformPermissionMatrixDeploymentTest / SalonApiTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Core/Auth) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/sso.php) · [#5861](https://github.com/kitokoh/leopardo-hr/issues/5861) |
| BC-04 HR | Gérer dossiers employés, contrats, départements et documents. | **Actif**. Routes RH et dossiers employés présents. Validation métier et droits fins par type de document à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/HR) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/hr_app.php) |
| BC-05 WORKFORCE | Planifier le travail et gérer présences, horaires et affectations. | **Actif**. Planning, pointage et suivi disponibles. Le pointage d’entrée, de sortie et géolocalisé appelle le rejeu après autorisation. Le test HTTP dédié vérifie l’entrée, le résultat unique et le refus après suspension. L’état hors ligne dépend du canal. | Rapport indexé. `CheckInTest` / `IdempotencyMiddlewareTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Attendance) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/planning.php) |
| BC-06 LEAVE | Gérer congés, soldes, justificatifs et approbations. | **Actif**. Surface de congés présente. Le registre rattache le modèle métier à Planning, ce qui demande une preuve croisée avec BC-05. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Absence) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/absence.php) |
| BC-07 PAYROLL | Calculer, valider et exporter la paie. | **Actif**. Moteur, exports et tests présents. Conformité et exécution complète à vérifier par pays. | Rapport indexé. Isolation RLS des tables de paie et contrôle de la permission d’audit, dans le JUnit cité. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Payroll) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/payroll_engine.php) |
| BC-08 ACCOUNTING | Tenir les comptes, journaux, exercices, rapprochements et états financiers. | **Actif**. Module et routes comptables présents. Clôture, exports réglementaires et rapprochement réel à confirmer par marché. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Accounting) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/accounting.php) |
| BC-09 EXPENSE | Gérer dépenses, avances, prêts et remboursements. | **Actif**. Routes et tests de flux d’écritures présents. Chaîne d’approbation et remboursement effectif à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Expense) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/expense.php) |
| BC-10 RECRUITMENT | Gérer recrutement interne et candidatures publiques. | **Actif**. Routes ATS de publication, candidature et suivi présentes. Fonctionnement des agrégateurs dépendant des configurations. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Recruitment) |
| BC-11 CRM | Gérer comptes, contacts, prospects et opportunités du tenant. | **Actif**. API CRM et tests d’isolation présents. Droits par objet et canaux d’import à vérifier au-delà de l’échantillon. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/CRM) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/crm.php) |
| BC-12 GROWTH | Segmenter, communiquer et suivre les campagnes de croissance. | **Actif**. Module marketing et routes présents. Consentement et délivrabilité à vérifier de bout en bout. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Marketing) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/marketing.php) |
| BC-13 COMMS | Gérer notifications, préférences et délivrabilité multicanal. | **Actif**. Infrastructure de notifications et webhooks présents. Disponibilité de chaque canal dépendante des connecteurs. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Notification) |
| BC-14 INTEGRATION | Gérer connecteurs, files, webhooks et échanges entre systèmes. | **Actif**. Connecteurs plateforme et tenant présents. Reprise, rejouabilité et garanties des prestataires à vérifier. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Jobs) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/integrations.php) · [#9845](https://github.com/kitokoh/leopardo-hr/issues/9845) |
| BC-15 FUEL | Exploiter une station-service et suivre compteurs, ventes et dépôts. | **Actif**. Module station et tests présents. Exploitation terrain et remontée de bout en bout à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/FuelStation) |
| BC-16 EDU | Gérer écoles, classes, élèves, présences, notes et admissions. | **Actif**. API de gestion présente. Parcours parent et validation par rôle à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/EduManager) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/edu_manager.php) |
| BC-17 RETAIL | Gérer magasins, caisse, stocks et commandes en ligne. | **Actif**. Caisse et commande publique avec suivi sont câblées. Synchronisation POS et paiements réels à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Retail) · [#7672](https://github.com/kitokoh/leopardo-hr/issues/7672) |
| BC-18 FIELD | Gérer flotte, interventions, équipements et maintenance. | **Actif**. Module Fleet présent. Couverture du périmètre terrain générique et disponibilité hors ligne à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Fleet) |
| BC-19 DEVICE | Gérer kiosques, caméras, biométrie et synchronisation edge. | **Actif**. Modules Cameras et EdgeSync présents. Parc matériel, reprise réseau et autorisations sensibles à vérifier. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Cameras) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/cameras.php) |
| BC-20 DOCUMENTS | Protéger documents, pièces, signatures et rétention. | **Actif**. Cabinet et documents implémentés. Couverture antivirus, rétention et export à vérifier par flux. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Cabinet) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/cabinet.php) |
| BC-21 BILLING | Gérer plans, abonnements et facturation de la plateforme. | **Actif**. API de facturation présente. Recouvrement et rapprochement avec les prestataires à vérifier. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Billing) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/billing.php) |
| BC-22 ANALYTICS | Fournir un domaine analytique transversal avec indicateurs et exports. | **Planifié**. Domaine planifié, répertoire Reporting absent sur le SHA. Des indicateurs locaux existent dans d’autres domaines. | Rapport indexé. Inventaire du code. Aucun module PHP |
| BC-23 AI | Fournir OCR, assistance et outils IA traçables. | **Actif**. Socle et endpoints IA présents. Permissions par outil, protections des données et consommation réelle à vérifier. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/AI) · [#9739](https://github.com/kitokoh/leopardo-hr/issues/9739) |
| BC-24 TRAVEL | Gérer voyages, réservations, billets, paiements et partenaires. | **Actif**. Gestion agence et parcours public de réservation présents. Paiement effectif et intégrations à vérifier par marché. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/TravelAgency) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/travelagency.php) |
| BC-25 RESTAURANT | Gérer restauration, stocks, caisse, commandes, tables et réservations. | **Actif**. Gestion et commande publique par slug présentes, avec tests ciblés. Paiement réel et robustesse opérationnelle à vérifier. | Rapport indexé. `RestaurantPublicSlugOrderTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/RestaurantManager) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/restaurantmanager.php) · [#9959](https://github.com/kitokoh/leopardo-hr/issues/9959) |
| BC-26 DELIVERY | Piloter la livraison, le suivi, la preuve et les encaissements. | **Actif**. API livraison présente. Couverture intégrale des sources de commandes et règlement réel à confirmer. | Rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Delivery) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/delivery.php) |
| BC-27 SHOWCASE | Publier une vitrine d’entreprise avec sections, thèmes et contact. | **Actif**. Code vitrine et tests présents. Frontières avec Pages et Branding à clarifier selon le canal. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Showcase) |
| BC-28 CATALOG | Publier un catalogue B2B et capter les demandes de devis. | **Actif**. Catalogue et demandes commerciales présents. Une demande publique de contact ne prouve pas un devis structuré de bout en bout. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Catalog) · [#6884](https://github.com/kitokoh/leopardo-hr/issues/6884) |
| BC-29 COMMUNICATION | Connecter la messagerie et assister la gestion des e-mails. | **Actif**. API Communication présente. OAuth Gmail, reprise de synchronisation et automatisation réelle à confirmer. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Communication) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/communication.php) |
| BC-30 PHARMACY | Gérer officine, stocks par lot, ventes et ordonnances. | **Actif**. Gestion pharmacie et fiche publique présentes. Le registre client laisse le contact universel indisponible. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Pharmacy) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/pharmacy.php) |
| BC-31 HEALTH | Gérer patients, praticiens, consultations et facturation des soins. | **Actif**. API HealthManager présente. Droits sur dossiers médicaux et chaîne praticien-patient à vérifier. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/HealthManager) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/health_manager.php) |
| BC-32 HOSPITALITY | Gérer hébergements, disponibilités, réservations et locatif. | **Actif**. Gestion et réservation publique avec suivi câblées. Paiements et annulations réelles à vérifier par configuration. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/HospitalityManager) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/hospitality_manager.php) · [#7951](https://github.com/kitokoh/leopardo-hr/issues/7951) |
| BC-33 FUNDRAISING | Gérer cagnottes, contributions et reversements. | **Actif**. Routes et tests de collecte présents. Encaissement et reversement réel restent dépendants du rail et du marché. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Fundraising) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/fundraising.php) |
| BC-34 GEO | Fournir les capacités géospatiales communes. | **Actif**. API et tests géospatiaux présents. Equivalence, charge et résultats en production à mesurer par configuration. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Geo) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/geo.php) |
| BC-35 VTC | Gérer devis, réservations de courses et dispatch VTC. | **Actif**. Parcours public câblé jusqu’au suivi. Dispatch réel, précision des localisations et paiement à vérifier. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Vtc) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/vtc.php) · [#8423](https://github.com/kitokoh/leopardo-hr/issues/8423) |
| BC-36 TRADE | Gérer contreparties, achats, ventes et opérations B2B. | **Actif**. Routes et tests pour contreparties, RFQ, commandes et expéditions. Devis public structuré absent du registre de parcours mobile. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Trade) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/trade.php) · [#9780](https://github.com/kitokoh/leopardo-hr/issues/9780) |
| BC-37 FARM OS | Gérer parcelles, cultures, intrants, élevage et récoltes. | **En cours**. Code, routes et tests d’isolation livrés. Le registre le garde en cours et la maturité terrain reste à établir. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/FarmOs) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/farm_os.php) |
| BC-38 PAIEMENTS | Fournir portefeuille, ledger, fournisseurs et rapprochement. | **Actif**. Surfaces plateforme et tenant présentes. Correctif de concurrence fusionné. Rail réel à confirmer par marché. | Sans rapport indexé. `PaymentCrossTenantIsolationTest / PlatformPermissionMatrixDeploymentTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Paiements) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/paiements.php) · [#8682](https://github.com/kitokoh/leopardo-hr/issues/8682) |
| BC-39 PAGES | Publier des pages et blocs de contenu pour les établissements. | **Actif**. Routes publiques chargées à part et tests Pages présents. Chaîne de publication et domaines personnalisés à vérifier en conditions réelles. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Pages) |
| BC-40 LIBRARY | Gérer catalogue éditorial, lecture et accès aux contenus. | **Actif**. Routes privées et publiques présentes. Licence, achat et abonnement à valider en conditions réelles. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Library) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/library.php) · [#9261](https://github.com/kitokoh/leopardo-hr/issues/9261) |
| BC-41 BRANDING | Gérer marques et surfaces publiques spécialisées. | **Actif**. Administration et résolution publique présentes. Une capacité déclarée doit être confirmée par le parcours de la verticale. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Branding) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/branding.php) · [#9578](https://github.com/kitokoh/leopardo-hr/issues/9578) |
| BC-42 PRODUCTION | Gérer fabrication sur commande, tâches, qualité et transmission à la livraison. | **Actif**. API publique et interne et tests présents. Enchaînement complet client → atelier → livraison à confirmer. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Production) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/production.php) · [#10059](https://github.com/kitokoh/leopardo-hr/issues/10059) |
| BC-43 SALON | Gérer prestations, agenda et rendez-vous des salons. | **Actif**. Espaces client et équipe avec gardes distinctes, plus surface publique. Matrice des refus et parcours complet à confirmer. | Sans rapport indexé. `SalonApiTest`. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Salon) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/salon.php) · [#10241](https://github.com/kitokoh/leopardo-hr/issues/10241) |
| BC-44 EVENTS | Publier événements et gérer billetterie, invités, budget et contrôle d’accès. | **Actif**. Page, commandes, invités et contrôle d’accès présents. Le paiement en ligne est hors périmètre. Les références canoniques pointent vers BC-44. | Sans rapport indexé. Inventaire du code. [Code](https://github.com/kitokoh/leopardo-hr/tree/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/app/Modules/Events) · [Routes](https://github.com/kitokoh/leopardo-hr/blob/6bad761db7a1b91fbdc758aa3abddc65c070b177/api/routes/modules/events.php) · [#10284](https://github.com/kitokoh/leopardo-hr/issues/10284) |

### Conditions de validation métier

Les cases client, équipe et administrateur dépendent des modules et intégrations actifs. Les tests synthétiques de CI permettent d’affirmer les scénarios nommés. La validation d’un déploiement demande les configurations de l’entreprise et, pour les services externes, des preuves du canal effectivement utilisé.

---

## 8. Conclusion

Le référentiel de gouvernance est **en bon état** : registre cohérent, 145 arêtes de dépendance
maîtrisées, couverture des modules à 100 %, catalogue d'événements synchronisé.

Le véritable reste-à-faire n'est pas architectural mais **de livraison et de tenue de registre** :
une verticale entière (BC-37 Farm OS) est prête et bloquée en PR, l'index de maturité sous-déclare
le travail accompli, et 10 issues dupliquées brouillent la lecture du backlog.
