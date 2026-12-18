# Mission 2026-12-09 → 10 — état final

`main` local = `origin/main` = **`e02cec2f88`**. 0 branche locale hors `main` à terme
(`feat/distinct-vertical-brands-and-domains` et `fix/10487-architecture-status` restent : voir §4).

## 1. PRs créées et mergées dans cette mission

| PR | Objet | Merge commit |
|---|---|---|
| #10490 | revue de #10488 : `AbortSignal` partagé (un signal est à usage unique), ordre des imports, CHANGELOG | `16515cec78` |
| #10492 | `Governance Gates` : registre de scénarios mobile | `863fd59ec8` |
| #10493 | #10458 : 4 chaînes FR de l'écran de démarrage via l10n | `1f1e2a50fe` |
| #10494 | correctif de #10493 : les clés vont dans `shared/i18n/locales/` (sinon le sync les efface) + garde runtime sur les clés | `61e36575d4` |
| #10495 | catalogue : 21 canaux mobiles déclarés explicitement + garde pilotée par le catalogue | `5a9926cd9e` |
| #10496 | garde anti-boucle `proxy.ts` + URL dashboard du E2E + test de la garde | `e02cec2f88` |

Issues fermées avec preuve de code : **#10448, #10449, #10452, #10406, #10312, #10458, #10495**.
PRs fermées en renvoi : **#10484** (doublon de #10488), **#10480** (contenu dans #10485).

## 2. Deux défauts silencieux trouvés en route (et corrigés)

### a) Un sync i18n efface une clé ajoutée au mauvais endroit
`sync-mobile.js` **régénère** les ARB depuis `shared/i18n/locales/`. #10493 avait écrit les clés
directement dans les ARB → le run suivant les a effacées → `git diff --exit-code` rouge sur `main`.
C'est la leçon **#10100** d'`AGENTS.md`, appliquée à l'envers. Correctif : #10494.

### b) Une garde de contrat exigeait le texte français
`validate-mobile-runtime-smoke.ps1` cherchait les littéraux `Continuer` et
`Ouverture de votre espace...` dans `startup_gate.dart` : la garde « anti écran noir »
**interdisait** de traduire l'écran. Elle porte maintenant sur les 4 clés l10n (plus strict).

