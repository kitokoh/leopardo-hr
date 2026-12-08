# QA Session — Expert 14 (2026-08-15) — version consolidée

> Fusion de deux rapports complémentaires sur la même session (round 1 mergé sur main,
> round 2 via PR #4279). Les deux rapports sont conservés intégralement ci-dessous.

# QA Session — Expert 14 (2026-08-15)

> Audit 360° + consolidation + implémentation. Spec-kit : `.specify/features/4035-signupform-flaky-test/` et `.specify/features/3971-web-offline-tests/`.

## Exécution

### Phase 1 — Audit (constats vérifiés)

| Constat | Preuve | Statut |
|---|---|---|
| **SignupForm.test.tsx flaky sur main** — « polls pending → ready » échoue ~1 run/8 en suite complète | `npx jest` ×8 (instrumentation : `startTracking` s'exécute mais l'étape tracking ne monte jamais) | NOUVEAU → issue **#4035** + fix |
| **web-offline zéro test** — workflow « lint + build + tests » sans test, `package.json` sans script test | `.github/workflows/web-offline-ci.yml` + `front/web-surfaces/web-offline/package.json` | NOUVEAU → issue **#3971** + fix |
| Vitrine lint/tsc/tests : verts sur main après fix #4035 | `npm run lint`, `npx tsc --noEmit`, `npm test` (351 tests) | ✅ positif |
| Admin lint/build : verts | `npm run lint`, `npm run build` | ✅ positif |
| web-offline lint/tsc/build : verts | idem | ✅ positif |
| Kiosk : 27 tests pytest verts | `pytest tests/` | ✅ positif |
| Gardes dev-hub (hygiene, manifest routes, firebase, canonical) : vertes | exécution locale des 6 gardes | ✅ positif |
| API : plus de fuite `getMessage()` résiduelle (plateforme incluse) | grep statique | ✅ positif (pattern #3725 respecté) |
| OpenAPI drift : connu et documenté | `check-openapi-route-coverage.py` | connue → #2638/#2675/#3233 |
| Factories `@extends` #3830 : déjà mergé par agent parallèle (a2163848) | rebase → « patch already upstream » | fermé (doublon) |
| #3819 PHP 8.4 : déjà traité (composer.json `^8.4.1`, issue fermée) | code + issue | fermé |

### Phase 2 — Consolidation

- **#3811 (races check-then-create, 6 sites)** : implémenté (migration index unique `commissions_payment_id_unique`, catch 23505 ×6, tests de course par hook Eloquent `creating`), PR **#3849 MERGÉE** dans main (0e5a31ab).
- **#3830 (7 factories sans `@extends`)** : implémenté puis **PR fermée comme doublon** — le fix identique a été mergé par un agent parallèle (a2163848). Protocole anti-doublon #2400 appliqué (commentaire de renvoi).
- **#4035 (flaky SignupForm.test.tsx)** : causes racine instrumentées (AnimatePresence `mode="wait"` + RAF réelle capturée par framer-motion au chargement du module → fake timers impuissants ; `userEvent.click` sous fake timers intermittemment avalé). Fix test-only (mock framer-motion local, `fireEvent` synchrone, ordre employees-avant-role) → **12/12 runs verts**. PR **#4039**.
- **#3971 (web-offline zéro test)** : extraction `src/lib/edge-health.ts` + `public/sw-strategies.js` (importScripts), 22 tests Vitest, étape `npm test` dans `web-offline-ci.yml`. PR **#4062**.

### Phase 3 — Implémentation des constats d'audit

Couvert par les fixes #4035 et #3971 ci-dessus (specs spec-kit créées pour les deux), plus :

- **#3951 (double POST trial guided_trial → 2 tenants sandbox)** : dédup des lignes `trial_provisionings` pending (réutilisation du token, catch 23505, index unique partiel `(email) WHERE status='pending'`, migration 2026_08_15_000012). PR **#4074** + tests `TrialProvisioningDedupTest` (3 scénarios). Complémentaire de #3945 (anti-énumération, cas manager).
- **#4044 (renderer HttpException getMessage brut)** : déjà implémenté et fermé par un agent parallèle (branche `fix/3810-exception-renderer` mergée) — vérifié sur main. Pas de doublon.

## Rebase / résolution de conflits

- `fix/4035-signupform-flaky-test` : rebasé sur main (orchestrateur), mergeable.
- `fix/3971-web-offline-tests` : rebasé sur main après le merge #4061 (conflit CHANGELOG absorbé), mergeable.

## Notes pour les prochaines sessions

- CI GitHub Actions toujours en saturation : les PRs restent `blocked` le temps que les checks requis passent — ne pas confondre avec un vrai blocage.
- Le backlog se renouvelle très vite (86+ issues ouvertes, numérotation ~4040) — toujours vérifier branches+PRs avant de claim (protocole #2400).
- `jest.useFakeTimers()` en milieu de suite + framer-motion = piège connu (voir fix #4035) ; pour les composants animés, mock framer-motion local ou pragma jsdom.


---

# Session QA expert14 — 2026-08-15 (audit 360° + drain)

Bilan de session agent : audit global, spécifications, implémentations, triage.

## 1. Phase 1 — Audit 360° (5 surfaces, lecture seule)

| Surface | Méthode | Résultat |
|---|---|---|
| API Laravel (714 routes) | Scout + revue manuelle | Pas de P1 ; 1 fail-open webhook (P2), jobs sans tries (P2, complément #3600), drift OpenAPI, i18n FR, races résiduelles |
| Vitrine Next.js | Scout | P1 vitest (déjà en PR #3802), SEO/sitemap/canonical, i18n ?lang=, a11y, ~700 lignes mortes (déjà #3808) |
| Admin Vue | Scout | glass-bg jamais défini (17 usages), 8 boutons sans aria-label, coquilles FR, doublons MetricCard |
| Mobile Flutter ×6 apps | Scout | P1 manifest HR (#3826, déjà en PR), FCM stubs (#3152), 18 écrans orphelins (#3812), l10n mort, dio.download ×12 |
| CI/CD, edge, kiosk, docs, render.yaml | Scout + probes live | deploy-main cancel-in-progress jamais actif, mobile-distribute URL prod morte (NXDOMAIN), e2e « staging » = prod, worker sans queue `documents`, APP_KEY désynchronisé, edge healthcheck faux chemin |

## 2. Issues créées (22, #3888→#3909) — méthode spec-kit (problème/impact/critères)

- API : #3888 (fail-open → fail-closed), #3889 (token.refresh), #3890 (SAML stub), #3891 (ContractController), #3892 (endpoint mort), #3893 (casts), #3894 (fillable audit), #3895 (race slug), #3896 (RBAC route).
- Web : #3897 (hygiène build), #3898 (icônes PWA), #3899 (a11y résidus).
- Admin : #3900 (glass-bg), #3901 (a11y), #3902 (raccourcis morts), #3903 (i18n).
- CI/Ops : #3904 (deploy-main dedupe), #3905 (URL prod mobile), #3906 (staging=prod), #3907 (worker/APP_KEY), #3908 (healthcheck edge), #3909 (docs PLAN_ACTION2).

## 3. Phase 2/3 — Implémentations livrées (12 mergées / en PR)

| Issue | Correctif | PR | État |
|---|---|---|---|
| #3888 (P2 api, sec) | `/marketing/leads` fail-closed (503 sans secret) + test | #3974 | ✅ merge |
| #3893 (P3 api) | casts Eloquent 3 modèles Attendance | #3976 | ✅ merge |
| #3894 (P3 api) | TaxRateChangeLog $fillable allowlist + test | #3978 | ✅ merge |
| #3900 (P2 admin) | glass-bg défini dans le design system, 7 vues corrigées | #3995 | ✅ merge |
| #3901 (P2 admin, a11y) | aria-label sur 8 boutons icône-only | #3999 | ✅ merge |
| #3904 (P2 ci) | deploy-main cancel-in-progress réel (par SHA) | #4003 | ✅ merge |
| #3907 (P2 ops) | worker queue `documents` + APP_KEY `fromService` | #4008 | PR ouverte |
| #3905 (P1 ops) | mobile-distribute URL prod → onrender live | #4012 | PR ouverte |
| #3906 (P2 ci) | e2e-staging → « Prod Smoke » honnête | #4013 | PR ouverte |
| #3903 volet 1 (P2 admin) | coquilles FR (Paramètres/Télécharger/Terminé/Échec) | #4015 | PR ouverte |
| #3891 (P3 api) | ContractLifecycleAction + ContractPolicy branchée + 7 tests | #4025 | ✅ merge |
| #3890 (P3 api) | SSO SAML — gate `SAML_ENABLED` explicite + test | #4040 | PR ouverte |
| #3909 (P3 docs) | liens PLAN_ACTION2 repointés vers docs/archive/ (9 réf.) | #4037 | PR ouverte |
| docs | session expert14b (ce document) | #4031 | PR ouverte |

## 4. Triage & anti-doublon (protocole #2400)

- **#3895 cédé** : branche canonique `fix/3895-trial-slug-race` (kitokoh-qa) — mon PR #3989 créé sur leur tête ; commentaire de revue (retry ≤5, pattern 23505 conforme) ; PR #3989 couvre aussi #3898/#3908 (scope élargi documenté).
- **#3902 fermé (déjà corrigé)** : CommandPalette/Alt+R nettoyés par le merge #3837 (#3272).
- **#3915 fermé (déjà corrigé)** : 0 référence `/leaves` dans tout le codebase.
- **#3881 fermé (déjà corrigé sur main)** : renderer `AuthenticationException` standardisé (bootstrap/app.php:224, #2653) — prod stale v4.23.5.
- **#3882/#3879 triés** : symptômes prod stale → garder ouverts, vérifier après déploiement (#3767) + smoke prod (#3771).
- **#3897/#3899/#3889/#3896/#3892** : cédés (branches/PRs d'autres agents — #4002, #4006, #3993…).

## 5. Leçons

- Le **nom de branche EST le lock** : vérifier `branches` AVANT de créer une branche, même juste après avoir créé l'issue (collision #3895 malgré un check 5 min avant).
- Les **merge-bots** des autres agents fusionnent les PRs vertes toutes les ~75 s : pousser tôt, rebaser souvent, garder les PRs petites.
- Le **CHANGELOG** est une zone de merge conflictuel constant : insérer sous `## [Unreleased]` juste après l'en-tête, re-vérifier à chaque rebase.
- Les issues « prod stale » (500 sur endpoints) sont le symptôme #1 de la journée : vérifier le code sur main avant de créer/corriger — souvent déjà fixé, il manque juste le déploiement (#2812/#3767).

---

# Continuation 2026-08-16 (round 2 — drain supplémentaire)

## PRs mergées (7)

| Issue | Correctif | PR |
|---|---|---|
| #4181 (P3 admin, sec) | jeton d'impersonation plus jamais dans un toast (clipboard échoué → message générique) | #4254 ✅ |
| #4178 (P3 web) | /integrations : lien Documentation → /api-explorer (surface réelle du contrat) | #4260 ✅ |
| #4095 (P3 web) | dashboard : e2e désambiguïsé (.first()) + libellé « Employés » honnête | #4261 ✅ |
| #4243 (P1 api, tests) | SmartAttendanceFlowTest : DDL MySQL supprimé (12 tests Feature rouges réparés) | #4263 ✅ |
| #4189 (P1 admin) | FleetView : test Playwright anti session-kill validé localement (10/10 specs verts) + matrice RBAC | #4273 ✅ |
| #4180 (P3 api) | liens App Store placeholder retirés — superseded par #4227 (canonique mergée) | #4256 (fermée, contenu livré) |
| #4176 (P3 web) | cartes /careers sans affordance cliquable — superseded par #4231 (canonique, va plus loin : vrais liens) | #4258 (fermée) |

## En vol

- #4197 (P2 mobile, i18n) : `deviceIntlNumberLocale` (core) + 6 sites paie + garde CI `check-mobile-number-locale.sh` — PR #4276 (CI Flutter).

## Triage & cessions

- **Cédé** (branches canoniques d'autres agents posées entre mon check et mon push — leçon : pousser le claim marker dans la SECONDE qui suit le checkout) : #4169, #4209, #4188, #4177, #4202, #4192, #4191, #4190 (celui-ci relâché volontairement : sans runtime PHP, documenter 56 schémas = les deviner — le doc du repo le déconseille).
- **Fermé avec preuve** : #4235 (déjà corrigé sur main, commit 583fc242).
- **Refusé** : #4101 (e2e admin ignorés — exige un backend réel seedé, hors sandbox).

## Leçons round 2

1. **La fenêtre de collision est ~2 min** : entre le check « FREE » et le push, 3 issues m'ont été soufflées. Protocole gagnant : self-assign → checkout → commit vide → push (4 commandes en une rafale), PUIS implémenter.
2. Les **merge-bots ferment les PRs doublons** (« superseded by #XXXX ») — contribuer sur la branche canonique quand elle existe.
3. Les **branches distantes disparaissent après merge** : le signal « branche absente » ne veut PAS dire « issue libre » — vérifier l'état de l'issue + les PRs ouvertes.
4. Playwright local : `--disable-gpu --no-sandbox` + serveur pré-buildé en tâche de fond (le webServer intégré timeout sur les gros builds).
