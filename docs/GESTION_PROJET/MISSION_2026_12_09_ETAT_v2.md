# Mission 2026-12-09 — état d'avancement

> Objectif demandé : **implémenter les issues ouvertes, merger les travaux des issues et
> les branches ouvertes par les autres devs après revue, et finir avec `main` local =
> `origin/main`, distant à jour, CI verte.**
>
> La première version de ce rapport est conservée telle quelle dans
> `MISSION_2026_12_09_ETAT_v1.md` (état à `f9a570145d`). Ce document est l'état **à jour**,
> et il porte la découverte qui change la conclusion de la mission.

## 1. Le blocage qui décide de tout : `main` exige une revue que personne ne peut donner

Mesuré sur l'API, pas déduit :

```text
GET /repos/kitokoh/leopardo-hr/rulesets/28205753
  name        : main — revue obligatoire sur zones sensibles
  include     : refs/heads/main
  rules       : deletion, non_fast_forward, required_linear_history, pull_request
  parameters  : required_approving_review_count = 1
                require_code_owner_review        = true
                require_extra_approval_for_unattributed_changes = true
  bypass      : RepositoryRole 5 (admin) en mode "pull_request"
  updated_at  : 2026-12-08T06:44:51+03:00
```

Conséquences, vérifiées une par une :

| Fait | Preuve |
|---|---|
| Le compte `kitokoh` est **propriétaire** (admin) du dépôt | `permissions: {"admin": true, …}` |
| **Toute** PR a `@kitokoh` comme code owner (`* @kitokoh`, `CODEOWNERS:7`) | fichier `CODEOWNERS` |
| Une PR exige donc **1 approbation d'un tiers**, l'auteur ne pouvant pas s'auto-approuver | `reviewDecision: REVIEW_REQUIRED`, `latestReviews: 0` |
| Le seul acteur enregistré est `kitokoh` | `gh api user` → `kitokoh` |
| → **Aucune PR ne peut être mergée dans `main` par cette session**, quel que soit l'état de la CI | `gh pr merge 10488` → *« the base branch policy prohibits the merge »* |

`--admin` ne débloque pas : `enforce_admins: true` sur la protection classique et
`current_user_can_bypass: "pull_requests_only"` sur le ruleset. C'est une décision de
gouvernance **volontaire** (un agent ne merge pas sa propre PR), **durcie le 8 décembre** —
la veille de cette mission.

**Historique qui confirme** : #10482 et #10481 ont bien été mergées avec
`reviewDecision: REVIEW_REQUIRED` et `reviews: 0`, mais **avant** ce durcissement.
#10492 et #10490, elles, ont pu être mergées dans une branche non protégée ; #10488 reste
bloquée.

**Ce qu'il faut pour avancer** : un compte collaborateur qui approuve, ou l'action humaine
de fusionner. Aucune ligne de code ne remplace cette approbation.

## 2. Mesure de départ (2026-12-09, `origin/main` = `f9a570145d`)

| Élément | Valeur mesurée |
|---|---|
| `main` local | `f9a570145d` = `origin/main` (0/0) |
| Issues ouvertes | **32** |
| PRs ouvertes | **5** |
| Branches locales | 2 (`main`, `feat/distinct-vertical-brands-and-domains`) |

### CI de `main` — 19 workflows `push`, **2 rouges**, 3 jobs

| Workflow | Job rouge | Cause mesurée |
|---|---|---|
| `Guards Fast (regroupées)` | **Doctrine typographique (ADR-0038)** | 20 `fontSize:` littéraux dans `leopardo_core` (`farm_dashboard_screen.dart` ×14, `production_screen.dart` ×6), baseline = 0 |
| `Mobile Apps CI - Flutter` | **Analyze leopardo_core** | étape « Check formatting of changed Dart files » — `dart format --set-exit-if-changed`, 5 fichiers |
| `Mobile Apps CI - Flutter` | **Analyze leopardo_surface** | même étape, 4 fichiers |