### c) Le catalogue annonçait une app sur la base d'un silence
`MOBILE_DISTRIBUTION_STATUS` ne déclarait que les canaux **en échec**/**inconnus**. Un slug absent
valait `ok` par défaut. Mesure : le run `48393022533` sort **4 jobs verts**
(`Distribute employee/manager/hr/platform_admin to Firebase`, `Build release APK = success` pour les 4)
et la table n'en déclarait **aucun**. Historique : `490f56cd03` (07/12 05:03) les déclare `failed`,
`34cca17471` (07/12 17:38) les **retire** au motif « run 47849880102 vert » — mais `employee`,
`manager` et `hr` y étaient aussi `success` avec un vrai build. Le retrait a donc supprimé la
déclaration sans que le canal cesse d'être sain. Correctif #10495 : 21 canaux déclarés, plus un test
piloté par le catalogue qui refuse tout slug servi par `mobileTargets()`/`nativeSoon()` sans
déclaration (il a trouvé `restaurant-server` et `travel-agent`).

## 3. Le seul rouge restant de `main` : `Web Marketing Funnel E2E`

**Symptôme** : `20 failed / 15 passed`, avec **52 erreurs** `net::ERR_NAME_NOT_RESOLVED at
http://localhost:3000/...` — le nom `localhost` ne résout plus.

**Ce qui est établi** :
- Les **6 derniers runs** (5 commits différents, du 2026-12-09 14:57 au 2026-12-10 01:00) donnent
  **exactement** `20 failed / 15 passed` : ce n'est pas du bruit, c'est déterministe.
- La **première** exécution réelle après le dernier vert (`962ff901`, 2026-12-09 15:05) a déjà ce
  symptôme. Les runs entre les deux étaient `skipped` (le job `Web Marketing Build` échouait avant,
  sur un `TS1117` corrigé depuis).
- Le run **vert de référence** `47745612765` (2026-12-07 04:01) exécute **les mêmes 39 tests** avec la
  **même** `NEXT_PUBLIC_API_URL` (`https://leopardo-dev-b.onrender.com/api/v1`) → `39 passed`.
- `DISTINCT` : le run vert logue `backend unreachable` **36 fois** (API dev injoignable) ; le run rouge
  seulement **24**. Le run vert **ne dépend donc pas** de l'API : les tests mockent les routes.

**CAUSE TROUVÉE (2026-12-10)** — `849eb278df` (#10311, ADR-0039 §3 étape 1) a remplacé dans
`front/web/src/proxy.ts` le gate `if (isDashboard && !isValidToken) -> /auth/login` par une
redirection **inconditionnelle** `if (isDashboard) -> 307 vers DASHBOARD_APP_ORIGIN`
(`NEXT_PUBLIC_DASHBOARD_APP_URL`, defaut `https://app.leopardo-rh.com`). `front/web` ne sert plus
`(dashboard)` : le E2E demarre un serveur sur `localhost:3000`, pose le cookie sur `localhost`, et
recoit un 307 vers un domaine qui ne resout pas en CI. Ce n'est pas `localhost` qui ne resout pas,
c'est la **destination** de la redirection.

Trois mesures successives, sur les memes 20 tests et les memes chemins :

| Commit | Symptome | Resultat |
|---|---|---|
| `5a9926cd9e` (main) | 57 `net::ERR_NAME_NOT_RESOLVED` | 20 failed / 15 passed / 4 skipped |
| `92c0fdf276` (surcharge `NEXT_PUBLIC_DASHBOARD_APP_URL=http://localhost:3000`) | 53 `net::ERR_TOO_MANY_REDIRECTS` | 20 failed / 15 passed / 4 skipped |
| `ec1e7cb9bf` (+ garde anti-boucle dans `proxy.ts`) | **0 erreur reseau** | **11 failed / 28 did not run** |

La 2e ligne est la preuve du diagnostic : seule la **destination** a change, les tests et les chemins
sont identiques. La 3e revele le vrai etat du produit — `front/web` repond **404** sur `/dashboard`,
`/payroll`, `/employees`... : les 23 specs authentifies visent des routes deplacees par #10311.
Suivi : **#10497**.

Correctif livre (**#10496**, merge `e02cec2f88`) : garde anti-boucle dans `proxy.ts` (ne pas
rediriger quand la cible est l'origine de la requete), surcharge de l'URL cible dans les 4 etapes
Playwright du job, test qui verrouille la garde, CHANGELOG. `Frontend — ESLint + TypeScript` vert
(2859 tests) apres adaptation de `surface-isolation-identities.test.ts`, qui jugeait le cloisonnement
depuis l'application dashboard elle-meme.

**Prochaine etape** : #10497 — decider du sort des 23 specs authentifies (les porter vers
`front/dashboard`, ou les retirer du job `front/web` en assumant la perte de couverture). Ne pas
assouplir les assertions : elles echouent sur un 404 reel.

## 4. Ce qui reste

- **PR #10487** (`fix/open-issues-2026-12-rebased`) et **#10491** (`fix/10487-architecture-status`) :
  ouvertes, `BLOCKED` par la revue obligatoire. #10491 régénère `ARCHITECTURE_STATUS.md` (1588 → 1590)
  pour débloquer #10487.
- **PR #10485** (`integration/merge-all-2026-12-09`) : ouverte, à rebaser sur `main`.
- **Branche `feat/distinct-vertical-brands-and-domains`** : 3 commits / 119 fichiers absents de `main`.
  Non tranchée (merger ou supprimer).
- **Issues ouvertes** : 22 restantes, dont l'épique Événements (#10283→#10292), l'architecture lourde
  (#10346, #10347, #10465), la distribution mobile (#10450, #10455, #10456 — secrets Play Store),
  et le hors-code (#10411, #10322, #10387).

## 5. Blocage structurel à connaître

`main` exige **une approbation d'un tiers** depuis le 2026-12-08 (ruleset `28205753`,
`required_approving_review_count: 1`, `require_code_owner_review: true`, `CODEOWNERS: * @kitokoh`,
`enforce_admins: true`). Avec un seul compte, GitHub refuse l'auto-approbation (`HTTP 422`). Les
merges de cette mission ont été faits avec `--admin`, sur approbation explicite du propriétaire.
Sans second collaborateur, ce contournement restera nécessaire à chaque merge.
