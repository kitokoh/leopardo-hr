# P02 — Intégration d'un nouvel agent (onboarding sans perte de temps)

> **Statut :** ratifié v1.0 (2026-09-11) — **Dernière revue :** 2026-09-11 — revue mensuelle (dernier jour ouvré)
> **Propriétaire :** gardien technique (parcours) + PM (affectation)
> **Portée :** tout agent (humain ou IA) qui arrive sur le dépôt pour la première fois ou revient
> après une absence. Hors champ : la formation métier RH/paie (voir `docs/payroll/`, compliance pays).
> **Ancrage existant :** `dev-hub/prompts/00_AGENT_QUICK_CARD.md` (2 min),
> `dev-hub/prompts/14_ONBOARDING_AGENT.md`, `docs/architecture/AGENT-START-HERE.md`,
> `docs/CONTEXT/` (01→04), `AGENTS.md`, `.specify/constitution.md`, `docs/QUICKSTART.md`, `docs/archive/DEMARRAGE_RAPIDE.md` (archivé).

## 1. Objet

Faire qu'un agent qui intègre le projet **produise sans se perdre dès sa première session**, en
capitalisant sur l'expérience passée : le temps perdu, les tentatives d'amélioration, les échecs
récurrents déjà documentés. L'échec sans ce protocole est connu et mesuré (cf. `docs/audits/`,
`docs/qa/`, `docs/archive/AGENTS_HISTORIQUE_UTILE.md`) : PRs dupliquées sur une même issue,
migrations en collision, CI saturée, travail sur des docs archivées, promesses non tenues.

## 2. Déclencheurs

- Premier contact d'un agent avec le dépôt (session 0).
- Retour d'un agent après > 7 jours d'absence (re-synchronisation rapide, §4).
- Affectation à un BC jamais traité par l'agent (parcours BC, §5).

## 3. Parcours d'entrée obligatoire (session 0 — < 30 min)

> Séquences déjà rodées ; ce protocole les rend **obligatoires et dans cet ordre**.

1. **Carte de référence** : lire `dev-hub/prompts/00_AGENT_QUICK_CARD.md` (interdits + obligatoires, 2 min).
2. **Loi fondamentale** : lire `.specify/constitution.md` (spec-first, multi-tenant, paie, sécurité).
3. **Guide complet** : `AGENTS.md` — en particulier anti-doublon #2400 (le nom de branche EST le
   lock), affectation par BC, garde migrations #1962/#5431, méthode de gestion de projet (GitHub Issues).
4. **Contexte produit** : `docs/CONTEXT/01..04` puis `docs/REFERENTIEL_PRODUIT/APV.md` (12 Lois) —
   la vision prime sur le code.
5. **Synchronisation + état réel** (jamais supposé) :
   ```bash
   git fetch origin main && git checkout main && git pull && git stash list
   gh pr list --state open            # PRs en cours
   gh issue list --state open --limit 20
   gh run list --branch main --limit 5   # santé CI : main doit être vert
   ```
6. **Vérifier les verrous avant de toucher au code** : branches et PRs existantes contenant le
   numéro d'issue ciblé (protocole #2400) ; sinon **claim** : self-assign + branche
   `fix/<issue>-<slug>` + commit vide de claim.
7. **Environnement local** : `docs/QUICKSTART.md` / `docs/archive/DEMARRAGE_RAPIDE.md` (archivé) ; ne jamais inventer
   de clés — `.env.example` est la référence (parité vérifiée par garde
   `check-env-example-parity.sh`).

## 4. Leçons capitalisées — « ce qui a déjà coûté du temps » (à connaître AVANT de coder)

Tableau des erreurs récurrentes et de leur parade (sources entre parenthèses) :

