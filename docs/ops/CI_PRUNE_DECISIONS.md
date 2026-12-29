# Élagage CI — décisions et mesures (2026-10-30)

## Addendum du 2026-12-24 — réconciliation Worker sans republication (#10708)

Le plafond passe ponctuellement de 93 à 94 avec
`.github/workflows/reconcile-cloudflare-surface.yml`. Cette exécution
`workflow_dispatch` vérifie un Worker déjà actif, lit sa version et son trafic
et lance un smoke public GET; elle ne dispose d'aucun chemin de publication
Cloudflare. La garder séparée de `deploy-prod.yml` évite qu'une réconciliation
après un smoke rouge puisse relancer un build ou un déploiement. Elle ne crée
aucun run de PR. Le budget reste sous la cible de regroupement de 60 workflows.

Contexte : la file GitHub Actions a saturé à plusieurs reprises (jusqu'à 102 runs
`queued`). Le diagnostic des sessions précédentes a traité la boucle
(`pr-external-checks-report`) et les deux plus gros jobs non filtrés
(`coverage-gate`, `mobile-smoke`). Ce document couvre l'analyse **complète** des
89 workflows restants et les décisions prises — y compris celles de ne rien faire.

## Mesure de départ

| Constat | Valeur |
|---|---|
| Fichiers workflow | 89 |
| Déclenchés sur `pull_request` | 51 |
| dont **sans filtre `paths`** | **11** |
| dont avec filtre `paths` | 40 |

Un seul non-filtré ne signifie pas un seul problème : la durée compte autant que
la fréquence. Mesure sur les 30 derniers runs de chaque workflow non filtré :

| Workflow | Runs | dont PR | moyenne | **médiane** |
|---|---|---|---|---|
| `openapi-ci` | 30 | 29 | 953 s | **396 s** |
| `fix-feat-ratio-guard` | 30 | 30 | 717 s | **400 s** |
| `pr-issue-guard` | 30 | 30 | 736 s | **378 s** |
| `merge-quota-guard` | 30 | 27 | 415 s | 47 s |
| `secret-scan` | 30 | 19 | 226 s | 54 s |
| `architecture-check` | 30 | 16 | 202 s | 200 s |
| `merge-health-ci` | 30 | 19 | 206 s | 40 s |
| `repo-hygiene-guard` | 30 | 19 | 184 s | 12 s |
| `cleanup-orphan-runs` | 30 | 25 | 171 s | 18 s |
| `actionlint` | 30 | 16 | 68 s | 68 s |
| `pr-external-checks-report` | 30 | 7 | 14 s | 13 s |

## Décisions

### Modifiés dans cette PR

**`fix-feat-ratio-guard`** — `synchronize` retiré (→ `edited`).
Le job checkout `github.event.pull_request.base.sha` et analyse `git log` sur
cette fenêtre : **le head de la PR n'est jamais lu**. Un push ne peut donc pas
changer le verdict — seuls les commits de `main` le peuvent. Rejouer à chaque
push coûtait ~400 s de médiane pour une réponse identique.
`edited` est conservé car une édition accompagne légitimement un changement de
cadence.

**`pr-issue-guard`** — `synchronize` retiré (→ `edited`).
Les deux gardes n'appellent que `gh pr list/view --json title,body`. Aucun accès
au diff, aucun fichier du dépôt lu. ~378 s de médiane par push pour un verdict
inchangé.

Gain : **~13 min de runner par push de PR**, sans retirer une seule vérification.

### Volontairement NON modifiés

**`openapi-ci`** (396 s de médiane, `pull_request:` nu). L'absence de filtre est
**délibérée et documentée** (`DoD #5280`) : une dérive peut venir des
`schemas/refs`, donc le contrat doit être vérifié sur chaque PR. Filtrer
retirerait une garantie écrite. Candidat à une décision de mainteneur, pas à un
changement d'agent.

