# Branch Protection — main

> **Document canonique** (fusion 2026-09-20, issue #7843) : ce fichier
> `.github/BRANCH_PROTECTION_REQUIRED.md` est désormais la source de vérité
> documentaire, synchronisée avec le référentiel machine de la garde #2011
> (`dev-hub/tools/branch-protection-canonical.json`). Le fichier racine
> `BRANCH_PROTECTION_REQUIRED.md` n'est qu'un renvoi vers celui-ci.
>
> **Mise à jour : 2026-09-16 (issue #7480)** — le référentiel machine
> `dev-hub/tools/branch-protection-canonical.json` listait encore 5 contexts
> (`Backend Coverage` inclus) alors que la protection réelle en a 4 depuis #7096 :
> la garde #2011 était donc **rouge en permanence**, et son message de remédiation
> invitait à rejouer le canonique — c'est-à-dire à annuler #7096. Canonique
> resynchronisé, et invariant « un check tiers n'est jamais requis » ajouté
> (garde + self-test). Conduite à tenir sur un check tiers en échec :
> `docs/ops/CHECKS_TIERS_QUOTA.md`.
>
> **Mise à jour : 2026-09-09** — état vérifié via l'API GitHub (audit PM + saturation CI #6928) ;
> le référentiel machine de la garde #2011 (`dev-hub/tools/branch-protection-canonical.json`) est
> synchronisé sur cet état. Référence : audit ratio fix/feat (5.24 → cible ≤ 2.5), post-audit 2026-08-26.
> Correction 2026-09-09 (issue #7096) : la liste des checks requis passe de 5 à **4** — le check
> `Backend Coverage` n'est **pas** requis au merge (fast-path #6928) mais reste exigé à la release.

---

## État actuel de la protection

| Paramètre | Valeur |
|---|---|
| `enforce_admins` | **✅ true** (activé le 2026-08-26) |
| `strict` (branche à jour avant merge) | ❌ false (désactivé — voir §Historique) |
| `required_approving_review_count` | 0 sur `/protection` — **la revue obligatoire est portée par le ruleset, voir §Ruleset** |
| `dismiss_stale_reviews` | true |
| `allow_force_pushes` | false |
| `allow_deletions` | false |

## Ruleset — revue obligatoire (issue #9980)

> **Constat d'audit (2026-11-27)** : `required_pull_request_reviews` était `null`
> sur `/protection`. Les entrées CODEOWNERS étaient donc **purement
> documentaires** (`require_code_owner_reviews: false`), et le tableau
> ci-dessus renvoyait la revue à une « Roadmap » jamais exécutée. Un dépôt qui
> vend de la paie et de la facturation mergait sur `main` sans qu'aucune
> relecture ne soit exigée — le token utilisé pour l'audit avait d'ailleurs les
> droits `admin` complets.

La revue obligatoire est désormais portée par un **ruleset de dépôt**, pas par
`/protection` : ce sont deux mécanismes distincts, et `/protection` ne voit pas
les rulesets.

| Paramètre | Valeur |
|---|---|
| Nom | `main — revue obligatoire sur zones sensibles` |
| Cible | `refs/heads/main` |
| `enforcement` | `active` |
| `required_approving_review_count` | **1** |
| `require_code_owner_review` | **true** |
| `required_review_thread_resolution` | true |
| `dismiss_stale_reviews_on_push` | true |
| `required_linear_history` | true |
| `deletion` / `non_fast_forward` | interdits |
| `bypass_actors` | RepositoryRole **admin**, mode `pull_request` |

**Pourquoi un bypass admin, et pourquoi ce n'est pas un trou.** Le dépôt n'a
qu'un mainteneur humain (`@kitokoh`). Sans bypass, il ne pourrait plus merger
ses propres PR et le dépôt serait bloqué. Le mode `pull_request` est le point
essentiel : le bypass ne permet **que** de fusionner une PR existante — jamais
de pousser directement sur `main`, jamais de contourner les checks requis. Dès
qu'un second mainteneur rejoint le projet, retirer ce bypass (voir §Roadmap).

**Vérification.** `dev-hub/tools/check-branch-protection.sh` contrôle
désormais le ruleset en plus de `/protection` : présence, `enforcement=active`,
nombre d'approbations ≥ canonique, `require_code_owner_review=true`. Un token
sans droit `administration:read` reçoit un `::notice::` « NON VÉRIFIÉ » plutôt
qu'un échec — un rouge permanent ne signale plus rien (leçon #3545).

**Recréer le ruleset** (si supprimé par un outil d'administration) :

```bash
curl -X POST -H "Authorization: token $ADMIN_TOKEN" \
  -H "Accept: application/vnd.github+json" \
  https://api.github.com/repos/kitokoh/leopardo-hr/rulesets \
  -d @- <<'JSON'
{
  "name": "main — revue obligatoire sur zones sensibles",
  "target": "branch",
  "enforcement": "active",
  "conditions": { "ref_name": { "include": ["refs/heads/main"], "exclude": [] } },
  "bypass_actors": [
    { "actor_id": 5, "actor_type": "RepositoryRole", "bypass_mode": "pull_request" }
  ],
  "rules": [
    { "type": "deletion" },
    { "type": "non_fast_forward" },
    { "type": "required_linear_history" },
    { "type": "pull_request", "parameters": {
        "required_approving_review_count": 1,
        "dismiss_stale_reviews_on_push": true,
        "require_code_owner_review": true,
        "require_last_push_approval": false,
        "required_review_thread_resolution": true,
        "allowed_merge_methods": ["squash", "merge"] } }
  ]
}
JSON
```

## Checks requis (bloquants sur toute PR → main)

Vérifié via l'API branche protection le **2026-11-26** : **6 contexts requis**.

| Check | Workflow émetteur (PR) | Depuis |
|---|---|---|
| `PHPStan — Strict (Core/Modules/Shared, level 8)` | `architecture-check.yml` | Phase 3 |
| `Module Structure Validator` | `architecture-check.yml` | #5584 |
| `Frontend — ESLint + TypeScript` | `architecture-check.yml` | Phase 1 |
| `actionlint (+ shellcheck)` | `actionlint.yml` | #2131 |
| `Hygiene Guards (env, migrations, pays)` | `architecture-check.yml` | 2026-11-26 |
| `Statut de distribution cohérent` | `mobile-distribution-status-guard.yml` | 2026-11-26 |

> **Deux checks ajoutés le 2026-11-26, et pourquoi.** `Hygiene Guards` échouait à
> chaque push sur `main` **sans être requis** : `main` cassait donc en silence
> (dérive `ARCHITECTURE_STATUS.md`). `Statut de distribution cohérent` garde la
> table `mobile-distribution-status.ts` contre une déclaration périmée. Les deux
> tournent sur **toutes** les PR vers `main` (aucun filtre `paths:`) : un check
> requis absent d'une PR resterait indéfiniment en « Expected » et bloquerait la
> fusion sans qu'aucun job ne tourne.

> **Note — `Ratio fix/feat (cible ≤ 2.5)`** (`fix-feat-ratio-guard.yml`, créé 2026-08-26) : signal fort
> mais **non requis au merge** — il ne fait pas partie des 6 contexts requis ci-dessus et n'a jamais
> été ajouté aux required status checks (voir §Règles du garde ratio fix/feat).

> **Backend Coverage — PAS requis au merge, exigé à la release.** `Backend Coverage
> (PHP 8.4 + PostgreSQL 16)` (`coverage-gate.yml`) a été retiré des checks requis au merge
> lors du fast-path anti-saturation (#6928, correctifs 2026-09-08/09). Il reste **exigé par
> `release.yml`** sur le commit taggé (liste des checks requis à la release : Backend Coverage
> ≥ 65 % backend, ≥ 80 % Payroll via `payroll-ci.yml`). Un agent/PM ne doit donc pas croire que
> le coverage bloque le merge (il est informatif) ni ignorer qu'il bloque la release (vrai).
> Le job `flutter-analyze` suit le même régime (fast-path #6928, non requis au merge).
>
> **Checks tiers jamais requis (issue #7480).** Les checks posés par une
> application tierce — `Vercel` / `Vercel Preview Comments` (app 8329),
> `Cloudflare Pages` / `Workers Builds: gestionemploye`
> (app 85455), revue de sécurité externe — dépendent d'un **quota ou d'un
> abonnement**, pas du code. Ils ne doivent **jamais** entrer dans
> `required_status_checks` : un quota épuisé bloquerait alors une PR saine.
> L'invariant est vérifié par `dev-hub/tools/check-branch-protection.sh`
> (clé `third_party_checks_never_required` du canonique) et par son self-test.

### Sémantique exacte d'un check requis vert (#7269)

Les 3 checks portés par `architecture-check.yml` sont **pilotés par les chemins modifiés**
(`detect-changes` : `^api/` → `api_changed`, `^front/web-surfaces/web-tenant-showcase/` → `web_changed`). Un vert ne signifie
donc pas toujours « l'analyse a tourné » :

| Situation | Analyse exécutée | Ce que garantit le vert |
|---|---|---|
| Des fichiers `api/` sont modifiés | oui (PHPStan strict, Module Structure) | le code **a été analysé** |
| Aucun fichier `api/` modifié | non (non applicable) | **le gate a rendu un verdict explicite** (`api_changed=false`) — pas « l'analyse a réussi » |
| Le gate ne rend aucun verdict | non | **impossible** : une assertion placée en tête de chaque job requis échoue si `detect-changes` ne produit pas exactement `true`/`false` (#7269) |

Conséquence pratique : une PR front-only ou docs-only peut afficher ces checks **verts sans qu'aucune
analyse PHP n'ait tourné**. C'est volontaire (économie de runners — saturation documentée dans
`docs/infra/02_alignement/CI_SATURATION.md`) et c'est désormais **explicite** (log `::notice::` dans
le job) et **non contournable par accident** (verdict obligatoire). L'alternative — faire tourner
PHPStan sur tous les commits — a été écartée le 2026-09-13 : elle aggrave la famine de runners,
dont le coût dépasse le bénéfice d'un contrôle non applicable.

Ne pas confondre avec un feu vert sur le code : le seuil réel de validation PHP reste
`Tests - Leopardo` (sans gate de chemins) et, à la release, `Backend Coverage`.

## Règles du garde ratio fix/feat

Le workflow `fix-feat-ratio-guard.yml` calcule le ratio `nb_commits_fix / nb_commits_feat`
sur une fenêtre glissante (défaut 30 jours). Variables de pilotage :

| Variable repo (`vars.*`) | Défaut | Rôle |
|---|---|---|
| `FIX_FEAT_RATIO_DAYS` | `30` | Fenêtre d'analyse (jours) |
| `FIX_FEAT_RATIO_WARN` | `2.5` | Seuil d'avertissement visible (non bloquant) |
| `FIX_FEAT_RATIO_MAX` | `3.5` | Seuil de blocage (PR ne peut pas merger) |

### Phase de calibration (2026-08-26)

Le garde tourne en mode **warning uniquement** (`FIX_FEAT_RATIO_ENFORCE=false`).
Il mesure et affiche le ratio sans bloquer les PRs.

**Activation du verrou** : quand `ratio(main, 30 jours) < 3.5` durablement :
1. _Settings → Variables_ → ajouter `FIX_FEAT_RATIO_ENFORCE=true`
2. Ajouter `Ratio fix/feat (cible ≤ 2.5)` dans les required status checks via l'API

### Protocole si le garde est bloquant

1. Vérifier le ratio : `git log --since="30 days ago" --pretty=%s | grep -c "^fix"` vs `grep -c "^feat"`
2. Implémenter des features du backlog pour rééquilibrer la fenêtre.
3. Si urgence sécurité : élever `FIX_FEAT_RATIO_MAX` via _Settings → Variables_ sans modifier de code.

---

## Historique des changements

| Date | Changement | PR/Issue |
|---|---|---|
| 2026-11-26 | `Hygiene Guards (env, migrations, pays)` et `Statut de distribution cohérent` ajoutés aux checks requis ; `strict` passé à `false` (alignement sur l'état réel) | #2011 |
| 2026-08-26 | `enforce_admins=true` activé ; garde `Ratio fix/feat` créée en **signal fort non requis** (jamais ajoutée aux required checks) | Audit post-sprint |
| 2026-08-26 | `merge-quota-guard.yml` créé (#5634) — quota journalier signal fort | #5634 |
| Phase 2 | 5 checks initiaux (Coverage, PHPStan, Modules, Frontend, Actionlint) | — |

---

## Roadmap protection (décisions PM requises)

- [x] `required_approving_review_count: 1` — **fait le 2026-11-27 (#9980)** via
      ruleset (voir §Ruleset). Le champ `/protection` reste à `null` : c'est le
      ruleset qui porte la règle.
- [x] `required_linear_history: true` — **fait le 2026-11-27 (#9980)** via ruleset.
- [ ] **Retirer le bypass admin du ruleset** dès qu'un second mainteneur humain
      rejoint le projet (`bypass_actors: []`). Tant qu'il n'y a qu'un
      mainteneur, le retirer bloquerait tout merge.
- [ ] Merge Queue GitHub — **non configurée** (vérifié 2026-09-05 : 0 ruleset) ; à activer quand >15 PRs/jour régulièrement

---

### Portes qualité & sécurité exécutées sur chaque PR (non bloquantes au merge, mais surveillées)

- **CodeQL (Actions)** — analyse de sécurité du code (workflow `codeql.yml`, hebdomadaire + PR)
- **Backend Quality (Pint + PHP Syntax + PHPStan/Larastan)** — formatage Pint + lint PHP + analyse statique diff-scopée (workflow `tests.yml`)
- Backend Security (Composer Audit) — audit des dépendances
- TruffleHog Secret Scan — détection de secrets
- Dependency Review (PR Security)
- Semgrep OSS
- Governance Gates (changelog + canonical files) — `dev-hub/tools/check-governance.ps1`
- OWASP ZAP Baseline (non bloquant, flag `-I`)
- Ratio fix/feat (`fix-feat-ratio-guard.yml`) — signal fort, non requis

> Les portes ci-dessus s'ajoutent aux 6 required checks ; seuls les 6 required
> checks bloquent effectivement le merge (protection réelle, cf. garde #2011).