| Erreur passée | Parade (déjà en place) |
|---|---|
| Deux agents implémentent la même issue (#2333 ×3 PRs, #2329 ×2, constat 2026-08-15) | Claim + marker branch #2400 ; vérifier **toutes** les branches, pas seulement les PRs |
| Collision de préfixes de migrations → `main` rouge pour tous (#1962, 3 occurrences 2026-08-24) | `bash dev-hub/tools/check-migration-basename-collisions.sh` avant push ; n° d'issue dans le nom (#5431) |
| CI saturée par des runs orphelins (#2413) | Annuler les runs orphelins avant de pousser (`cancel-orphan-runs.sh`) ; path filters respectés |
| Travailler sur des docs archivées (`docs/archive/`, `docs/PLAN_ACTION2/`, `PILOTAGE.md`) | Backlog = GitHub Issues uniquement (anti-ghost-close #4859) |
| Secrets/clés inventés ou divergents du réel | `.env.example` + gardes de parité ; registre `docs/deployment/KEYS_A_CONFIGURER.md` |
| Promettre en copie publique une capacité non livrée | Règle d'honnêteté P03 (§3) — précédents #3257, #4202, #3863 |
| PR énorme / périmètre non borné | Seuil 40 fichiers / +2 500 lignes (protocoles GOUVERNANCE) ; découpage par issue |
| Merge sur `main` rouge ou auto-merge | Jamais ; attendre checks requis verts (`BRANCH_PROTECTION_REQUIRED.md`) |
| Patterns mobiles interdits (page noire, `.withOpacity`, cast brut) | Quick card + gardes mobile (`mobile-apps-ci.yml`) |

> Un agent qui découvre une **nouvelle** perte de temps la signale immédiatement : commentaire sur
> l'issue + entrée dans la revue mensuelle (README du présent dossier, §4). C'est ainsi que le
> tableau ci-dessus s'enrichit — la capitalisation est un réflexe, pas une formalité.

## 5. Montée en compétence par paliers (affectation progressive)

| Palier | Conditions | Travail confié | Autonomie |
|---|---|---|---|
| **L1 Découverte** | Session 0 faite | Issues `good_first_issue` (`Agent-Ready`, P2/P3), docs, tests | Exécute ; ne crée pas d'issue sans validation |
| **L2 BC** | 1 BC maîtrisé (cartographie + DoD contexte, cf. `AGENT-START-HERE.md`) | Lot d'issues d'un BC (branche `bc/<code>-<slug>`, protocole `BC_BATCH_BRANCH_PROTOCOL.md`) | Crée des issues du BC (P04), propose des specs |
| **L3 Transverse** | Multi-BC prouvé | Migrations, RBAC/Policies, contrats partagés, CI, i18n transverse | Touche les zones à coordination (`AGENT-START-HERE.md` : interdictions) |
| **L4 Gardien** | Historique de revues | Protocoles, gardes CI, revue mensuelle | Propose/modifie des protocoles (revue mensuelle) |

Règle : **un agent n'est jamais laissé seul en L1** — sa première PR est revue par le gardien
technique ou un agent L3+ ; le contrat de sortie de session (ci-dessous) est exigé dès la L2.

## 6. Contrat de sortie (fin de session / fin de contexte)

Tout agent qui termine une session ou un BC laisse une trace exploitable par le suivant :

1. Issues traitées ↔ PRs mergées ↔ branches supprimées (état réel vérifié, pas supposé).
2. Ce qui reste à faire (issues ouvertes ou commentaire sur l'issue parente).
3. **Enseignements** : ce qui a surpris, ce qui a coûté du temps, ce qui devrait changer
   (alimente P04 §6 et la revue mensuelle).
4. Pour un BC entier : rapport de fin de contexte selon `docs/architecture/AGENT-START-HERE.md`
   (« Rapport attendu en fin de contexte ») — un contexte n'est **jamais** déclaré terminé sur la
   seule fermeture de ses issues fonctionnelles.

## 7. Gardes & indicateurs

- **Existant :** prompts 00 et 14, `AGENT-START-HERE.md`, `good_first_issue.md` (template),
  gardes anti-doublon (`check-issue-claim-unique.sh`, `check-no-claim-marker.sh`),
  `check-issues-left-open-by-merged-prs.sh`, `check-issues-closed-without-merge.sh`.
- **À créer (issues) :** checklist de session 0 versionnée (issue « formaliser la session 0 ») et
  template de « rapport de fin de session » dans `dev-hub/prompts/` (16_SESSION_REPORT).
- **Indicateurs :** temps entre arrivée et première PR mergée (cible : 1 session) ; nombre de PRs
  dupliquées / fermées pour cause de doublon (cible : 0) ; % de sessions avec contrat de sortie.

## 8. Revue mensuelle — questions spécifiques

- [ ] Y a-t-il une nouvelle perte de temps récurrente à ajouter au tableau §4 ?
- [ ] Les prompts d'onboarding sont-ils encore alignés avec AGENTS.md et la quick card ?
- [ ] Les paliers L1→L4 correspondent-ils aux profils réellement actifs ?

## 9. Historique

| Version | Date | Changement |
|---|---|---|
| v0.1 | 2026-09-09 | Création — consolidation des parcours existants + tableau des leçons |
| v1.0 | 2026-09-11 | Ratification — audit de l'état réel du dépôt (registre `REGISTRE_PROTOCOLES.md`) |

## Recette des vitrines Restauration et Voyage

### Décision du 21 décembre : Zeat et Gvoyage

Les noms publics retenus sont **Zeat** pour Restauration et **Gvoyage** pour Voyage. Les identifiants techniques `restaurant` et `travel` et les packs restent inchangés. Les anciennes marques signalées dans le constat décrivent la version observée, pas les noms à employer désormais. Les domaines clients définitifs sont différés ; utiliser les URLs temporaires des Workers.

- [#10643 : liens professionnels et marques](https://github.com/kitokoh/leopardo-hr/issues/10643)
- [#10644 : déploiement Cloudflare ciblé et vérifications publiques](https://github.com/kitokoh/leopardo-hr/issues/10644)
- [#10645 : recette navigateur isolée](https://github.com/kitokoh/leopardo-hr/issues/10645)
- [#10646 : promotion et retour arrière de l'API VDS par digest](https://github.com/kitokoh/leopardo-hr/issues/10646), indépendant du lancement des vitrines.

La [connexion professionnelle Zeat](https://leopardo-dashboard-prod.leopardo-prod.workers.dev/auth/login?vertical=restaurant&profil=principal&lang=fr) et la [connexion professionnelle Gvoyage](https://leopardo-dashboard-prod.leopardo-prod.workers.dev/auth/login?vertical=travel&lang=fr) sur le Worker commun répondent HTTP 200 en GET. C'est une preuve d'accès à l'écran, pas de connexion réussie.

### Les trois preuves à distinguer

| Niveau | Preuve minimale | Ne prouve pas |
| --- | --- | --- |
| Déploiement | SHA, exécution CI et identifiant du déploiement par application | Que le domaine client dessert cette révision |
| Accès public | Résolution DNS, HTTPS, identité rendue, destinations réelles des deux boutons pro | Qu'un compte neuf peut finir son inscription et travailler |
| Recette métier | Environnement isolé, compte neuf, vérifications exécutées et trace de la première action par métier | Que les autres métiers ou environnements sont validés |

### Constat daté : 21 décembre 2026, Windows

- [Run frontend #58](https://github.com/kitokoh/leopardo-hr/actions/runs/50683328311), SHA `9e142f7b0` : déploiements Cloudflare enregistrés pour Restauration (#8711948680), Voyage (#8711964979) et le tableau de bord professionnel (#8711950888).
- [API publique](https://api.semelsavunma.com.tr/api/v1/health) : HTTP 200, `status: ok`, version `4.35.7` observée à 06:12 UTC. Contrôle de santé uniquement, indépendant du frontend.

| Métier | Domaine client déclaré | Vitrine technique, lecture seule | Clics professionnels observés sur la vitrine technique |
| --- | --- | --- | --- |
| Restauration | [restaurants.leopardo.app](https://restaurants.leopardo.app/) : NXDOMAIN | [Worker Restauration](https://leopardo-resto-prod.leopardo-prod.workers.dev/) : HTTP 200, « Restaurants près de chez vous » | « Créer mon espace » : HTTP 404 sur le Worker, avec pack `restaurant`. « Se connecter » : cible `app.leopardo-rh.com`, non résolue depuis le poste. |
| Voyage / Rihlo | [voyages.leopardo.app](https://voyages.leopardo.app/) : NXDOMAIN | [Worker Voyage](https://leopardo-travel-prod.leopardo-prod.workers.dev/) : HTTP 200, « Rihlo » | « Créer mon espace » : HTTP 404 sur le Worker, avec pack `agence-de-voyage`. « Se connecter » : même hôte non résolu, avec `vertical=travel`. |

### Vérification des entrées grand public Gvoyage — 26 décembre 2026

La marque retenue par la décision du 21 décembre est **Gvoyage**. Un GET
lecture seule confirme que le Worker
[Gvoyage](https://leopardo-travel-prod.leopardo-prod.workers.dev/) répond 200,
mais son HTML publié porte deux navigations et deux pieds de page. Le Worker du
portail sert aussi
[`/billets`](https://leopardo-web-prod.leopardo-prod.workers.dev/billets),
avec le titre historique « Rihlo | Leopardo » et deux éléments `<main>`.

Le Worker autonome est l'entrée voyageurs de référence; `/billets` reste une
route de compatibilité jusqu'à ce que `voyages.leopardo.app` soit réellement
raccordé. Le code source commun vit dans
`front/web/src/modules/public-surfaces/travel/`; l'app dédiée est
`front/web/travel-app/`. Les anciens projets Vercel décrits dans le constat du
23 décembre ne sont pas une troisième cible. Les défauts de chrome et de
présentation ne sont pas corrigés en production tant qu'une publication n'a
pas été autorisée et vérifiée.

Les deux NXDOMAIN ont été recoupés auprès des résolveurs publics Google et Cloudflare. Les liens Workers permettent de voir les accueils, pas de créer un compte de test. Aucun compte, commande ou réservation n'a été créé en production ; **recette de bout en bout non exécutée**.

**Voir les formulaires sans les soumettre :** [inscription Restauration sur le portail commun](https://leopardo-web-prod.leopardo-prod.workers.dev/business/signup?pack=restaurant&sector=restaurant&lang=fr) et [inscription Voyage sur le portail commun](https://leopardo-web-prod.leopardo-prod.workers.dev/business/signup?pack=agence-de-voyage&sector=travel&lang=fr), HTTP 200 en GET. Ceci ne répare pas les liens des vitrines ni ne prouve la soumission. Dans le checkout `adc1d4cbb`, la page `/business/signup` est présente dans le portail `front/web/src/app/`, pas dans les deux apps de vitrine autonomes. Le résolveur public Google renvoie aussi NXDOMAIN pour la cible de connexion `app.leopardo-rh.com`.

### Reprendre la recette

1. Depuis chaque domaine client, confirmer DNS et HTTPS, puis relever la page visible, le métier, le lien réel et l'hôte final de **Créer mon espace** et **Se connecter**. Faire les premiers GET sans soumettre le formulaire. Faire un contrôle de langue sur le rendu, pas uniquement sur le paramètre URL.
2. Vérifier le checkout et les cibles web, dashboard, API, base jetable et boîte mail de test avant toute écriture. Ne pas utiliser la production comme bac à sable. Pour chaque métier, créer un compte neuf ; noter le mode réel (guidé ou libre-service). Si un code e-mail est requis, le recevoir et le vérifier réellement.
3. Restauration : créer un deuxième établissement de test, envoyer une commande de la caisse à la cuisine et vérifier l'isolation de la file par établissement. Voyage : créer un trajet fictif et effectuer la première réservation. Noter séparément la première action et sa preuve persistée pour chaque compte.
4. Pour chaque résultat, noter SHA, URLs réellement servies, scénario et assertions exécutées. Un test simulé, sauté ou qui n'a que vérifié HTTP 200 ne vaut pas recette. Le [funnel Playwright](../../front/web/e2e/funnel.spec.ts) et le [smoke générique](../../front/web/e2e/staging-smoke.spec.ts) sont des points de départ : vérifier les skips, et ne pas prendre le titre RH attendu par le smoke générique pour une preuve d'identité métier.

**Triage.** Domaines absents : propriétaire DNS/Cloudflare. Liens pro ou inscription cassés dans les deux vitrines : vérifier ensemble le routage des Workers et l'origine du back-office avec le propriétaire du socle, sans ouvrir deux correctifs concurrents. Cuisine ou réservations : propriétaire du métier correspondant. Vérifier issues, PR et branches distantes avant de prendre la main ; une branche existante peut déjà réserver le travail.

### Etat mesure des cinq vitrines (23 decembre 2026)

Candidate publie : `4c1c71611821904e450834601694abf8ae67e8ae`. Les cinq Workers temporaires ont servi leur nouvelle version a 100 % du trafic lors du constat post-publication. Accueils HTTP 200 et destinations pro, formulaires et profils de connexion verifies en GET, sans soumission.

- Tijaroq et Daryli : [preuves #10680](https://github.com/kitokoh/leopardo-hr/issues/10680#issuecomment-7989808885), [run](https://github.com/kitokoh/leopardo-hr/actions/runs/51313755891).
- Rouvana, Pharmax et Rimaya : [preuves #10683](https://github.com/kitokoh/leopardo-hr/issues/10683#issuecomment-7989881305), [run](https://github.com/kitokoh/leopardo-hr/actions/runs/51313761416).
- Les runs restent rouges pour Daryli et Rimaya : le smoke immediat a lu l'ancien lien relatif. Le meme smoke exact a ensuite reussi en lecture seule sans republier ; cause exacte de l'ecart non etablie. Suivi du controle post-publication : [#10708](https://github.com/kitokoh/leopardo-hr/issues/10708).
- Aucun changement API/VDS, DNS, portail ou dashboard partage, ni aux autres Workers. Aucun parcours authentifie ni premiere action metier valide par ces preuves. L'[annuaire](https://kitokoh.github.io/leopardo-hr/gitops/) conserve les anciens liens avec leur dernier constat date.

### Extension Commerce : Tijaroq et Daryli

- Tijaroq : Worker temporaire leopardo-retail-prod, accueil /boutiques, pack retail.
- Daryli : Worker temporaire leopardo-trade-prod, accueil /entreprises, pack trade.
- Secteur commun commerce, mais les packs et profils ne sont pas interchangeables. Vérifier les deux liens depuis la page rendue (formulaires en GET uniquement), sans considérer la création de compte comme validée.
- Dans le workflow Deploy Production - Leopardo, utiliser tijaroq-only, daryli-only ou tijaroq-daryli et laisser dry_run activé pour le plan à blanc. Ne pas utiliser surfaces-only comme aperçu : ce mode n'est pas un plan à blanc.
- Toute publication réelle reste distincte et demande un candidat validé et un accord sur le périmètre. Ne pas modifier les domaines, le VDS ou le socle dans ce lot.

### Extension Hébergement, Pharmacie et Mobilité

- Rouvana : Worker leopardo-hospitality-prod, entrée /stay, pack et secteur hospitality.
- Pharmax : Worker leopardo-pharmacy-prod, entrée /pharmacies, pack et secteur pharmacy.
- Rimaya : Worker leopardo-vtc-prod, entrée /operateurs, pack vtc et secteur mobility.
- Cible rouvana-pharmax-rimaya avec dry_run pour un plan limité à ces trois Workers. En recette, contrôler les destinations et les deux formulaires en GET. Khedma, les domaines, le VDS et les applications communes sont hors périmètre.