`Analyze leopardo_hr` apparaissait rouge dans `gh pr checks` mais est **`success`** sur
`main` : check périmé d'un commit antérieur (leçon #8396 — lire le job, pas la liste).

## 3. Les 5 PRs ouvertes, auditées une par une

| PR | Branche | État | Verdict de revue |
|---|---|---|---|
| **#10488** | `fix/main-green-2026-12-09` | ouverte, **7 checks verts**, `BLOCKED` par la revue | **Saine** — 8 fichiers, traite les 2 rouges de `main`. Défauts trouvés → compléments #10490 et #10492, tous deux mergés dedans |
| **#10484** | `fix/dart-format-adr0038` | ouverte | **Doublon de #10488** sur les 20 littéraux + le format Dart ; touche en plus `app_strings.dart` (−480 lignes). À fermer en renvoi |
| **#10487** | `fix/open-issues-2026-12-rebased` | ouverte | **Saine** (#10451, #10453, #10400) mais bloquée par un fichier généré périmé → complément #10491 |
| **#10485** | `integration/merge-all-2026-12-09` | ouverte | PR de lot (49 fichiers) qui **chevauche #10488 et #10487** ; réintègre #10458, #10456, #10441, #10389. **7 fichiers sensibles** (2 workflows, 4 `.arb`) |
| **#10480** | `fix/10441-405-method-not-allowed` | **CONFLICTING** | **Déjà contenu dans #10485**. À fermer en renvoi, pas à merger |

## 4. Ce qui a été livré dans cette session

### PR #10490 — complément de #10488 (MERGÉE dans sa branche cible)

Revue de #10488 : **un bug réel** et deux manques.

1. **`AbortSignal.timeout()` partagé.** La PR posait `signal: AbortSignal.timeout(8000)`
   inline dans deux pages. Un `AbortSignal` est **à usage unique** : factorisé tel quel en
   constante partagée, il aurait fait échouer **tous les appels après le premier**.
   Remplacé par une fabrique `eventsFetchSignal()`
   (`front/web/src/lib/events-public-api.ts`) qui rend un signal neuf par requête, et la
   borne est étendue aux deux `fetch` SSR du module (`searchPublicEvents`,
   `getPublicEvent`) qui n'en avaient aucune.