**`architecture-check`** — porte 3 des 4 checks requis (PHPStan Strict, Module
Structure Validator, Frontend ESLint). Sans filtre, et **doit le rester** : un
check requis qui ne se déclenche pas ne rapporte aucun check-run, ce qui rend la
PR définitivement non-mergeable (c'est exactement la panne de #9035).

**`actionlint`** — porte le 4ᵉ check requis. Même raison. 68 s, négligeable.

**`merge-quota-guard`**, **`repo-hygiene-guard`**, **`merge-health-ci`**,
**`secret-scan`**, **`cleanup-orphan-runs`** — transverses par nature (quota de
merges, artefacts interdits, cohérence LFS, secrets, runs orphelins) et bon
marché en médiane (12–54 s). Aucun gain réel à les filtrer.

**`pr-external-checks-report`** — déjà corrigé par #9065, 13 s de médiane.

## Ce qui reste ouvert

Les 51 workflows `pull_request` restants sont déjà filtrés à 40/51. Un élagage
plus large (passage en `workflow_dispatch` ou `schedule`) relève d'une décision
de mainteneur : il faut arbitrer entre couverture et coût, ce qu'un agent ne
peut pas trancher à la place du propriétaire.

## Note sur les 7 runs `queued` persistants

Ils ne sont pas une saturation : ce sont des entrées fantômes de branches
supprimées en septembre (noms de workflow qui n'existent plus dans le dépôt).
Elles ne consomment aucun runner, `in_progress=0`, et l'API refuse leur
annulation (HTTP 409). Elles n'affectent aucune PR.

---

## Surfaces front à faible activité — décision requise (audit 2026-12-04)

Six surfaces front coexistent dans le monorepo, avec des niveaux d'activité qui
diffèrent de deux ordres de grandeur. Chacune consomme des minutes CI et de la
surface de maintenance. Aucune décision écrite ne dit lesquelles sont
maintenues, gelées ou archivées — donc toutes sont traitées comme maintenues,
y compris celles qui ne bougent presque plus.

| Surface | Commits 30 j | Dernier commit | CI dédiée | Minutes CI / 30 j |
|---|---:|---|---|---:|
| `front/web` | 100+ | 2026-12-04 | `web-marketing-ci.yml` | — |
| `front/mobile_apps` | 100+ | 2026-12-04 | `mobile-apps-ci.yml` | — |
| `front/admin-dashboard` | 74 | 2026-12-04 | `web-ci.yml` | — |
| `front/web-offline` | 10 | 2026-12-04 | `web-offline-ci.yml` | 105 |
| `front/zkteco-kiosk` | 3 | 2026-12-01 | `kiosk-ci.yml` | 58 |

Les deux premières sont clairement actives. Les deux dernières posent question.

Décision à prendre, par surface : **maintenue** (CI + dépendances à jour,
figure au README), **gelée** (`workflow_dispatch` seul, dépendances figées,
mention « gelé, pas de support ») ou **archivée** (sortie du monorepo).

| Surface | Décision | Date | Par |
|---|---|---|---|
| `front/zkteco-kiosk` | _à trancher_ | | |
| `front/web-offline` | _à trancher_ | | |

Non tranché ici volontairement : c'est un arbitrage **produit** (ce que l'équipe
veut supporter commercialement), pas technique. Le coût de l'inaction est en
revanche mesuré ci-dessus.

---

## `e2e-staging.yml` — désactivé volontairement, écart assumé (audit 2026-12-04)

Dernier run : **2026-09-20**. Le déclencheur `workflow_run` est commenté dans le
fichier, avec la raison écrite en clair (#7846) : faute de staging provisionné
(#1485/#7256), ce workflow lançait Playwright **contre la production** free-tier
Render après chaque déploiement de `main` — 5 119 runs cumulés, 429 et latence
infligés à la prod, échecs récurrents.

**Il ne doit donc pas être réactivé en l'état.** Le réactiver reproduirait
exactement l'incident qu'il a causé. La recommandation d'audit « rétablir
e2e-staging » était erronée sur ce point : le problème n'est pas que le workflow
soit arrêté, c'est qu'il n'existe **aucun environnement de staging** pour le
faire tourner sans toucher la prod.

L'écart réel, à assumer explicitement :

- **Aucun smoke test automatique post-déploiement** ne couvre aujourd'hui `main`.
  `deploy-main.yml` vérifie `/api/v1/health` (version + SHA), ce qui détecte un
  déploiement raté mais pas une régression fonctionnelle.
- Le smoke prod reste **exécutable à la demande** (`workflow_dispatch`), ce qui
  est le bon compromis tant qu'il n'y a pas de staging.

Pour rétablir un déclenchement automatique, il faut d'abord **provisionner un
staging** et poser `vars.STAGING_API_URL` / `vars.STAGING_ADMIN_URL` /
`vars.STAGING_WEB_URL`, puis décommenter le bloc `workflow_run` en vérifiant
qu'il pointe le staging et non la prod. Tant que ce n'est pas fait, laisser
désactivé est le comportement correct.
