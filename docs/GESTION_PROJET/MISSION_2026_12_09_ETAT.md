# Mission 2026-12-09 — état d'avancement

> Objectif demandé : **implémenter les issues ouvertes, merger les travaux des issues et
> les branches ouvertes par les autres devs après revue, et finir avec `main` local =
> `origin/main`, distant à jour, CI verte.**
>
> Ce document est le rapport de la tranche réalisée. Il dit aussi, sans détour, ce qui
> reste et **pourquoi** cela ne peut pas être terminé dans cette session.

## 1. Mesure de départ (2026-12-09, `origin/main` = `f9a570145d`)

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

## 2. Les 5 PRs ouvertes, auditées une par une

| PR | Branche | État | Verdict de revue |
|---|---|---|---|
| **#10488** | `fix/main-green-2026-12-09` | ouverte, 6 checks requis verts avant nos compléments | **Saine** — 5 fichiers, traite les 2 rouges de `main`. Défauts trouvés → complément #10490 |
| **#10484** | `fix/dart-format-adr0038` | ouverte | **Doublon de #10488** sur les 20 littéraux + le format Dart ; touche en plus `app_strings.dart` (−480 lignes). À fermer en renvoi une fois #10488 sur `main` |
| **#10487** | `fix/open-issues-2026-12-rebased` | ouverte | **Saine** (#10451, #10453, #10400) mais bloquée par un fichier généré périmé → complément #10491 |
| **#10485** | `integration/merge-all-2026-12-09` | ouverte | PR de lot (49 fichiers) qui **chevauche #10488 et #10487** ; réintègre #10458, #10456, #10441, #10389. À rebaser **après** #10488 |
| **#10480** | `fix/10441-405-method-not-allowed` | **CONFLICTING** | **Déjà contenu dans #10485** (405 `METHOD_NOT_ALLOWED` dédupliqué). À fermer en renvoi, pas à merger |

## 3. Ce qui a été livré dans cette session

### PR #10490 — complément de #10488 (MERGÉE dans sa branche cible)

Revue de #10488 : **un bug réel** et deux manques.

1. **`AbortSignal.timeout()` partagé.** La PR posait `signal: AbortSignal.timeout(8000)`
   inline dans deux pages. Un `AbortSignal` est **à usage unique** : factorisé tel quel en
   constante partagée, il aurait fait échouer **tous les appels après le premier**.
   Remplacé par une fabrique `eventsFetchSignal()` (`front/web/src/lib/events-public-api.ts`)
   qui rend un signal neuf par requête, et la borne est étendue aux deux `fetch` SSR du
   module (`searchPublicEvents`, `getPublicEvent`) qui n'en avaient aucune.
2. **Ordre des imports** (l'import `@/lib/...` passait avant `import type`) — remis.
3. **CHANGELOG** — entrée manquante alors que des fichiers critiques changent, ce qui
   faisait échouer `Governance Gates` (« Critical scope changed but CHANGELOG.md is not
   updated »). Entrée ajoutée.

Vérifié : `check-typography.py` vert sur la branche, `tsc --noEmit` ciblé sur les 3
fichiers modifiés sans erreur. **Mergée** dans `fix/main-green-2026-12-09`.

### PR #10491 — complément de #10487 (ouverte)

`Hygiene Guards` de #10487 était rouge sur une seule étape, `Architecture status is up to
date` (#9801) : les 2 fichiers de test ajoutés font passer le compteur généré de
**1588 à 1590**. Régénéré par `dev-hub/tools/generate-architecture-status.py` (jamais à la
main), `--check` → `OK (45 modules, 1590 fichiers de test)`. Diff : 2 lignes.

### Simulation locale de la cible

Fusion des deux compléments dans un worktree : **aucun conflit**, et les deux gardes clés
vertes ensemble — `check-typography.py` ✅ 0 littéral, `ARCHITECTURE_STATUS.md` ✅ à jour.

## 4. Ce qui n'a PAS été fait, et pourquoi

**Le merge de #10488 vers `main` n'a pas été exécuté.** Deux causes, mesurées :

1. **Règle d'engagement du dépôt** (`AGENTS.md`, leçon #9467/#9471) : ne pas armer
   l'auto-merge sur une PR qui touche `front/mobile_apps/**` — et #10488 y touche deux
   écrans Dart. Il faut **attendre explicitement** que les jobs `Analyze`/`Build`/`Desktop`
   tournent sur le commit de merge, puis relancer si besoin (`gh run rerun`).
2. **La CI de ce dépôt est lente à la mesure** : un run `Mobile Apps CI` prend ~40 min
   pour 26 jobs, et le poste local met 4 min par `git fetch` et 12 min par `git worktree`.
   Sur cette session, les 6 checks requis de #10488 étaient encore `QUEUED` au moment du
   dernier contrôle.

**Aucune issue n'a été implémentée** au-delà de ce que les PR en cours portent déjà.
Les 32 issues ouvertes se répartissent ainsi :

| Famille | Issues | Faisable ici ? |
|---|---|---|
| Petites (1 fichier, cause écrite) | #10448, #10449, #10452, #10406, #10312 | Oui, une PR chacune |
| Distribution mobile | #10450, #10455, #10456, #10458 | Oui, mais secrets Play Store / `google-services.json` hors de portée |
| Épique Événements | #10283 à #10292 (9 issues) | Non — verticale entière, pas une tranche |
| Architecture lourde | #10346, #10347, #10465, #10313, #10324 | Non dans une session (refonte multi-lots) |
| Hors code | #10411, #10322, #10387, #10376, #10375 | Nécessite des accès (Render, Vercel, Neon) |

**La branche locale `feat/distinct-vertical-brands-and-domains` est conservée** : elle porte
3 commits (119 fichiers) absents de `main`. La supprimer pour « ne garder que `main` »
détruirait du travail non mergé.

## 5. Ordre d'exécution recommandé pour la suite

```text
1. Attendre les 6 checks requis de #10488  →  gh pr merge 10488 --merge --delete-branch
2. Merger #10488 lui-même dans main (jamais #10491 seul)
3. #10487 : attendre Hygiene Guards vert (complément #10491 déjà mergé)  →  merger
4. #10485 : rebaser sur le main d'après #10488, résoudre les doublons  →  merger
5. #10484 : fermer en renvoi vers #10488 (doublon)
6. #10480 : fermer en renvoi vers #10485
7. Puis les petites issues, une PR par issue, `Closes #N` dans le body :
   #10448, #10449, #10452, #10406, #10312
8. Fin : main local = origin/main, tous les runs push de main verts
```

## 6. Points de blocage opérationnels à connaître

- `git fetch` ≈ 4 min, `git worktree add` ≈ 12 min, `git checkout` ≈ 2 min sur ce poste.
- Un `index.lock` périmé bloque les `checkout` (rencontré une fois, retiré).
- `python3` met ~4 min à s'initialiser au premier appel de la session.
- `gh pr checks` **ment sur `cancelled` et sur les checks périmés** : toujours lire le job.
