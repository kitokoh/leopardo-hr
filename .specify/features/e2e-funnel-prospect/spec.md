# Feature Specification: E2E funnel prospect automatisé (issue #5146)

**Created** : 2026-08-19

**Status** : Implémentation partielle — validation isolée en cours

**Input** : Le funnel d'acquisition (vitrine → signup → vérification → dashboard) est le contrat de vente de la startup ; les fixes #4947/#4948/#4949/#5161/#5162 doivent être protégés contre la régression. Les tests de parcours restent séparés des E2E admin (#4101). Les issues #5161 et #5162 sont closes ; leur contrat doit maintenant être mesuré sur un backend isolé dès qu'un scénario crée des données.

## Contexte technique

- Surfaces : vitrine `front/web` (Next.js) + API `api` (Laravel) ; les scénarios avec écriture s'exécutent sur des services éphémères attachés au job CI
- Endpoints : `POST /api/v1/trial/signup` (payload : email, company, country, `requestedWorkflow` ∈ `guided_trial|self_service`) ; le formulaire public utilise `self_service` et mène à la vérification OTP; le parcours API guidé renvoie un `provisioning_token`, suivi par `GET /api/v1/trial/status` jusqu’à `ready` (+ `login_url`) ou `failed`
- Parcours OTP : signup `self_service` → email OTP → `POST /api/v1/trial/verify`
- Création employé : `POST /api/v1/employees` (régression #4947 : `password_hash` NOT NULL)
- E2E existants : `front/web/e2e/` (Playwright, vitrine) + `front/admin-dashboard/playwright` ; workflow `e2e-staging.yml` (warm-up anti cold-start Render, `expect.timeout` 15 s)
- Contraintes : les E2E de staging ne sont pas une base de test jetable ; aucun scénario qui crée un compte n'y est activé. Le parcours OTP utilise Mailpit loopback et la base PostgreSQL dédiée au job.

## User Scenarios & Testing

### US1 — Inscription publique vérifiée et parcours guidé (P0)
Un prospect inconnu entre dans le produit depuis le formulaire public; un autre scénario verrouille le parcours API guidé et son magic link.

**Acceptance Scenarios**:
1. **Given** la vitrine `/signup`, **When** le prospect soumet son e-mail et le vrai OTP reçu par Mailpit, **Then** la vérification retourne 201, établit une session et ouvre le dashboard en < 2 min (tolérance CI 3 min).
2. **Given** un parcours explicite `guided_trial`, **When** le magic link réel du mail de test est ouvert, **Then** le dashboard répond sans erreur 5xx.
3. **Given** un statut guidé `failed`, **When** le test échoue, **Then** le workflow est rouge avec le message d'erreur dans les logs (pas de faux vert).

### US2 — Parcours self-service OTP (P1)
Le prospect reçoit un code par email et le valide.

**Acceptance Scenarios**:
1. **Given** un signup `self_service` avec boîte mail de test, **When** l'OTP est émis, **Then** le code est récupérable (mail catcher) et `verify` retourne un accès.
2. **Given** un code invalide, **When** le prospect soumet, **Then** erreur 4xx localisée, pas de 500.

### US3 — Création d'employé sur le tenant provisionné (P1)
Le manager peut créer un employé dès la première session (régression #4947).

**Acceptance Scenarios**:
1. **Given** une session trial `ready`, **When** `POST /api/v1/employees` (avec password), **Then** 201 et l'employé est listable.
2. **Given** un payload sans password avec `send_invitation=true`, **Then** 201 (invitation planifiée), jamais 500.
3. **Given** un import CSV valide, **Then** import OK, rapport ligne par ligne.

## Requirements

- FR-1: `front/web/e2e/funnel.spec.ts` — formulaire public self-service avec OTP réel, session dashboard, et parcours API guidé avec poll `trial/status` jusqu'à `ready` ou `failed` (timeout 3 min)
- FR-2: le funnel avec écritures s'exécute uniquement avec `E2E_ENABLE_ISOLATED_FUNNEL=true`, une vitrine/API loopback, PostgreSQL éphémère et Mailpit loopback. Le scénario s'arrête avant toute requête si une cible n'est pas locale ; aucune cible de production ou staging n'est admise pour ces écritures.
- FR-3: scénario US3 via API avec session du tenant provisionné (token/magic-link)
- FR-4: `e2e-staging.yml` conserve ses contrôles de lecture ; le parcours OTP avec écritures est lancé par `e2e-isolated.yml`, avec un garde qui refuse les scénarios absents ou sautés
- FR-5: les tests sont **déterministes** : emails de test uniques (timestamp), base PostgreSQL créée pour le job puis détruite à sa fin ; aucun compte de test n'est écrit dans une base persistante
- FR-6: entrée `CHANGELOG.md` sous `## [Unreleased]`, dans la section Tests & CI (référence #5146)

## Non-objectifs

- Pas les 10 parcours admin de #4101 (suivre séparément)
- Pas d'E2E mobile Flutter (hors sandbox)
- Pas de nouveau service mail catcher en prod (uniquement CI/staging)

## DoD

- [ ] Spec approuvée avant code (constitution `.specify`)
- [ ] US1 vert sur candidat isolé deux fois de suite sans intervention
- [ ] US3 vert (API, tenant isolé) ; US2 vert sur PostgreSQL et Mailpit isolés, avec deux scénarios exécutés et aucun skip
- [ ] Le workflow isolé bloque le merge si un résultat attendu manque, échoue ou est skippé
- [ ] CHANGELOG + commentaire de clôture avec les captures des runs

## Dépendances

- #5161 (trial guided → `failed`) et #5162 (OTP 503) sont closes. Le scénario US2 ne peut être activé que dans l'environnement local éphémère documenté ci-dessus ; tout scénario restant skippé dans ce run bloque le workflow.