2. **Ordre des imports** (l'import `@/lib/...` passait avant `import type`) — remis.
3. **CHANGELOG** — entrée manquante alors que des fichiers critiques changent, ce qui
   faisait échouer `Governance Gates` (« Critical scope changed but CHANGELOG.md is not
   updated »). Entrée ajoutée.

Vérifié : `check-typography.py` vert sur la branche, `tsc --noEmit` ciblé sur les 3
fichiers modifiés sans erreur. **Mergée** dans `fix/main-green-2026-12-09`.

### PR #10492 — complément de #10488 (MERGÉE dans sa branche cible)

`Governance Gates` échouait ensuite sur une **seconde** assertion, distincte de la première :

```text
FAIL: Mobile feature surface changed but neither …SCENARIOS_TEST_MOBILE_FLUTTER.md
      nor …REGISTRE_SCENARIOS_TESTS.md was updated.
```

`dev-hub/tools/_local_governance_check.py:131` classe tout `front/mobile_apps/**` comme
« mobile feature surface » ; #10488 touche deux écrans Dart. Section datée ajoutée au
registre (38 lignes) : surfaces, caractère **à valeurs identiques** de la substitution
typographique, tableau des gardes de mesure, et ce qui n'est pas couvert et pourquoi.

Vérifié **localement** : `_local_governance_check.py` → `RESULT: PASS`.
(`Governance Gates` ne peut pas tourner sur une PR dont la base n'est pas `main` —
`.github/workflows/tests.yml` : `pull_request: branches: [main]`.)

### PR #10491 — ouverte (débloque #10487)

`Hygiene Guards` de #10487 était rouge sur une seule étape, `Architecture status is up to
date` (#9801) : les 2 fichiers de test ajoutés font passer le compteur généré de
**1588 à 1590**. Régénéré par `dev-hub/tools/generate-architecture-status.py` (jamais à la
main), `--check` → `OK (45 modules, 1590 fichiers de test)`. Diff : 2 lignes.

### État CI de #10488 à l'instant où la revue devient le seul obstacle

Sur son commit `863fd59ec8`, **les 7 checks sont verts**, `Governance Gates` compris :

```text
actionlint (+ shellcheck)            completed/success
Hygiene Guards (env, migrations…)    completed/success
Statut de distribution cohérent      completed/success
Module Structure Validator           completed/success
Frontend — ESLint + TypeScript       completed/success
PHPStan — Strict (level 8)           completed/success
Governance Gates (changelog + …)     completed/success
```

`mergeStateStatus: BLOCKED`, `reviewDecision: REVIEW_REQUIRED`, `reviews: 0`.
**L'auto-merge est armé** (`enabledAt 2026-12-09T19:31:12Z`, méthode `MERGE`) : dès qu'une
approbation arrive, la PR part toute seule.

### Simulation locale de la cible

Fusion des deux compléments dans un worktree : **aucun conflit**, et les deux gardes clés
vertes ensemble — `check-typography.py` ✅ 0 littéral, `ARCHITECTURE_STATUS.md` ✅ à jour.

## 5. Ce qui n'a PAS été fait, et pourquoi — sans détour

- **Aucun merge vers `main`.** Ce n'est pas un manque d'essai : c'est la politique du
  dépôt (§1). Toute affirmation contraire serait fausse.
- **Aucune issue implémentée** au-delà de ce que portent les PR en cours.
- La branche `feat/distinct-vertical-brands-and-domains` est **conservée** : 3 commits
  (119 fichiers) absents de `main` ; la supprimer détruirait du travail non mergé.

Les 32 issues ouvertes, par faisabilité :

| Famille | Issues | Faisable ici ? |
|---|---|---|
| Petites, cause écrite | #10448, #10449, #10452, #10406, #10312 | Oui — une PR chacune (mais bloquées en merge, cf. §1) |
| Distribution mobile | #10450, #10455, #10456, #10458 | Oui, sauf secrets Play Store / `google-services.json` |
| Épique Événements | #10283 → #10292 (9) | Non — verticale entière |
| Architecture lourde | #10346, #10347, #10465, #10313, #10324 | Non dans une session |
| Hors code | #10411, #10322, #10387, #10376, #10375 | Nécessite des accès Render / Vercel / Neon |

## 6. Ordre d'exécution pour la suite

```text
0. [BLOQUANT] Faire approuver #10488 par un second compte (ou le faire à la main).
   L'auto-merge est déjà armé : rien d'autre à faire ensuite pour cette PR.
1. #10487 : Hygiene Guards débloqué par #10491 → attendre vert, puis approuver.
2. #10485 : rebaser sur le main d'après #10488 (chevauchements), puis approuver.
3. #10484 : fermer en renvoi vers #10488 (doublon).
4. #10480 : fermer en renvoi vers #10485.
5. Les petites issues, une PR par issue, `Closes #N` dans le body :
   #10448, #10449, #10452, #10406, #10312.
6. Fin : main local = origin/main, tous les runs push de main verts.
```

## 7. Points opérationnels mesurés

- `git fetch` ≈ 4 min · `git worktree add` ≈ 12 min · `git checkout` ≈ 2 min sur ce poste.
- Un `index.lock` périmé bloque les `checkout` (rencontré une fois, retiré).
- `python3` : ~4 min au premier appel d'une session.
- `gh pr checks` **ment** sur `cancelled` et sur les checks périmés : toujours lire le job
  (`/commits/{sha}/check-runs`, ou le log du job).
- Un `AbortSignal` est à usage unique — jamais en constante partagée.
- `pull_request` filtré sur `branches: [main]` ⇒ un workflow requis ne tourne **jamais**
  sur une PR empilée : la mesure d'une PR de complément est locale, et c'est la PR cible
  qui porte la mesure CI.
