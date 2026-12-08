# Farm OS — outils web et mobile par rôle

> Issue de référence : FARM-UI-01 à FARM-UI-07 (#10256–#10262).
> Backend : `api/app/Modules/FarmOs` (BC-37 AGRICULTURE), routes `/api/v1/farm/*`,
> gate `module.farm_os` + `FarmCapabilityGate` (fail-closed).

## Le constat de départ

Le backend Farm OS était **complet** : 43 modèles, ~60 routes, un catalogue de
13 capacités, un journal d'événements pour l'élevage, une machine à états fermée
pour les opérations, une séparation coûts connus / coûts manquants. Mais il
n'existait **aucune surface** : ni page web, ni écran mobile, ni portail client.
Un responsable d'élevage qui activait la solution arrivait sur un espace sans
porte d'entrée. C'est ce que cette mission livre.

## Ce qui est livré

### 1. Responsable d'exploitation — web (`/farm`)

| Page | Route | Ce qu'elle permet |
|---|---|---|
| Cockpit | `/farm` | Effectif présent, travaux du jour, retards, alertes sanitaires, récoltes, résultat économique. Chaque chiffre mène à l'action. |
| Élevage | `/farm/livestock` | Lots, effectif par espèce, animaux identifiés, échéances sanitaires, coûts connus vs manquants. |
| Parcelles & travaux | `/farm/operations` | Foncier avec provenance de superficie, interventions du jour, retards, historique. |
| Équipe & outils | `/farm/team` | Outils réellement activés, matrice rôle → outils, état de l'app mobile. |

Le module apparaît dans la navigation **uniquement** si `farm_os` est actif
(`front/web-surfaces/web-tenant-showcase/src/lib/client-features.ts`), et disparaît sinon.

### 2. Collaborateurs — mobile (Expo)

`front/mobile_expo/leopardo_mobile_expo` :

- `src/api/verticals.ts` — client `/farm/*` (dashboard, lots, synthèse, travaux).
- `src/verticals/{types,catalog,screens}.ts` — clé `farm`, verticale
  `agriculture`, gating `farm: 'any'`, repli déclaratif.
- `src/screens/modules/FarmModuleScreen.tsx` — coquille à trois vues.
- `FarmDashboardScreen`, `FarmLivestockScreen`, `FarmOperationsScreen`.

Le mobile est en **consultation** : la saisie d'exécution et la clôture des
interventions restent sur le web, où la machine à états du serveur valide chaque
transition. Aucun flux hors ligne n'est prétendu.

### 3. Clients — portail public

`/exploitation/contact/{slug}` (hors du préfixe protégé `/farm`) :

- `POST /api/v1/public/contact-requests` avec `target_type=farm`.
- `FarmProfileResolver` (nouveau) résout `farm_sites.reference` → tenant,
  fail-closed sur statut d'exploitation, statut société et feature `farm_os`.
- Le navigateur ne transmet **jamais** d'identifiant de tenant.
- Honeypot, consentement explicite, clé d'idempotence, message d'erreur
  honnête (jamais de faux succès).

## Règles d'honnêteté appliquées partout

1. **Effectif** : vient du journal d'événements serveur, jamais d'une saisie
   directe ni d'une estimation locale.
2. **Superficie** : `declared` n'est jamais présentée comme `measured`.
3. **Marge** : si des coûts manquent, la marge est marquée non fiable et les
   entrées manquantes sont nommées.
4. **Mobile** : aucun lien de téléchargement n'est affiché tant qu'une
   application n'est pas publiée (`mobile_available: false` respecté).
5. **Erreur** : un endpoint en échec affiche un état vide explicite, jamais `0`.

## Ce qui reste hors périmètre

- Saisie d'exécution des interventions depuis le mobile (nécessite le flux
  hors ligne et la résolution de conflits, déjà modélisés côté serveur mais non
  exposés).
- Publication d'une application mobile dédiée sur les stores.
- Notifications push d'échéances sanitaires.
