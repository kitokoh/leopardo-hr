# FUEL-MGR — Espace de travail du responsable de station-service

> **Issues :** [#10168](https://github.com/kitokoh/leopardo-hr/issues/10168) (cockpit),
> [#10169](https://github.com/kitokoh/leopardo-hr/issues/10169) (incidents),
> [#10170](https://github.com/kitokoh/leopardo-hr/issues/10170) (alertes),
> [#10171](https://github.com/kitokoh/leopardo-hr/issues/10171) (rapports),
> [#10172](https://github.com/kitokoh/leopardo-hr/issues/10172) (présence)
> **Branche :** `feat/fuel-station-manager-workspace`
> **Date :** 2026-12-04
> **Statut :** livré

## 1. Le besoin

Un responsable de station-service doit pouvoir **piloter son site et faire
travailler son équipe depuis un seul espace**. Le backend de la verticale
BC-15 `FuelStation` était déjà complet — 188 fichiers, ~130 routes
`/fuel-station/*`, policies deny-by-default, outbox, reporting, incidents,
alertes — mais le portail web ne lui rendait qu'une partie du service.

### Constat sur `main` avant la mission

| Surface | État |
|---|---|
| Hub `/fuel` | 3 compteurs (stations, shifts, incidents) — aucun signal d'exploitation du jour |
| `/fuel/stations`, `/fuel/team`, `/fuel/rotations`, `/fuel/stock`, `/fuel/sales`, `/fuel/pump` | livrés |
| **Incidents & maintenance** | API complète — **aucune page** |
| **Alertes** | API complète — **aucune page** |
| **Rapports** | API complète — **aucune page** |
| **Présence sur un shift** | API complète — **aucune page** |

Conséquence concrète : le responsable ne pouvait **ni traiter une pompe en
panne, ni acquitter une alerte de cuve basse, ni lire son chiffre du jour, ni
vérifier qui était réellement en poste**. Il devait sortir de l'outil — c'est
exactement le moment où un outil de gestion perd son utilité.

### Le besoin, formulé

> « À 7 h du matin, je veux ouvrir un écran et savoir ce qui m'attend
> aujourd'hui — et pouvoir agir depuis cet écran, sans changer d'outil. »

## 2. Ce qui a été livré

### 2.1 Cockpit `/fuel` (FUEL-MGR-01)

Sept indicateurs, **tous cliquables** vers la surface qui permet d'agir :

| Indicateur | Source | Mène à |
|---|---|---|
| Chiffre d'affaires du jour | `GET /reports/daily-sales?date=` | `/fuel/reports` |
| Incidents ouverts (+ critiques) | `GET /incidents` | `/fuel/incidents` |
| Alertes ouvertes | `GET /alerts?status=open` | `/fuel/alerts` |
| Caisses à approuver | `GET /cash-sessions` | `/fuel/sales` |
| Stations | `GET /stations` | `/fuel/stations` |
| Shifts | `GET /shifts` | `/fuel/rotations` |
| Cuves sous seuil | `GET /stocks` | `/fuel/stock` |

Plus un bandeau **« À traiter aujourd'hui »** ordonné par urgence
(sécurité → argent → exploitation), et l'état vide actionnable conservé.

### 2.2 Incidents & maintenance `/fuel/incidents` (FUEL-MGR-02)

- Liste filtrable (statut, gravité, station).
- Signalement avec **clé d'idempotence** — un rejeu ne crée pas de doublon.
- Transitions **limitées au graphe du domaine** (`FuelIncident::TRANSITIONS`) :
  `reported → assigned → in_progress → resolved → closed`, plus `suspended`.
  L'UI ne propose jamais une transition que le serveur refuserait.
- `resolved` exige un compte rendu : demandé **avant** l'appel, pas après un 422.
- Tâches de maintenance : liste, création, transitions.

### 2.3 Alertes `/fuel/alerts` (FUEL-MGR-03)

- Liste filtrable (statut, type d'événement, station), résumé lisible du payload.
- Acquittement et résolution.
- Préférences de notification en lecture.

### 2.4 Rapports `/fuel/reports` (FUEL-MGR-04)

- Ventes du jour (montant, volume, panier moyen, meilleurs produits).
- Résumé de shift.
- Anomalies de compteurs.
- Comparaison inter-stations.
- Sélecteurs station / journée / période ; **aucune valeur inventée** — un
  rapport vide affiche « aucune donnée sur la période ».

### 2.5 Présence `/fuel/team` (FUEL-MGR-05)

- Tableau de présence par shift et par date, depuis
  `GET /shifts/{shift}/presence` (source canonique : `attendance_logs`).
- Retards, heures travaillées, pointages hors shift mis en évidence.

## 3. Décisions d'architecture

### ADR-001 — Brancher l'UI sur l'API existante, ne rien ajouter au backend

**Contexte.** Les cinq surfaces manquantes avaient déjà leur API complète,
testée, avec policies et isolation tenant.

**Décision.** Aucune route backend n'est ajoutée. Le travail est un travail de
**portail**, pas de domaine.

**Conséquences.** (+) Zéro risque de régression sur un backend mature ; la
livraison est réversible. (−) L'UI hérite des contraintes de payload existantes
(par ex. `preferences` renvoie une liste, pas un objet) — assumé, et vérifié
contre les contrôleurs plutôt que deviné.

### ADR-002 — Le graphe de transitions est dupliqué côté client, volontairement

**Contexte.** Proposer un bouton « Clôturer » sur un incident `reported`
produirait un 422 systématique.

**Décision.** `INCIDENT_TRANSITIONS` / `TASK_TRANSITIONS` miroitent les
constantes du domaine, avec un commentaire pointant la source.

**Conséquences.** (+) L'UI ne propose que des actions légales. (−) Deux
endroits à tenir à jour ; le test « ne propose que les transitions légales »
verrouille le comportement et échouera si le domaine change sans l'UI.

### ADR-003 — Lecture défensive, jamais de chiffre inventé

**Contexte.** Un compteur peut être inaccessible (403 manager-only, 500).

**Décision.** `readCollection` / `readObject` renvoient `[]` / `null` en cas
d'échec ; l'écran affiche un état vide explicite. Un compteur en erreur
n'empêche pas la page de rendre les autres.

**Conséquences.** (+) Le cockpit reste utilisable en dégradé. (−) Une erreur
silencieuse sur un compteur secondaire n'est pas distinguée d'un zéro réel —
acceptable pour des compteurs, inacceptable pour une action : les **écritures**
remontent toujours le message API tel quel.

## 4. Vérification

| Contrôle | Résultat |
|---|---|
| `npx tsc --noEmit` | ✅ |
| `npx eslint "src/app/(dashboard)/fuel" --max-warnings 0` | ✅ |
| `npx jest --testPathPatterns "fuel"` | ✅ 6 suites, **34 tests** |
| `node scripts/check-mojibake.mjs` | ✅ |
| `node scripts/check-orphan-pages.mjs` | ✅ |
| `node scripts/check-french-copy.mjs` | ✅ |
| `npx next build` | ⚠️ compile, puis tué par le plafond mémoire |

### Sur `next build`

`next build` **compile** (`✓ Compiled successfully`) puis est tué pendant la
passe TypeScript de Next. Le sandbox est plafonné à 2 Go
(`/sys/fs/cgroup/memory.max` = 2147483648) et le build de ce monorepo en
demande davantage. **Reproduit à l'identique sur `main` non modifié** — c'est
une limite d'environnement, pas une régression de cette branche. `tsc --noEmit`
passe séparément et couvre le même typage.

### Écarts de contrat trouvés et corrigés

Les types ont été écrits d'après les contrôleurs, puis **relus contre eux**.
Trois écarts réels ont été trouvés et corrigés (commit `fix(fuel): aligner…`) :

| Surface | Ce que l'UI supposait | Ce que le serveur envoie | Effet avant correction |
|---|---|---|---|
| Tâches de maintenance | `due_at` | `scheduled_for` (le service n'écrit que celui-là ; `due_at` est un miroir jamais rempli) | échéance toujours « — » |
| Anomalies compteurs | `{reason, delta, detected_at}` | `{id, meter_id, delta_minor, calculation_status, calculated_at}` | 3 colonnes vides |
| Comparaison stations | `{sales_count, total_amount, total_quantity}` | `{sale_count, amount_total, quantity_total, …}` | tous les chiffres « — » |

Deux autres écarts, plus discrets :

- `attendance_logs.check_in` peut être un `HH:MM:SS` **ou** un horodatage
  complet ; `slice(0, 5)` rendait « 2026- » sur un datetime.
- `normalizeStatus()` renvoie aussi `leave` et `holiday`, qui s'affichaient en
  brut.

C'est la raison pour laquelle chaque payload a été vérifié dans le contrôleur
plutôt que déduit du nom du champ.

### Couverture des tests

| Suite | Tests | Ce qui est verrouillé |
|---|---|---|
| `fuel-home-page` | 6 | KPI, liens d'action, actions urgentes, état vide, dégradation |
| `fuel-incidents-page` | 8 | liste, transitions légales, idempotence, validation, erreur API |
| `fuel-alerts-page` | 7 | liste, acquittement, résolution, préférences, erreur API |
| `fuel-reports-page` | 6 | 4 rapports, filtres, « aucune donnée » |
| `fuel-team-presence` | 4 | présence, retards, endpoint, état vide |
| `fuel-pump-page` | 3 | non-régression |

## 5. i18n

Clés `fuel.*` ajoutées dans `shared/i18n/locales/{fr,en,tr,ar}.json` puis
propagées par `node shared/i18n/sync/sync-web.js` (web + admin-dashboard).
Aucun libellé en dur dans les nouvelles pages : tout passe par `t(locale, …)`
avec un fallback français.

## 6. Ce qui reste ouvert

- **Pagination** : les listes chargent `per_page=100`. Au-delà, il faudra un
  contrôle de page (l'API pagine déjà).
- **Assignation d'incident à un employé** : l'API `POST /incidents/{id}/assign`
  existe et est branchée via la transition `assigned`, mais l'UI ne propose pas
  encore de sélecteur d'employé — elle assigne sans destinataire explicite.
- **Édition des préférences de notification** : `PUT /notifications/preferences`
  existe ; l'UI est en lecture seule.
- **GJ-06** (golden journey manager) reste à couvrir en E2E Playwright.
