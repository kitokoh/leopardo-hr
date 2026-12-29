# SCENARIOS DE TEST WEB ADMIN POUR GITHUB ACTIONS

## Journal des changements de `front/admin-dashboard/`

- **2026-12-28 (#10817 — montants des réservations Voyage)** — `TravelBookingsView.vue` et `services/travel.js` affichent liste, détail et prix par passager depuis le montant en unités mineures et le code devise de l’API. Les tests couvrent XOF/XAF (exposant 0), EUR (2), TND (3), fr/en/tr/ar, devise inconnue, montant absent et zéro valide ; une valeur absente ou non qualifiée s’affiche `—`, sans fallback EUR. Vérifier `npm test` sur `travel-money.test.js` et `TravelBookingsView.money.spec.js`, puis le build Vite et `check-csp-guard.mjs`.
- **2026-12-28 (#10820 — préparation commerciale Verinox)** — `/settings/verinox-commerce` est visible et accessible uniquement avec `settings.manage`. Vérifier en fr/en/tr/ar le vendeur/pays, le prix annuel TRY en kuruş, la confirmation fiscale, le statut incomplet et les retours de sauvegarde. L’écran doit montrer Iyzico comme cible sans demander ni afficher de secret, et garder le checkout explicitement fermé après une sauvegarde; aucune donnée d’essai ne doit apparaître comme prix publié.
- **2026-12-26 (#10801 — import de l’onglet Annonces voyage)** — `TravelAgencyView.vue` doit référencer le composant présent `TravelAdvertsView.vue`; l’ancien chemin `TravelAdvertsTab.vue` ne doit pas réapparaître. Le build Vite de l’admin doit résoudre l’écran Annonces et passer ensuite `check-csp-guard.mjs`.

## Journal des mises à jour de surface (`front/web/`)

- **2026-12-28 (#10817 — contrat monétaire Gvoyage)** — recherche, confirmation, suivi et historique utilisent le même formateur basé sur les unités mineures et la devise de l’API. XOF/XAF gardent l’exposant 0, TND l’exposant 3 et les autres devises explicitement supportées l’exposant 2 ; une devise absente/inconnue ou un montant absent ne devient jamais EUR, tandis que zéro reste une somme valide. Les tests couvrent les quatre locales et le cas de page 2 de l’historique.
- **2026-12-22 (#10662 — retour de sauvegarde des connecteurs opérateur)** —
  les notifications de réussite et d’échec de l’enregistrement des connexions
  Google/Microsoft utilisent les clés de traduction du panneau admin. À
  vérifier en fr/en/tr/ar : enregistrer des réglages puis couper l’API pendant
  un nouvel enregistrement; le toast reste compréhensible dans la langue
  sélectionnée, sans message français codé en dur.

- **2026-11-15 (#9508, POS Parité Web/Tablette Restaurant et Retail)** — synchronisation des catalogues de traduction i18n web/admin (`front/admin-dashboard/src/i18n/locales/`) et alignement des fonctionnalités de caisse (recherche, filtres, clôture, mouvements).

- **2026-11-08 (#9106, mission Couloir 16 / M4 hors ligne)** — surface **PWA publique** modifiée :
  `front/web/src/app/decouvrir/discovery-explorer.tsx` (restitution hors ligne) et nouveau
  `front/web/src/lib/offline/public-discovery-cache.ts`. Aucun contrat d'API touché : le cache ne
  persiste que la **dernière recherche réussie** (`GET /public/discover`), déjà couverte côté API.
  - **Scénarios à couvrir** : une recherche réussie puis une coupure réseau affiche les résultats
    **en cache** et **le dit** (« Réseau indisponible — voici votre dernière recherche »), jamais
    l'erreur sèche ; sans cache, l'erreur reste honnête (jamais un faux succès vide) ; une recherche
    par **proximité** (`near`) n'écrit ni ne lit le cache — la position ne survit pas à la session ;
    `localStorage` absent (SSR, navigation privée), plein (`QuotaExceededError`) ou corrompu →
    dégradation vers « pas de cache », jamais un plantage ; une entrée d'un schéma antérieur est
    **purgée** au lieu d'être reparsée à chaque chargement.
  - **Protection** : `/decouvrir` est une route **publique** (point d'arrivée des QR codes) — elle
    n'est pas dans `PROTECTED_PREFIXES` et ne doit pas l'être. Le cache ne contient **aucune donnée
    personnelle** : ni position, ni identifiant de session.
  - **Couverture frontend du lot** : `public-discovery-cache.test.ts` (8 cas), `discovery-explorer.test.tsx`
    (14 cas, dont 2 nouveaux), `lighthouse-public-route.test.ts` (3 cas) et le parcours e2e
    `leopardo-public-parcours.spec.ts` → « hors ligne : la dernière recherche réussie est restituée
    depuis le cache » (1 passed, chromium). **Aucune surface admin/manager existante n'est modifiée.**
  - **Poids** : nouveau job CI **bloquant** `image-budget` (`lighthouse.yml`) — mesure les images
    versionnées de `front/web/public/**` (17 fichiers, 650,3 Ko) et échoue au-delà des plafonds.

- **2026-10-20 (#8760, mission Leopardo Public / BC-13 COMMS)** — nouvelle surface **web dashboard** :
  `front/web/src/app/(dashboard)/demandes-publiques/` (boîte de réception des demandes publiques du
  tenant). Elle consomme le contrat pro `/api/v1/conversations/public` (`auth:sanctum` + `tenant`),
  déjà couvert côté API par `PublicConversationTest` (18 cas).
  - **Scénarios à couvrir** : la liste n'affiche que les demandes du **tenant courant** (un fil d'une
    autre entreprise → `404`, écran « conversation indisponible », jamais une erreur générique) ;
    un **employé non manager** du bon tenant reçoit également `404` (les échanges commerciaux ne sont
    pas dans son périmètre) ; la réponse du manager apparaît **après** le `201` serveur et non avant ;
    une session expirée (`401`) affiche l'invitation à se reconnecter, pas une panne ; un `429`
    (quota) est traité comme un échec d'envoi, jamais comme un succès ; l'état vide, l'état de chargement
    et l'échec réseau ont chacun leur écran.
  - **Protection** : `/demandes-publiques` est déclaré dans `PROTECTED_PREFIXES`, `DASHBOARD_PREFIXES`,
    le matcher de `src/proxy.ts` et `public/sw.js` (miroir vérifié par 114 assertions dans
    `protected-prefixes.test.ts`). Une zone de messages clients n'est ni servie sans session ni mise en
    cache par le service worker.
  - **Couverture frontend du lot** : `public-conversation-inbox.test.ts` (14 cas — traduction HTTP → état)
    et `public-conversation-api.test.ts` (17 cas, côté client). **Aucune surface admin/manager existante
    n'est modifiée** : ce lot ajoute une page, il n'en change aucune autre.

## Objectif

Donner une base de scenarios stable pour le dashboard `front/admin-dashboard/`, avec une execution automatique dans Playwright et des artefacts exploitables en CI.

## Perimetre

- auth admin
- navigation protegee
- rendu des vues critiques
- garde-fous UX/a11y
- non-regression sur les parcours administratifs prioritaires

## Niveaux de test

1. `Lint` pour hygiene statique
2. `Build` pour integrite du bundle
3. `Playwright E2E` pour les parcours critiques visibles

## Matrice des scenarios

### 0. Configuration d'environnement (fail-closed)

- build sans `VITE_API_URL` => echec explicite au build (garde #4715 dans `vite.config.js`)
- runtime production sans `VITE_API_URL` => erreur explicite au demarrage, JAMAIS de repli silencieux
- **2026-09-20 (#7963)** : dev/test sans `VITE_API_URL` => repli `http://localhost:8000/api/v1` avec avertissement (fin de toute URL distante codee en dur — l'ancienne instance dev onrender.com n'apparait plus nulle part dans `src/`)

### 1. Auth et session

- page login accessible
- soumission login avec champs invalides
- feedback de chargement lisible
- redirection post-login vers la vue attendue
- echec d'authentification sans crash visuel
- login plateforme branche sur `/api/v1/platform/auth/login` et non sur des routes `/admin/auth/*` inexistantes
- un retour `202 TWO_FA_REQUIRED` affiche un champ 2FA exploitable au lieu de marquer la session comme connectee
- un `401` API nettoie la session locale et renvoie proprement vers `/login`
- **garde de navigation (#7305)** : acces anonyme a une route protegee => `/login` ; utilisateur connecte sur `/login` => redirection vers `/` ; **aucun avertissement `VUE_ROUTER_R0025`** en console (les guards retournent la route cible au lieu d'appeler `next()`)

### 2. Navigation protegee

- acces anonyme a une route protegee => redirection login
- acces authentifie a la home admin
- menu et breadcrumbs visibles quand attendus
- retour arriere coherent depuis une vue detail

### 3. Etats critiques UI

- loading state visible et annonce par semantics/labels utiles
- empty state lisible
- error state actionnable
- aucun chevauchement evident dans les vues prioritaires
- **attributs herites (#7305)** : charger une vue du back-office (le `<Sidebar>` de `DashboardLayout`) et verifier qu'aucun avertissement
  `[Vue warn]: Extraneous non-props attributes (class)` n'est emis — le composant a deux noeuds racines, ses attributs sont donc lies
  explicitement au panneau (`inheritAttrs: false` + `v-bind="$attrs"`)
- **temps reel (#7303)** : sans `VITE_WEBSOCKET_URL` configure, aucune tentative de handshake Socket.IO (pas de `404` en console) ; l'etat degrade est affiche (`Mode secours (polling)` / `Push non configure`) et les notifications continuent d'arriver via le polling REST (couvert par `e2e/notification-fallback-polling.spec.js`, assertion `socketAttempts === 0`)

### 4. Accessibilite minimum

- labels/tooltip sur actions icon-only
- indicateurs de chargement annonces
- contrastes et focus visibles sur les parcours critiques
- listes critiques lisibles au clavier et par lecteur d'ecran

### 5. Regressions de formulaires

- validation d'un formulaire de connexion
- prevention du double submit sur action critique
- messages d'erreur stables
- saisie du code 2FA sans perdre l'email deja renseigne
- toggle afficher / masquer le mot de passe visible, accessible au clavier et coherent avec les labels ARIA

### 6. Cockpit plateforme v5.0

- la page d'accueil charge une synthese via `/api/v1/platform/companies/health`, `/api/v1/platform/metrics/overview` et `/api/v1/platform/company-requests?status=pending`
- les priorites clients, MRR, ARR, ARPA, encaissements 30 jours, impayes, adoption terrain et demandes entrantes remplacent les anciens widgets mockes
- la vue Entreprises charge l'**annuaire** via `/api/v1/platform/companies` (< 1 s) et affiche les lignes **sans attendre** le scoring ; les scores (`/api/v1/platform/companies/health`, coûteux) sont hydratés **en tâche de fond** avec l'indicateur « Calcul des scores en cours… » (#7302, couvert par `e2e/companies-progressive-portfolio.spec.js`)
- colonnes de score en placeholder « — » tant que le scoring n'est pas revenu (jamais `null%` ni `SANS PLAN` trompeur)
- repli sur l'ancien chemin (`companies/health` seul) si l'annuaire est indisponible
- le detail Entreprise charge health client, abonnement et catalogue plans
- le formulaire abonnement met a jour plan, statut, dates et notes sans hardcoder les `plan_id`
- la vue Abonnements affiche le catalogue `/api/v1/platform/plans`, les metriques `/api/v1/platform/metrics/overview`, le MRR portefeuille, les impayes et les clients prioritaires
- les etats loading/error restent lisibles si l'API plateforme est indisponible

### 7. Intake demandes clients

- la vue Support charge les demandes via `/api/v1/platform/company-requests`
- les filtres pending/approved/rejected mettent a jour la file de qualification
- les compteurs statut restent visibles pour suivre le pipe commercial
- les actions approuver/rejeter envoient `PATCH /api/v1/platform/company-requests/{id}` avec notes internes
- une demande deja traitee ne propose plus d'action de decision

### 8. Paie et conges (tenant manager)

- La vue `/payroll` charge les runs via `GET /api/v1/payroll-runs` (pagination absorbee cote SPA), les bulletins via `GET /api/v1/pay-slips` (pagination absorbee cote SPA ; evite un `pay-slips` par run), actions Calculer/Valider via POST calculate/validate
- Le resume run utilise `GET /api/v1/payroll-runs/{id}/summary`
- Le telechargement PDF bulletin passe par la session axios (`Authorization`) avec `responseType: blob`, pas par lien nu `/api/...`
- Les exports CSV paie sont generes cote navigateur depuis les lignes chargees (pas de routes `/export/*` inventees)
- La vue `/leaves` charge `GET /api/v1/absences`, `GET /api/v1/leave-balances`, `GET /api/v1/leave-policies`
- Approbation / refus utilisent `PUT /api/v1/absences/{id}/approve` et `PUT .../reject` avec corps `{ rejected_reason }`

### 9. Fuel — stations-service (tenant manager, bc15)

- La console d'exploitation `/fuel-station/operations` charge la vue d'ensemble multi-stations (stats stations/caisses/incidents/rapprochements) et pilote les onglets stations, équipements, shifts, incidents, rapprochements via les endpoints `GET /api/v1/fuel-station/*` réels
- Arbitrage du doublon de path (audit 2026-09-10) : `/fuel-station` reste le hub `FuelManagerView` (cible de la Sidebar et des e2e), la console `FuelStationView` est déplacée sur `/fuel-station/operations` — l'URL directe et la navigation par nom rendent désormais la même vue
- Les 4 rapports utilisent les segments de route réels (`daily-volumes`, `sales`, `stock`, `variances`) et non les identifiants internes (`daily_volumes`, `sales_summary`, `stock_status`, `variance_summary`) qui répondaient 404
- Le téléchargement d'un export passe par la session axios (`downloadApiFile`, baseURL + `Authorization`, `responseType: blob`), pas par un lien nu `/api/...` relatif au domaine de l'admin (404 systématique), avec un état de chargement par ligne
- Rendu vérifié après restauration de la version bc15 (608 l) : template SFC valide, clés i18n `fuel.*` cohérentes avec `FuelManagerView` et les catalogues fr/en/ar/tr

### 10. Dashboard — véracité des indicateurs (audit 2026-09-10)

- Les KPI (entreprises actives, tenants, MRR, alertes, demandes) reflètent la réponse de `/api/v1/platform/metrics/overview` ; un `0` renvoyé par l'API est affiché comme `0` et ne doit jamais retomber sur une valeur de `summary` (`/platform/companies/health`)
- Non-régression : remplacer la donnée par `0` ne doit pas ressusciter un compteur périmé (garde sur la distinction `null`/`undefined` vs `0`)

### 11. Fiche Entreprise — Onboarding vs Adoption (#7300)

Le back-office affichait « ONBOARDING 40 % — RISK HIGH » pour un client dont
l'assistant affichait « Configuration terminée ». Les trois surfaces de
progression sont désormais alignées sur une source de vérité unique (table
`onboarding_steps`, via `/onboarding-setup/checklist`) :

- La carte **Onboarding** de `/companies/:id` affiche la progression canonique —
  **la même valeur que celle vue par le client**, pas une échelle parallèle.
- La valeur est **pilotée par `adoption.onboarding.progress_percent`** ; le
  champ `source` vaut `onboarding_steps`.
- Une société dont la checklist n'a jamais été amorcée affiche **« — »**
  (`initialized: false`), **jamais 0 %** — un 0 % se lirait « mauvais élève »
  alors que rien n'a été demandé au client.
- La mention **« Adoption terrain »** (`adoption.onboarding.observed.progress_percent`)
  reste affichée sous la carte : « onboarding » (ce que le client a configuré)
  et « adoption » (ce que le serveur observe) sont deux notions distinctes et ne
  doivent jamais être confondues à l'écran.
- Non-régression : pour un tenant dont toutes les étapes setup sont complétées,
  la fiche Entreprise et l'assistant client affichent le **même pourcentage**.
  Côté API, `OnboardingProgressAlignmentTest` verrouille cette égalité (setup
  complet **et** incomplet) — le test échoue si une surface réintroduit une
  échelle parallèle.
- Le risque client ne doit plus être déclenché par un onboarding « inachevé »
  calculé autrement : le malus de score se juge sur `go_live_ready`.

### 12. Portefeuille clients — l'API ne recalcule plus société par société (#7302)

La vue `/companies` restait sur « Syncing portfolio… » pendant de longues secondes.
Deux chantiers distincts :

- **Affichage** (déjà livré) : la vue charge d'abord **l'annuaire**
  (`GET /platform/companies?per_page=100`) pour rendre la page utilisable tout de suite, puis
  les **scores** en tâche de fond et fusionne les deux (`isScoring` / `scoringFailed`).
- **Cause racine** (ce lot) : l'API recalculait la santé **société par société** — ~15 requêtes
  par tenant, mesurées à **674 requêtes** pour 45 sociétés, soit les ~27 s constatées en
  production. Le calcul est désormais **groupé** (une poignée de requêtes, indépendantes du
  nombre de sociétés) et mis en cache.

À vérifier :

- La liste s'affiche **sans attendre** les scores (colonnes de score à « — » le temps du calcul).
- Le compteur de requêtes de `GET /platform/companies/health` **ne dépend pas** du nombre de
  sociétés : c'est ce que verrouille
  `test_portfolio_query_count_does_not_grow_with_company_count` (avec l'implémentation
  précédente, 2 sociétés coûtaient déjà 33 requêtes).
- Le clic sur **« Actualiser »** envoie `?refresh=1` et déclenche un **recalcul réel** : le
  portefeuille est mis en cache 60 s (`PORTFOLIO_CACHE_TTL_SECONDS`, donnée dérivée,
  invalidation temporelle), donc un rafraîchissement explicite ne doit pas resservir une valeur
  périmée. Un simple rechargement de page, lui, peut être instantané (cache).
- **Cohérence portefeuille ↔ fiche société** : les deux doivent annoncer les mêmes chiffres
  (score, risque, employés actifs, pointages 30 j, anomalies critiques, MRR, plan, prochaine
  action) — `test_portfolio_and_company_detail_agree_on_shared_metrics`. Deux chemins de calcul
  pour une même donnée sont exactement ce qui avait produit les trois progressions d'onboarding
  divergentes (#7300).

### 13. Console propre du back-office — plus d'attribut perdu sur `<Sidebar>` (#7305)

`DashboardLayout.vue` passait `class="fixed inset-y-0 left-0 z-50"` au composant `<Sidebar>`.
Or `Sidebar.vue` a une **racine fragmentaire** (l'overlay mobile `<transition>` et la sidebar
sont deux nœuds frères) : Vue ne pouvait pas hériter l'attribut et le **perdait silencieusement**
en émettant à chaque montage

```
[Vue warn]: Extraneous non-props attributes (class) were passed to component but could not be
automatically inherited because component renders fragment or text or teleport root nodes. at <Sidebar …>
```

Correctif : le composant déclare `inheritAttrs: false` et rebranche explicitement `v-bind="$attrs"`
sur la racine « sidebar » ; le `class` redondant du layout (déjà porté par cette racine) est retiré.

À vérifier :

- Le dashboard se monte **sans aucun avertissement Vue** de ce type —
  `e2e/sidebar-attrs-console-clean.spec.js` (le test **échoue** si l'avertissement réapparaît :
  vérifié en réintroduisant le défaut).
- La sidebar reste **en position fixe**, calée à gauche et au-dessus du contenu
  (`position: fixed`, `left: 0`, `z-index >= 50` mesurés sur l'élément) : retirer le `class` du
  layout ne doit pas casser la mise en page.

### 14. Menu plateforme — modules d'entreprise cliente regroupés (#7329)

Les écrans « Formations », « Flotte véhicules », « Stations-service » et
« Agence de voyage » ne s'adressent pas à la plateforme mais au périmètre d'une
**entreprise cliente** : ce ne sont plus des entrées de premier niveau du menu
superadmin.

- « Entreprises » reste le rail de premier niveau ; les quatre écrans sont
  regroupés sous un titre de section **« Modules des entreprises clientes »**,
  rendu juste après l'entrée « Entreprises ».
- La section est repliable, mais **ouverte par défaut** : une section repliée
  par défaut masquerait des écrans existants. Le repli est mémorisé
  (`localStorage`) et la section contenant la route courante est toujours
  dépliée.
- Non-régression : les quatre écrans restent atteignables en un clic et présents
  dans l'arbre d'accessibilité — `travel-navigation.spec.js` échoue si l'entrée
  « Agence de voyage » disparaît du menu.
- `e2e/sidebar-unique-entries.spec.js` vérifie le regroupement par la géométrie
  (les 4 entrées sont **sous** le titre, lui-même **sous** « Entreprises ») puis
  le repli/dépli réel. Ce bloc n'est **pas** conditionné à
  `PLAYWRIGHT_AUTH_TOKEN` (absent du job `web-ci.yml`) : la session y est
  simulée, sinon la garde ne s'exécuterait jamais en CI.
- Convention : toute nouvelle entrée d'un module d'entreprise cliente rejoint ce
  groupe, pas le rail principal.

### 15. Paramètres › E-mails — contenu des e-mails éditable (#7347)

Nouvel écran `/settings/emails` : le super-admin modifie l'**objet**, le **titre**,
le **corps** et le **libellé du bouton** des e-mails transactionnels, **par langue**
(fr/en/ar/tr), avec **aperçu rendu dans le vrai layout** et **retour au défaut**.

- **Sans surcharge, rien ne change** : les valeurs par défaut restent celles du
  catalogue `api/lang/*/emails.php` ; l'écran affiche la valeur *effective*
  (surcharge si elle existe, sinon défaut).
- Le corps est du **texte** : retours à la ligne conservés, HTML **non interprété**,
  et seules les variables déclarées par le registre sont substituées.
- Les deux badges à vérifier : « personnalisé » dans la liste dès qu'**une** langue
  a été modifiée, et la remise à zéro qui fait disparaître la surcharge.

À vérifier (spec `e2e/email-templates-editor.spec.js`) :

- l'écran charge la liste des modèles et affiche la valeur effective ;
- « Enregistrer » envoie `(template_key, locale)` + les champs ;
- « Revenir au défaut » supprime la surcharge ;
- « Aperçu » affiche le HTML renvoyé par l'API dans l'iframe.

Côté API, `tests/Feature/Mail/EmailTemplateEditingTest.php` verrouille la résolution
(surcharge > défaut), l'échappement du corps, l'ignorance des variables non
déclarées, la séparation des langues et la traçabilité (`updated_by`).
### 16. Portefeuille clients — l'endpoint de scoring est paginé (#7339)

**MAJ 2026-09-14 (#7339) — l'endpoint est désormais paginé, sans changement pour la vue.**
La réponse gagne un bloc `meta` (`current_page`, `per_page`, `total`, `last_page`,
`from`/`to`) et accepte `?page=&per_page=` (`limit` reste un alias). C'est **additif** :
`CompaniesView` / `DashboardView` / `SubscriptionsView` continuent de lire
`data.items` / `data.summary` sans modification, et un appel **sans paramètre** rend
exactement la même page qu'avant (page 1, 50 sociétés). À vérifier : la vue Entreprises
reste fonctionnelle telle quelle (aucun paramètre de pagination ajouté au scoring côté
admin) ; `summary` décrit la page — le total réel du portefeuille est dans `meta.total`.
Spécification : `docs/specifications/ISSUE_7339_PLATFORM_COMPANIES_HEALTH_PAGINATION.md`.
Limite connue (suivie hors de ce lot) : au-delà de 50 sociétés, les lignes de l'annuaire
(chargé sur 100) situées après la page 1 restent sans score (« — »).

### 17. Actions destructives confirmées et échecs visibles (#7433)

Audit d'ergonomie destructrice de la console admin : cinq actions partaient au
premier clic (sans confirmation) et plusieurs échecs d'API étaient avalés sans
message (l'écran restait « normal »). Aucune action destructive ne doit plus
partir sans confirmation, et aucun échec ne doit rester silencieux.

Confirmations (composant existant `ConfirmDialog`, aucun `window.confirm`) :

- **Agence de voyage › Contenu** : « Supprimer » sur un référentiel (types,
  positions, tarifs) et sur un site touristique ouvre la confirmation en nommant
  l'élément ; l'erreur de suppression est remontée en toast (message de l'API).
- **Agence de voyage › Contenu › Contacts** : la bascule d'un consentement
  (email/SMS/WhatsApp) qui échoue affiche un toast **et remet la case à l'état
  réel** — jamais un consentement affiché comme enregistré.
- **Agence de voyage › Contenu** : les actions du cycle de vie des annonces
  (payer, valider, renouveler) affichent l'échec en toast.
- **Agence de voyage › Contenu** : enregistrer un formulaire qui échoue **laisse
  la modale ouverte et la saisie intacte**, avec l'erreur de l'API en toast.
- **Agence de voyage › Catalogue** : la croix de suppression d'une image de
  véhicule passe par la confirmation (elle supprimait au premier clic).
- **Agence de voyage › Annonces / Quiz / Sites** : plus aucun dialogue natif du
  navigateur (les 12 appels `confirm`/`alert` des trois écrans sont remplacés par
  `ConfirmDialog` + toast), y compris l'échec du paiement/renouvellement d'annonce.
- **Vitrine** (`/showcase`) : la suppression d'une section est confirmée.
- **Utilisateurs** : l'action groupée « Désactiver » demande confirmation **en
  annonçant le nombre de comptes concernés** (`:count`) ; « Activer » et
  « Exporter » restent immédiats (non destructifs).

Véracité des états (jamais un état faux affiché comme réel) :

- **Paramètres › Assistant IA** : si `GET /admin/platform/ai/health` échoue,
  l'en-tête affiche « état de l'assistant indisponible » — **jamais
  « assistant désactivé »** ; si `GET .../monitoring` échoue, l'onglet Suivi
  affiche « suivi indisponible » — **jamais « 0 requête »** (le zéro trompeur
  reste réservé à une réponse API réelle valant zéro).
- **Paramètres › E-mails** : une liste vide affiche un état vide explicite
  (« aucun modèle d'e-mail disponible »), distinct du bandeau « chargement
  impossible ».

À vérifier (recette) :

- Les 4 locales (fr/en/ar/tr) rendent les nouveaux libellés, y compris en RTL.
- `eslint .` et `vite build` restent verts ; `grep -rn "window.confirm\|window.alert" src` est vide.
- Les nouveaux libellés passent par le catalogue (`check-i18n-diff.js` vert).

### 18. Actions de ligne — une seule convention, icône accessible, en-tête traduit (#7434)

La console mélangeait deux conventions d'action de ligne (icônes dans la table
des utilisateurs, boutons texte « Modifier »/« Supprimer » dans une vingtaine
d'autres vues) et écrivait l'en-tête de colonne « Actions » en clair — donc en
français même en locale `en`/`ar`/`tr`.

Règle (propriétaire, 2026-09-14) : « si tout est icône, pourquoi lui reste-t-il
son texte ? Les seules choses qui peuvent rester icône **et** texte, c'est le
menu. »

À vérifier en recette :

- **Partout où une table porte des actions de ligne** (Annonces, Catalogue et
  hôtels, Réseau, Réservations, Quiz, Référentiel, Sites, Contacts, Billets,
  Fériés, Cotisations, Webhooks, Fuel, Flotte, Exports, Utilisateurs) :
  l'action est une **icône seule**, jamais un bouton texte.
- **Nom accessible** : chaque icône-action porte un `title` ET un `aria-label`
  (composant `RowActionButton.vue`) — une icône seule sans nom est invisible au
  lecteur d'écran.
- **En-tête de colonne** « Actions » traduit dans les 4 locales (fr/en/ar/tr),
  y compris en RTL.
- **Aucun changement de comportement** : mêmes actions, mêmes états `disabled`,
  mêmes confirmations (`ConfirmDialog`) pour les actions destructives.
- **Couleurs conservées** : les tons (danger/succès/avertissement) restent
  distincts à l'écran — la sémantique ne doit pas se perdre avec le libellé.
- **Garde CI** : `python3 dev-hub/tools/check-admin-action-labels.py` doit sortir 0
  (**bloquant** dans `web-ci.yml`, job `web-lint`) — la garde #7434 unique, autotestée par
  `dev-hub/tools/check-admin-action-labels-test.sh` (registre `docs/GOUVERNANCE/REGISTRE_GARDES.md`).
  La garde de branche `check-admin-row-actions.py` de #7461 est **supprimée** : redondante.

### 19. Fiche Entreprise — les libellés de modules sont localisés et la Formation est un vrai switch (#7432)

`CompanyDetailView.vue` affichait les features connues via
`t('companyDetail.features.<clé>', '<libellé français en dur>')` — or **aucune**
des 4 locales ne portait l'objet `companyDetail.features.*` : tous les libellés
venaient donc du repli codé en dur dans le composant (`Centre de Formation`,
`Ressources Humaines`…), non traduisibles. Les 8 clés réellement référencées
(`rh`, `finance`, `ai`, `cameras`, `tracking`, `planning`, `training`, `cabinet`)
sont désormais dans la source de vérité `shared/i18n/locales/{fr,en,ar,tr}.json`
puis propagées à `front/admin-dashboard/src/i18n/locales/` par
`node shared/i18n/sync/sync-web.js`.

Côté back-office, l'interrupteur « Formation » de la fiche entreprise était un
**switch fantôme** : `training` était absent de `Company::KNOWN_MODULES`, donc
`PATCH /platform/companies/{id}/features` reconstruisait `features` sans la clé
et jetait silencieusement toute bascule. Le module est maintenant connu et
enregistré (`config/feature-flags.php`).

À vérifier (recette) :

- Fiche Entreprise › « Modules » : « Centre de Formation » s'affiche depuis le
  catalogue dans les 4 locales (fr/en/ar/tr, RTL compris) — plus de repli en dur.
- Basculer la Formation ON/OFF puis **recharger** : l'état revient conforme (la
  bascule persiste réellement, `GET /platform/companies/{id}/features`).
- Un module laissé « non mentionné » par un client d'API n'est plus éteint par
  surprise (les deux boucles de mise à jour préservent la valeur effective) ;
  depuis le formulaire Blade, un module décoché est bien désactivé (champ caché
  `features[x]=0`).
- `npx eslint src --max-warnings 0` et `npx vite build` restent verts ;
  `check-i18n-diff.js` vert (aucun libellé français en dur sur les lignes ajoutées).
### 19. Paramétrage des offres & métier rattaché à l'entreprise (#7429, #7430)

Deux retours du propriétaire, traités ensemble parce qu'ils touchent la même
navigation admin :

- « les verticales sont liées à **company**, puisque company représente notre
  terrain » — on pouvait ouvrir « Stations-service » sans savoir de quelle
  entreprise on parlait ;
- « tout ce qui relève du paramétrage doit aller » sous Paramètres, et « la
  partie souscription où on est censé être capable de paramétrer nos offres »
  n'était pas paramétrable du tout (table `plans` alimentée par un seeder,
  lecture seule dans l'admin).

**A — Aucune verticale à la racine (#7429)**

- La barre latérale ne propose plus Formations / Flotte / Agence de voyage /
  Stations-service comme entrées globales.
- Ouvrir une entreprise (Portefeuille clients → une entreprise) donne accès à
  l'onglet **« Modules & verticales »**, qui liste les verticales **activées**
  de CE client avec un lien portant le contexte (`?company=<id>`).
- Une verticale sans surface admin (Restauration, Établissement scolaire,
  Caméras) affiche explicitement « aucune surface admin dédiée » — absence
  documentée, jamais un écran vide.
- Les routes `/travel`, `/fleet`, `/fuel-station`, `/training` restent
  déclarées (les écrans et les e2e existants les utilisent) mais ne sont plus
  des entrées de navigation globales.
- Écrans de paramétrage paie (`/settings/payroll/*`) et sondages solutions
  (`/solutions/survey-stats`) : plus aucune route accessible uniquement par
  URL — ils sont rangés dans le menu.

**B — Groupe Paramètres (#7430)**

- Un groupe « Paramètres » regroupe : Offres & tarifs, Abonnements, Assistant
  IA, Modèles d'e-mails, Webhooks, OAuth marketing, paramétrage comptable et
  paramétrage paie. La racine garde l'usage (Chat IA) et la supervision.
- Fiche entreprise → onglet « Modules & verticales » : la **dotation de
  l'entreprise** et les **capacités plateforme (kill switches)** sont deux
  blocs distincts, avec libellé et couleur propres — on ne confond plus un
  interrupteur global avec un droit accordé au client.

**C — Offres & tarifs : CRUD réel**

- « Nouvelle offre » ouvre un formulaire (nom, prix mensuel/annuel, employés
  inclus, jours d'essai, matrice offre × features, publication).
- Une offre se **modifie** (dont son nom, tant qu'il reste unique), se
  **duplique** (la copie naît **archivée** : elle n'apparaît pas dans le tunnel
  de souscription), s'**archive**.
- **Supprimer une offre utilisée par un client est refusé** : l'API répond 409
  et le message affiché oriente vers l'archivage. Aucune suppression sèche.
- Chaque écriture est auditée (`AuditLog`, société nulle : décision plateforme).

À vérifier en recette :

- Les 4 locales (fr/en/ar/tr) rendent les libellés, y compris en RTL.
- `eslint .` et `vite build` verts ; garde `check-admin-action-labels.py` verte.
- Les actions de ligne de l'écran Offres restent des icônes avec nom accessible.

## Artefacts obligatoires

- rapport HTML Playwright
- `test-results/junit.xml`
- screenshots en cas d'echec
- traces au premier retry
- videos retenues en echec

## Politique video

Les videos ne sont pas exigees pour chaque run afin d'eviter un cout de stockage inutile.
En revanche, elles doivent etre conservees automatiquement en cas d'echec Playwright.

## Criteres GO / NO GO

- GO: lint + build + Playwright verts
- NO GO: echec auth critique, navigation protegee cassee, rendering blank, ou artefacts d'echec manquants

## Extension i18n enterprise

### Locales enterprise (extension)

- Les dictionnaires generes dans `front/admin-dashboard/src/i18n/locales/` restent synchronises avec `shared/i18n/locales/`
- Une locale variante (`fr-CA`, `en-GB`, `ar-SA`) est normalisee sans casser le rendu
- La direction `rtl` est resolue correctement pour l'arabe
- Aucun import ou helper i18n ne doit casser le build quand la surface web change avec `shared/i18n/**`

## Ecran « Assistant IA » (Parametres) — configuration et suivi

Nouvel ecran `front/admin-dashboard/src/views/settings/AiAssistantView.vue`, route
`/settings/ai` (nom `settings-ai-assistant`), entree de menu « Parametres ».

### Onglet Configuration

- Etat reel en tete de page : actif, driver, modele, cle fournisseur configuree
- Un bloc par groupe du catalogue renvoye par l'API
- Les champs secrets ne sont **jamais pre-remplis** : un champ vide signifie « conserver la
  cle enregistree », rappel explicite affiche sous le champ
- Bouton « Tester la connexion » : le message du fournisseur est affiche tel quel
  (401 / 429 / timeout), jamais un simple « erreur »

### Onglet Suivi

- Indicateurs : requetes, tokens, cout, erreurs, taux d'erreur, p95
- Tableaux par entreprise et par outil, erreurs recentes
- Periode 7 / 30 / 90 jours

### Scenarios de recette

- Etat vide honnete : « aucune activite sur la periode » plutot qu'un zero trompeur
- Une cle enregistree doit afficher « cle enregistree » **sans jamais la reveler**
- Enregistrer un changement de modele **sans** toucher au champ cle ne doit PAS effacer la
  cle (verifier ensuite l'etat « cle enregistree »)
- Les 4 locales (fr/en/ar/tr) doivent rendre l'ecran, y compris le RTL arabe
- `eslint --max-warnings 0` et `vite build` doivent rester verts
## Note de conservation — propagation i18n (PR #7350, Refs #7351, 2026-09-14)

**Aucun scénario de l'admin plateforme n'est modifié.** Le diff touche
`front/admin-dashboard/src/i18n/locales/{fr,en,tr,ar}.json` uniquement parce que
ces fichiers sont **générés** par `shared/i18n/sync/sync-web.js` : trois clés de
l'écran « Mon compte » du **client web** (`settingsPage.company`,
`settingsPage.manage2fa`, `settingsPage.tenantSubtitle`) sont propagées
mécaniquement à tous les targets du catalogue. Aucun écran de l'admin
plateforme ne consomme ces clés ; les scénarios listés ci-dessus restent valides
et inchangés. Même situation que la note mobile du 2026-09-13 (PR #7333).
>

## Note de conservation — acces demo (#7402, 2026-09-14)

Le panneau « ACCES DEMO — CHOISIR UN PROFIL » de `/login` change de **contenu**, pas de parcours.

- Le panneau ne rend plus que les personas de **sa** surface (`surface === 'admin-platform'`). Les personas
  `web-manager` / `kiosk-supervisor` / `mobile-employee` appartiennent aux surfaces web client, kiosque et mobile :
  elles n'apparaissaient ici que pour echouer, puisque `POST /platform/auth/login` ne connait que `super_admins`.
- Le scenario « un clic sur une persona connecte reellement » devient donc **verifiable** : c'est une garde de fumee
  ajoutee cote API (`DemoUserControllerTest::test_demo_users_personas_can_actually_log_into_the_platform`), qui.
  verifie que le mot de passe annonce par `/demo-users` authentifie le super admin seede.
- Aucun autre scenario de cette matrice n'est modifie : navigation, guards, vues critiques et garde-fous a11y
  restent inchanges.

> Les personas des autres surfaces restent visibles depuis **leur** application (web client / kiosque / mobile) ;
> leur suppression ici est un correctif, pas une perte de fonctionnalite.

## Scenario — Liste des entreprises : recherche, filtre, pagination et actions rapides (#7431)

Ecran `front/admin-dashboard/src/views/companies/CompaniesView.vue` (route `/companies`).
Le contrat d'API est **inchange** : `GET /platform/companies` accepte deja `search`, `status`,
`per_page` et pagine via `page` (`PlatformCompanyController::index`). Ce qui change, c'est que la
vue **lit enfin `meta`** et n'est plus limitee a une page demandee en dur (`per_page=100`), donc
plus de troncature silencieuse au-dela de 100 societes.

### Recherche (nom / e-mail / pays / ville)

- La saisie part au **serveur** avec un **debounce de 300 ms** (parametre `search`) : ce sont les
  champs filtres par l'API, pas un filtrage en memoire de la page courante.
- Une recherche **repart page 1** et conserve le filtre de statut en cours.
- Aucun resultat => **etat vide explicite** « Aucune societe ne correspond a cette recherche » +
  bouton de reinitialisation (jamais un tableau blanc).

### Filtre de statut

- `Tous` / `Actif` / `Essai` / `Suspendu` / `Expire` => parametre `status`, filtre **cote serveur**.
- Changer de filtre repart page 1 ; la recherche en cours est conservee.

### Pagination serveur (plus de troncature muette)

- La vue demande une page explicite (`page` + `per_page=25`) et lit `meta` (`current_page`,
  `last_page`, `per_page`, `total`).
- Des que `meta.last_page > 1` : navigation **Precedent / Suivant** + « **Page X sur Y** » + total
  visibles ; `Precedent` desactive en page 1, `Suivant` desactive en derniere page.
- Un portefeuille de plus de 100 societes n'est plus tronque : la derniere page est atteignable.
- Page hors bornes (filtre restrictif) => retour sur la **derniere page existante**, pas de tableau vide.
- Les scores du portefeuille (#7302) ne sont **pas rejoues** a chaque frappe / changement de page :
  ils restent un chargement de fond, reaffiches sur la page courante.
- Arbitrage assume : le tri par score de sante (`sortedItems`) s'applique desormais a la **page
  courante** (l'API ne trie pas par score — elle ordonne par `created_at`) ; le tri global du
  portefeuille n'est plus possible des lors que la pagination est serveur.

### Actions rapides de ligne (sans ouvrir la fiche)

- « **Suspendre** » (statuts `active` / `trial`) : **confirmation obligatoire** (dialogue in-app
  `ConfirmDialog`) ; **annuler n'ecrit rien** (aucun appel API).
- « **Activer** » (statuts `suspended` / `expired`) : action directe, sans confirmation.
- Les deux passent par `RowActionButton` (icone seule + infobulle + nom accessible, convention #7434).
- **Preservation de l'abonnement** : l'action relit `GET /platform/companies/{id}/subscription`
  puis renvoie **tout l'etat** (`plan_id`, `status`, `subscription_start`, `subscription_end`,
  `notes`). A verifier apres une suspension : la **date de fin d'essai** et les **notes** sont
  intactes (le `PATCH` ecrit `null` pour tout champ non envoye).
- Un echec affiche un **toast d'erreur** (jamais d'echec silencieux) et la liste reste utilisable.

### Hors perimetre (assume et documente)

- La **suppression de tenant** n'est pas livree : aucune route `DELETE /platform/companies/{id}`
  n'existe, et la purge des donnees d'un tenant (schema, invitations, journal d'audit) est un
  parcours en deux temps a part entiere. Elle reste a traiter separement.

### Verification

- `e2e/companies-list-quick-actions.spec.js` : recherche / filtre / pagination cote serveur,
  confirmation de suspension, annulation sans ecriture, preservation de
  `subscription_end` + `notes`, activation directe.
- `e2e/companies-progressive-portfolio.spec.js` : la liste reste utilisable avant la fin du
  scoring du portefeuille (contrat de pagination mis a jour).
- `eslint` et `vite build` (avec `VITE_API_URL`) restent verts ; les **4 locales** (fr/en/ar/tr)
  doivent rendre l'ecran, RTL arabe compris.

## Note de conservation — propagation i18n du module Caméras (#7425, 2026-09-15)

**Aucun scénario de l'admin plateforme n'est modifié.** Le diff touche
`front/admin-dashboard/src/i18n/locales/{fr,en,tr,ar}.json` uniquement parce que
ces fichiers sont **générés** par `shared/i18n/sync/sync-web.js` : le nouveau
bloc `cameras.*` (mur de caméras, détail, permissions, jetons tiers, viewer
public) est propagé mécaniquement du catalogue partagé vers tous ses targets.
Aucun écran de l'admin plateforme ne consomme ces clés — le seul affichage
existant reste le toggle de flag « Surveillance Vidéo » de
`CompanyDetailView.vue`, inchangé. Les scénarios listés ci-dessus restent
valides et inchangés. Même situation que la note de conservation de la
propagation i18n du 2026-09-14 (PR #7350).
## Scenario — nommage produit dans le back-office : « Leopardo — suite metier » (#7518, issue #7428)

### Perimetre du changement

- Seule la **copie** du back-office change : le titre applicatif `app.title` passe de
  « Leopardo RH » a « **Leopardo — suite metier** » (en : « Leopardo — Business Suite » ;
  ar : « ليوباردو — حزمة الأعمال » ; tr : « Leopardo — İşletme Yönetimi Paketi »).
- Le namespace partage **`seoRoot`** (5 cles : titre / description canoniques de la racine, du
  manifeste PWA et de l'image OG) arrive dans le dashboard par la **synchronisation** du catalogue
  partage : `front/admin-dashboard/src/i18n/locales/*.json` sont des fichiers **generes**
  (`shared/i18n/sync/sync-web.js`, cible 1, union semantique #3853) — jamais edites a la main.
- **Aucun** changement de composant, de route, d'etat ni de contrat d'API : ni le `vite build`,
  ni les parcours Playwright existants ne sont touches par ce lot.

### Scenario de recette

1. Charger une vue **connectee** du back-office dans chacune des **4 locales** (fr / en / ar / tr,
   RTL arabe compris) : le titre applicatif affiche le libelle « suite metier » localise, et
   **jamais** « logiciel RH » (decision :
   `docs/REFERENTIEL_PRODUIT/POSITIONNEMENT_SUITE_METIER.md`).
2. Verifier que « **Leopardo RH** » reste le **nom d'une application de la suite** (RH & paie) —
   libelle d'app / de module — et non la categorie du produit ; les noms d'ecrans metier
   (Paie, Conges, Portefeuille clients, ...) sont inchanges.
3. Charger la racine et le manifeste PWA : les phrases canoniques proviennent de `seoRoot`
   (une phrase canonique vit dans le **catalogue partage**, non dupliquee par cible).

### Verification

- `eslint` + `vite build` verts ; parite i18n **x4** (`check-i18n-catalog-parity.sh`) verte ;
  synchronisation `I18N_SYNC_WEB_OK` / `I18N_VALIDATION_OK (4 locales)`.
- Garde de derive du nommage : `dev-hub/tools/check-naming-drift.sh` (baseline
  `dev-hub/tools/naming-baseline.json`) — « suite metier » autorise, « logiciel RH » proscrit
  hors baseline de dette gelee.

> Note de conservation (2026-09-16) : ce lot ne modifie **aucun comportement** du back-office. Il
> est consigne ici parce que le **libelle produit** est une surface visible d'administration (donc
> une attente de recette) et parce que la garde de gouvernance
> (`dev-hub/tools/check-governance.ps1`) exige qu'une modification de
> `front/admin-dashboard/src/**` soit accompagnee de la mise a jour de ce fichier **ou** de
> `docs/GESTION_PROJET/REGISTRE_SCENARIOS_TESTS.md`.

## Scenario — securite session : token super-admin en memoire volatile + CSP durcie du build (#7695, 2026-09-19)

### Ce qui change

- Le bearer super-admin ne vit plus en `sessionStorage` pendant la session active : il est tenu
  en **memoire volatile** par `front/admin-dashboard/src/services/token-storage.js`.
  `sessionStorage` n'est plus qu'un hand-off ephemere de rechargement (consomme — lu puis
  supprime — au boot du module et au retour bfcache `pageshow`, reecrit uniquement a
  `pagehide`/`beforeunload`).
- La CSP de `dist/_headers` est **generee au build** (`scripts/csp.mjs` + plugin `csp-headers`
  de `vite.config.js`) : `script-src 'self'` sans `'unsafe-inline'`, `connect-src` explicite
  derive de `VITE_API_URL`/`VITE_WEBSOCKET_URL` (fin du wildcard `https:`/`wss:` nu).

### Scenario de recette

1. Se connecter au dashboard, puis dans la console DevTools executer
   `sessionStorage.getItem('admin_token')` : le resultat doit etre **null** (le token n'est
   plus lisible par un script injecte en cours de session).
2. Recharger la page (F5) : la session **survit** (hand-off pagehide → boot) et, une fois
   l'app chargee, `sessionStorage.getItem('admin_token')` est de nouveau **null**.
3. Se deconnecter : plus aucun appel API ne porte d'`Authorization`, et aucun residu
   `admin_token` ne subsiste en sessionStorage.
4. Sur le build deploye, verifier le header `Content-Security-Policy` servi :
   `script-src 'self'` (sans `unsafe-inline`) et `connect-src` limite a `'self'` + l'origine
   API (+ l'origine websocket si `VITE_WEBSOCKET_URL` est configuree) ; la SPA charge sans
   violation CSP en console.

### Verification automatique

- Test de garde `front/admin-dashboard/scripts/check-csp-guard.mjs` chaine a `npm run build`
  (execute par `web-ci.yml` et `deploy-admin-dashboard.yml`) : echec si la CSP du build
  contient `'unsafe-inline'` dans script-src, un scheme nu (`https:`, `wss:`, `http:`, `ws:`)
  ou `*` dans connect-src, ou le placeholder non remplace.
- Les specs Playwright existantes restent la non-regression fonctionnelle : elles sement le
  token via `addInitScript` (avant le boot de l'app), chemin identique a un rechargement.

## Note de conservation — catalogues i18n régénérés, étape 2 positionnement (PR #7714, issue #7708, 2026-09-19)

**Aucun changement de comportement de la console admin.** Le diff touche `front/admin-dashboard/src/i18n/locales/{fr,en,tr,ar}.json` uniquement parce que ces catalogues sont **générés** par `shared/i18n/sync/sync-web.js` (union clés partagées + admin-only, checksums #4805) : le débrandage des clés partagées à la source (`seo.llms.summary`, `systemPage`, `partnerPage`, `signupPage`, `welcome`, `marketing` — phrases canoniques P03 ×4 locales) est propagé mécaniquement. Les clés admin-only ne changent pas ici (étape 5, PR #7715). Scénarios existants valides tels quels.
## Note de conservation — marque « Leopardo » dans la console (PR #7715, issue #7709, 2026-09-19)

**Aucun changement de comportement de la console admin.** Le diff ne touche que des chaînes d'affichage (title `index.html`, suffixe de `document.title` du routeur, en-têtes Login/Logout, fallback Growth, catalogues i18n fr/en/tr/ar, aria-labels SVG) : la marque affichée devient « Leopardo » seul (positionnement P03 étape 5, `docs/REFERENTIEL_PRODUIT/POSITIONNEMENT_SUITE_METIER.md`). Les scénarios existants restent valides tels quels, à une exception près : toute assertion e2e qui verrouillait le libellé « Leopardo RH » (titre de page, heading de connexion) doit attendre « Leopardo » — les regex des specs ont été mises à jour dans la même PR. URLs, clés de storage et identifiants inchangés (§4).

## Addendum 2026-10-11 — verticale « Cagnottes solidaires — Paramétrage » (PR #8383, issue #8395, FUND-070)

**Surface** : nouvelle page protégée `/fundraising/settings` dans la console admin (pattern `AccountingSettingsView`), plus entrée nommée et iconée « Cagnottes solidaires » sur la fiche entreprise (verticale `fundraising` du registre des modules).

### Scénarios de recette

1. Tenant avec flag `fundraising` actif : la fiche entreprise affiche « Cagnottes solidaires » (jamais la clé brute) ; la page `/fundraising/settings` affiche moyens de paiement offerts (`enabled_methods`), garde-fous min/max par défaut, montants suggérés, options publiques (anonymat, messages contributeurs, mur des soutiens).
2. Sauvegarde du formulaire : `PUT /api/v1/fundraising/settings` → 200 ; au rechargement, les valeurs persistées sont relues (ligne unique par entreprise — jamais d'id dans l'URL).
3. Tenant sans le flag `fundraising` : la page affiche la bannière dédiée « verticale non activée » (pas d'erreur brute).
4. i18n : les libellés de la page passent par le catalogue (30 clés × fr/en/ar/tr), zéro littéral hardcodé.

### Vérification automatique

- Check requis « Frontend — ESLint + TypeScript » sur la page et la fiche entreprise ; build `vite` + garde CSP.
- Parité et checksums i18n (`validate.js`), garde « no new hardcoded strings » (diff), parité catalogues backend ×4.


## Addendum 2026-10-11 — espace tenant de gestion des cagnottes (PR #8413, issue #8412, FUND-090)

**Surface** : nouvelle page protégée `/fundraising` du portail client (`front/web/src/app/(dashboard)/fundraising/`) — gestion de la verticale « Cagnottes solidaires » par le responsable du tenant (API privée `/fundraising/*`, gate `module.fundraising` + `api.manager:principal,rh`). Distincte de la page PUBLIQUE `/cagnottes/{slug}` (FUND-100).

### Scénarios de recette

1. Tenant avec flag `fundraising` : l'entrée « Cagnottes » apparaît dans la navigation (`client-features`, featureKeys `fundraising`) ; la page liste les cagnottes (statut, collecté / objectif, contributions, solde disponible).
2. Création : le formulaire produit un brouillon (`POST /fundraising/fundraisers`) ; « Publier » le rend encaissable et expose le lien public `/cagnottes/{slug}` (copie en 1 clic) ; pause / reprise / clôture fonctionnent par transitions dédiées.
3. Reversement : la demande (`POST /fundraising/fundraisers/{id}/payouts`) est pré-remplie au solde disponible (règle de solde côté API) ; la liste par cagnotte suit les statuts et « Marquer versé » clôt le cycle (`requested → processing → paid`).
4. Paramétrage : l'onglet dédié lit (`GET`) et enregistre (`PUT`) méthodes offertes, min/max et montants suggérés par défaut, anonymat / messages / mur des soutiens — appliqué immédiatement à la page publique.
5. Tenant sans le flag : bannière « verticale non activée » (403/404 fail-closed, jamais d'erreur brute).
6. i18n : page intégrale fr/en/ar/tr via le catalogue `cagnottesModule.*` (zéro littéral hardcodé — garde « no new hardcoded strings »).

### Vérification automatique

- Jest `src/app/(dashboard)/fundraising/__tests__/fundraising-page.test.tsx` (4 scénarios : liste + publication, création, fail-closed, paramétrage) — check « Frontend — ESLint + TypeScript ».
- Parité i18n (`validate.js`), catalogues mobiles `.arb` régénérés (`sync-mobile.js`, garde `validate-and-sync`).
## Addendum 2026-10-11 — contributions visibles et confirmables dans l'espace tenant cagnottes (PR #8429, issue #8428)

**Surface** : extension de la page protégée `/fundraising` (`front/web/src/app/(dashboard)/fundraising/page.tsx`, FUND-090) — section **Contributions** par cagnotte adossée aux endpoints existants `GET /fundraising/fundraisers/{id}/contributions` et `POST /fundraising/contributions/{id}/confirm`. Motif : recette UX E2E 2026-10-11 — sans cette surface, un don espèces/virement restait `pending` à vie (API seule consommable).

### Scénarios de recette

1. « Contributions » (toggle par carte, pattern « Reversements ») liste les dons : montant, donateur (ou « Anonyme »), méthode, référence, statut (badges pending/completed).
2. Une contribution `pending` de provider `manual` (espèces/virement) expose « Confirmer » → `POST /fundraising/contributions/{id}/confirm`, puis liste et compteurs rafraîchis (collecté, solde disponible, bouton « Reverser les fonds » dès solde > 0). Porte UI identique à la règle backend `ConfirmManualContributionAction`.
3. Une contribution non manuelle (carte/mobile money) ou déjà confirmée n'expose jamais le bouton.
4. i18n ×4 via `cagnottesModule.showContributions/hideContributions/contributionList.*` (zéro littéral hardcodé).

### Vérification automatique

- Jest `src/app/(dashboard)/fundraising/__tests__/fundraising-page.test.tsx` (5 scénarios dont « liste les contributions et confirme un don manuel en attente »).
- Recette navigateur réelle 2026-10-11 (stack locale complète) : don espèces public confirmé depuis l'UI → statut « Confirmée », compteurs mis à jour.

## Addendum 2026-10-11 — page publique de don « cagnotte » (PR #8411, issue #8402, FUND-100)

**Surface** : nouvelle page PUBLIQUE vitrine `/cagnottes/{slug}` (`front/web/src/app/cagnottes/[slug]/`) — surface d'encaissement de la verticale « Cagnottes solidaires », adossée à l'API publique isolée (`throttle:shop-public`, DTO zéro donnée interne).

### Scénarios de recette

1. Slug valide : la page affiche titre, bénéficiaire, catégorie, progression (collecté / objectif, contributeurs) et les seules méthodes offertes par le paramétrage tenant (`enabled_methods`).
2. Don mobile money : montant suggéré ou libre borné, téléphone requis → `POST /public/fundraisers/{slug}/contribute` → écran d'attente (code USSD + instructions) avec polling de statut toutes les 4 s → écran de remerciement à confirmation (référence `FC-…`).
3. Don carte : soumission → redirection vers l'URL Stripe Checkout (`redirect_url` de l'initiation).
4. Mur des soutiens : visible si `show_supporters`, avec anonymat et messages honorés ; désactivé → section absente (404 uniforme côté API).
5. Partage : copie du lien, QR code du lien courant, métadonnées Open Graph servies par `generateMetadata` (titre/description/visuel de la cagnotte).
6. Slug inconnu ou verticale coupée : état « Cagnotte introuvable » (404 uniforme, anti-énumération).
7. i18n : page intégrale fr/en/ar/tr + RTL via le catalogue `cagnotte.*` (zéro littéral hardcodé — garde « no new hardcoded strings »).

### Vérification automatique

- Jest `src/app/cagnottes/__tests__/cagnotte-page.test.tsx` (4 scénarios : don mobile money bout-en-bout, slug inconnu, mur désactivé, cagnotte close) — check « Frontend — ESLint + TypeScript ».
- Parité et checksums i18n (`validate.js`), catalogues mobiles `.arb` régénérés (`sync-mobile.js`, garde `validate-and-sync`).
- Gardes vitrine : mojibake, french-copy, pages orphelines (hors `(landing)` — non concernée).
## Addendum 2026-10-11 — secteur « Association / ONG » de l'entretien de préparation (PR #8401, issue #8400, FUND-080)

**Surface** : l'entretien de préparation (`SetupInterview.tsx`, parcours post-signup) propose une nouvelle valeur de secteur « Association / ONG » (`association`) — mappée côté `SetupInterviewPlanner` à la solution `fundraising` (manifest `FundraisingManifest` enregistré au `SolutionCatalogue`, industrie `SolutionIndustry::Solidarity`).

### Scénarios de recette

1. Tenant qui choisit « Association / ONG » à l'entretien : à la complétion (`POST /setup-interview`), la verticale `fundraising` est activée (feature flag tenant) — le module « Cagnottes solidaires » devient accessible (API privée `/fundraising/*`, console de paramétrage).
2. Repli fail-closed : une valeur de secteur inconnue reste ignorée (aucune activation), la valeur `association` passe le `sanitize` (allowlist étendue).
3. i18n : le libellé de l'option passe par le catalogue (`setupInterview.questions.sector.options.association` × fr/en/ar/tr), zéro littéral hardcodé.

### Vérification automatique

- Unitaires `SetupInterviewPlannerTest` : mapping `association → fundraising` + `sanitize` du nouveau secteur.
- Feature `SolutionManifestConformanceTest` : 11 manifests enregistrés et conformes au contrat Core v2.
- Parité i18n (`validate.js`), catalogues mobiles `.arb` régénérés (`sync-mobile.js`).

## Addendum 2026-10-11 — visibilité vitrine de la verticale « Cagnottes solidaires » (PR #8415, issue #8414, FUND-095)

**Surface** : section « Verticales métier » de la home vitrine — nouvelle carte « Cagnottes solidaires » (icône Gift) pointant vers la nouvelle page pack `/packs/cagnottes` (mécanisme data-driven `pack-pages.ts`).

### Scénarios de recette

1. La home affiche 5 cartes verticales dont « Cagnottes solidaires » ; le lien mène à `/packs/cagnottes` (×4 locales fr/en/ar/tr).
2. `/packs/cagnottes` présente la promesse (lien public de collecte, carte + mobile money, reversement au bénéficiaire), les bénéfices, le contenu inclus et les CTA (création d'espace / conseiller) ; un slug inconnu reste en 404 (`isPackVertical`).
3. i18n : copy ×4 complète via `pack-pages.ts` (chemin exempté PA2-I18N-014), zéro régression sur les 3 packs existants.

### Vérification automatique

- Jest `VerticalsAndZKTeco.test.tsx` (carte présente + lien `/packs/cagnottes`) — check « Frontend — ESLint + TypeScript ».
- Gardes vitrine : mojibake, french-copy, pages orphelines (`/packs/cagnottes` référencé depuis la home).

## Addendum 2026-10-13 — visibilité vitrine de la verticale « VTC & Taxi » (issue #8465)

**Surface** : section « Verticales métier » de la home vitrine — nouvelle carte « VTC & Taxi » (icône CarTaxiFront) pointant vers la nouvelle page pack `/packs/vtc` (mécanisme data-driven `pack-pages.ts`) ; carte ajoutée aussi au hub `/packs`.

### Scénarios de recette

1. La home affiche 6 cartes verticales dont « VTC & Taxi » ; le lien mène à `/packs/vtc` (×4 locales fr/en/ar/tr).
2. `/packs/vtc` présente la promesse limitée au livré (dispatch au chauffeur disponible le plus proche via le core géo PostGIS, réservation invitée sans compte sur la marketplace publique, suivi par référence + code, annulations tracées et notifiées), les bénéfices, le contenu inclus et les CTA (création d'espace / conseiller) ; un slug inconnu reste en 404 (`isPackVertical`). Promesse honnête : pas de paiement en ligne ni d'app chauffeur (lots dédiés, mentionnés en note).
3. i18n : copy ×4 complète via `pack-pages.ts` (chemin exempté PA2-I18N-014), zéro régression sur les 4 packs existants.

### Vérification automatique

- Jest `VerticalsAndZKTeco.test.tsx` (6 cartes dont « VTC & Taxi » + lien `/packs/vtc`) — check « Frontend — ESLint + TypeScript ».
- Gardes vitrine : mojibake, french-copy, pages orphelines (`/packs/vtc` référencé depuis la home et le hub `/packs`).

## Addendum 2026-10-17 — plan de sièges Travel OS (BC-24, issues #8600/#8601/#8602)

**Surface** : nouveau composant back-office `front/admin-dashboard/src/components/travel/TravelSeatMap.vue`
(plan de sièges du véhicule), alimenté par les sièges **réels** du trajet et la
disposition du véhicule affecté. Même source de vérité que le plan grand public
(`front/travel-web/src/components/seat-map.tsx`) via le helper pur partagé
`front/travel-web/src/lib/seat-layout.ts`.

### Scénarios de recette

1. **Disposition réelle** : pour un véhicule de 40 places en 2+2, le plan rend 10 rangées et 5 colonnes
   avec une colonne couloir centrale (sièges 1,2 │ 3,4) ; une dernière rangée partielle ne fabrique aucun siège.
2. **États distinguables sans couleur** : chaque état (libre, sélectionné, réservation en cours, réservé,
   paiement en attente, vendu, bloqué, indisponible) porte un **symbole** non coloré, un **libellé texte** et un
   `aria-label` (« Siège 12, Vendu ») ; la légende est en icône + texte. Vérifiable en niveaux de gris / impression N&B.
3. **Lecture seule vs sélection** : sans écouteur `toggle`, le plan est en lecture seule ; seuls les sièges
   `free`/`selected` sont activables — tous les autres états sont `disabled`.
4. **Référence de réservation** : pour un siège rattaché, l'infobulle du responsable affiche
   « <état> — <référence> », jamais de PII passager.
5. **i18n** : libellés `travel.seats.*` ×4 locales (fr/en/ar/tr) via `translate(locale, clé)` ; aucune chaîne
   utilisateur codée en dur (garde `check-i18n-diff` verte).
6. **Non-régression réservation** : le plan n'écrit rien — la disponibilité reste validée côté serveur
   (verrou `FOR UPDATE`), un siège pris entre-temps produit un refus conflictuel et un rafraîchissement.

### Vérification automatique

- `npx vitest run src/lib/seat-layout.test.ts` (front grand public) → 10/10 — check « Frontend — ESLint + TypeScript ».
- `npx eslint src/components/travel/TravelSeatMap.vue` → 0 erreur.
- Gardes du dépôt : `check-i18n-diff`, `check-web-design-tokens.sh`, `check-i18n-catalog-parity.sh`.
- E2E Playwright du back-office : le composant n'est pas encore monté dans une vue route (intégration ultérieure) —
  la recette ci-dessus se joue au niveau composant/unité tant que le branchement de vue n'est pas livré.

## Addendum 2026-10-18 — URL d'API stable du dashboard (#8707, issue #8709)

### Ce qui change

Le dashboard admin ne grave plus l'URL d'un fournisseur dans son bundle. Il résout
sa base d'API dans `src/services/api-base-url.js` : `VITE_API_PROXY_BASE_URL`
(proxy du front web) prioritaire, `VITE_API_URL` (appel direct) en second, échec
explicite en production si aucune n'est posée.

### Scénarios de recette

1. **Build sans proxy** : un build de production sans `VITE_API_PROXY_BASE_URL` ni
   `VITE_API_URL` échoue avec un message portant `[admin-dashboard]` ; aucune
   sortie `dist/` n'est produite (garde `vite.config.js`).
2. **Build nominal** : les workflows dev et prod injectent
   `VITE_API_PROXY_BASE_URL` ; `dist/assets/*.js` ne contient **aucune** occurrence
   de `.onrender.com` et contient l'URL du proxy.
3. **CSP** : `connect-src` du `dist/_headers` porte l'origine du **proxy**
   (et non celle d'un fournisseur) ; `node scripts/check-csp-guard.mjs` répond OK.
4. **Préflight navigateur** : `OPTIONS` depuis `https://leo-admin.pages.dev` vers le
   proxy renvoie `204` avec `Access-Control-Allow-Origin` égal à cette origine ;
   l'appel `POST /platform/auth/login` qui suit renvoie `200` + token.
5. **Garde-fou de production** : un build de prod avec `VITE_API_URL` absolue et
   sans `VITE_ALLOW_DIRECT_API_IN_PROD=true` échoue au chargement du module.
6. **Aucune régression de fallback** : en dev/test sans variable, le module
   retombe sur `http://localhost:8000/api/v1` avec un `console.warn` préfixé.

### Vérification automatique

- `npx vite build` (avec `VITE_API_PROXY_BASE_URL`) → OK, puis
  `grep -c onrender.com dist/assets/*.js` → 0.
- `npx eslint src/services/api-base-url.js src/services/api.js` → 0 erreur.
- `node scripts/check-csp-guard.mjs` → OK.
- Gardes du dépôt : `check-i18n-diff` (messages préfixés `[admin-dashboard]`),
  `check-ci-secrets-doc.sh` (`DEV_API_PROXY_BASE_URL` documenté), `actionlint`.

## Note de conservation — propagation i18n des clés `discovery.*` (PR #8790, issue #8792, 2026-10-21)

**Aucun changement de comportement du back-office.** Le diff sur `front/admin-dashboard/src/i18n/locales/{fr,en,ar,tr}.json` est uniquement la régénération mécanique (`shared/i18n/sync/sync-web.js`) des 18 clés partagées `discovery.*` introduites pour les **fiches publiques web** `/boutiques/{slug}` (Retail) et `/operateurs/{slug}` (VTC) : libellés de type (`typeRetailShop`, `typeVtcOperator`), titres de section, compteurs et états « introuvable ». Aucun écran de la console ne consomme ces clés — elles sont servies par le catalogue partagé, comme les lots i18n précédents. Scénarios existants valides tels quels.

Vérifié : `node shared/i18n/sync/sync-web.js` → `I18N_SYNC_WEB_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**, `git diff --exit-code` **propre** après les trois syncs (web, mobile, backend).

## Note de conservation 2026-10-21 — clés i18n `discovery.company*` (fiche publique `/commerce/[slug]`, Trade) propagées aux catalogues du back-office

**Aucun changement de comportement.** Le diff sur `front/admin-dashboard/src/i18n/locales/{fr,en,ar,tr}.json` est uniquement la régénération mécanique (`shared/i18n/sync/sync-web.js`) des **6 clés partagées** `discovery.company*` introduites pour la **fiche publique web** `/commerce/[slug]` de la verticale Trade (P2-01, #8802) : `companyTitle`, `companyAboutTitle`, `companyImport`, `companyExport`, `companyDomestic`, `companyNotFoundTitle`. Aucun écran de la console ne consomme ces clés — elles sont servies par le catalogue partagé, comme les lots i18n précédents. Scénarios existants valides tels quels.

Vérifié : `node shared/i18n/sync/sync-web.js` → `I18N_SYNC_WEB_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`, et `git diff --exit-code` **propre** après les trois syncs (web, mobile, backend).

## Note de conservation 2026-10-27 — section « Growth & Search Intelligence » (GSI-10, #8521)

**Nouvelle surface de back-office, aucun scénario existant modifié.** La console gagne une section `search-intel` (7 vues : `Overview`, `Seo`, `Sea`, `Aeo`, `Geo`, `Content`, `Competitors`, `Integrations`) alimentée par les endpoints `/platform/search-intel/*` déjà livrés (GSI-8 #8519, GSI-12 #8523). Les scénarios de recette ci-dessus restent valides : ils portent sur le build, le proxy, la CSP et le préflight, que cette section ne touche pas.

### Scénarios de recette de la nouvelle section

1. **Navigation** : la section n'apparaît dans le menu que pour un rôle portant `search_intel.view` ; un rôle `support` ne la voit pas (et un accès direct par URL renvoie 403, pas un écran vide).
2. **État vide honnête** : sans connecteur configuré, chaque vue affiche un état vide actionnable (« connecter un fournisseur ») et **aucun chiffre inventé** — pas de `0` présenté comme une mesure.
3. **Connecteur non vérifié** : un connecteur configuré mais non testé reste affiché « non connecté » ; l'écran ne revendique jamais une connexion que `/test` n'a pas prouvée.
4. **Pagination** : les listes (`useSearchIntelList`) chargent par page et n'affichent pas un total tronqué comme s'il était complet.
5. **i18n** : les 4 locales (fr/en/ar/tr) portent les mêmes clés ; `check-i18n-catalog-parity.sh` et `validate.js` verts.

### Vérification automatique

- `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`.
- `bash dev-hub/tools/check-i18n-catalog-parity.sh` → parité ×4.
- `npx eslint src/views/search-intel src/composables/useSearchIntelList.js` → 0 erreur.

## Note de conservation 2026-10-28 — restauration du catalogue i18n admin (1 272 clés perdues, refs #8980)

**Aucun scénario existant invalidé ; la surface ne change pas, elle retrouve ses libellés.**

Le merge `8890f8ba3` a écrasé `front/admin-dashboard/src/i18n/locales/*.json` : le catalogue admin est passé de **8 202 à 7 502 clés en `fr`**, soit **1 272 libellés perdus** — dont `accounting.dashboard.title` (« Tableau de bord comptable »), `companies.totalCount` (`:count sociétés`), l'ensemble de `accounting.activation.*` (31 clés), `accounting.settings.*` (31), `team.platform.*` (52), `travel.common.*` (38), `travel.network.*` (35), `sa.settings.*` (31), `fundraising.settings.*` (30), `travel.reports.*` (27), `travel.catalog.*` (26). À l'écran, `translate()` rendait une chaîne vide : titres de page, libellés de boutons et intitulés de colonnes disparaissaient **sans erreur ni trace**.

**Cause, et pourquoi les gardes existantes ne l'ont pas vu.** `sync-web.js` écrit `deepMerge(adminCurrent, sharedData)` : la valeur **partagée gagne** sur la valeur locale. Toute clé absente de `shared` mais présente côté admin survit à un merge récursif — sauf si un merge de branche remplace le fichier entier, ce qui est exactement ce qui s'est produit. `validate.js` et `check-i18n-catalog-parity.sh` sont restés **verts tout du long** : ils vérifient la parité entre locales et la cohérence des checksums, pas la conservation d'un catalogue dans le temps. Le défaut a donc passé les 4 gardes i18n sans être vu, et n'a été révélé que par l'E2E Playwright (locator introuvable).

**Décision — restauration côté admin uniquement, jamais côté `shared`.** Les 1 272 clés sont **admin-only** : vérifié, aucune n'existe dans `shared/i18n/locales/*`, ni avant ni après le merge. Les remonter dans la source canonique les aurait diffusées au portail client (`front/web`) et au mobile par les syncs dérivés — une fuite de surface pour un correctif de surface.

**Décision — complétude vérifiée par diff de clés, pas par relecture.** La restauration est un merge récursif dont l'état courant gagne et l'état pré-merge ne remplit que les manques, appliqué aux **4 locales**, puis `sync-web.js` officiel pour régénérer `versions.json`. Elle est **idempotente** : `sync-web.js` rejoué deux fois laisse les fichiers identiques (hash SHA-256 stable), ce qui garantit qu'aucun run ultérieur ne re-supprimera ces clés.

### Vérification automatique

- `node shared/i18n/validators/validate.js` → **`I18N_VALIDATION_OK (4 locales)`**
- `bash dev-hub/tools/check-i18n-catalog-parity.sh` → **parité OK** (backend, shared, ARB mobile — 4 langues)
- `python3 dev-hub/tools/check-i18n-locale-parity.py` → 7 168 clés, **0 manquante** sur en/ar/tr
- `node shared/i18n/sync/sync-web.js` rejoué → **idempotent** (aucun diff)
- E2E `accounting-dashboard-golden.spec.js` → le locator `Tableau de bord comptable` est de nouveau rendu
- E2E `companies-list-quick-actions.spec.js` → le locator `/26 sociétés/` est de nouveau rendu

### Scénarios de recette rétablis

1. **Titre du dashboard comptable** : `/accounting/dashboard` affiche « Tableau de bord comptable », plus de zone vide en en-tête.
2. **Compteur de sociétés** : la liste des sociétés affiche « 26 sociétés », plus de compteur vide.
3. **Tunnel d'activation comptable** : les 31 libellés `accounting.activation.*` (étapes, CTA, messages d'erreur) sont rendus.
4. **Réglages comptables** : les 31 libellés `accounting.settings.*` sont rendus, y compris les intitulés de champs.
5. **Équipe plateforme** : les 52 libellés `team.platform.*` sont rendus.
6. **Aucune régression de surface** : les clés déjà présentes n'ont pas été réécrites (l'état courant gagne) ; `git diff` ne contient que des additions.

## Note de conservation 2026-11-02 — couloir 16 M3 : aucune surface admin modifiée (issue #9105, PR #9108)

**Aucun écran du dashboard admin n'est touché par ce lot.** La note est requise parce que le diff contient des fichiers sous `front/web` (l'onglet Activités de la PWA publique et les catalogues i18n partagés), et que la garde de gouvernance ne distingue pas la PWA publique du dashboard admin.

- **Ce qui change côté web** : uniquement la PWA publique du couloir 16 (`/decouvrir`, `/conversations`) et les catalogues `shared/i18n/locales/*.json` (23 clés `publicApp.*` ajoutées, propagées par `sync-web.js`). Aucune route `/admin`, aucun composant du dashboard, aucune permission `settings.manage` n'est modifiée.
- **Le seuil de catégories par ville** reste éditable via `GET`/`PUT /admin/platform/discovery/settings` livré en M1 (#9102) : ce lot ne le touche pas, il ne fait que consommer les catégories déjà exposées.
- **Scénarios admin existants valides tels quels** : les 6 scénarios de la note précédente (titres de dashboard, compteurs, tunnels d'activation, réglages, équipe plateforme, non-régression de surface) restent inchangés.
- **Vérification** : `I18N_VALIDATION_OK (4 locales)`, parité ×4 verte, et `git diff --exit-code` propre après les trois syncs (web, mobile, backend).

## Note de surface 2026-11-08 — BC-10 : deux écrans super admin du portail d'offres (issues #9198/#9199/#9202, PR #9203)

**Deux écrans du dashboard admin sont ajoutés** par le lot BC-10 (portail public d'offres d'emploi) :

- **`JobSourcesView.vue`** — configuration des connecteurs d'agrégateurs (Indeed, LinkedIn, Glassdoor, Adzuna, Jooble, flux personnalisé). Actions : configurer, tester, synchroniser (synchrone ou en file), révoquer. L'état de chaque connecteur est affiché honnêtement : `not_connected` est un état de premier rang, pas une erreur.
- **`ImportedOffersView.vue`** — les offres réellement importées, avec leur provenance. C'est le contrôle qui rend visible un connecteur « connecté » qui ne remonte aucune offre.

**Routes admin** : les deux écrans sont servis sous `recruitment.view` (lecture) ; les gestes d'écriture (configurer, tester, synchroniser, révoquer) exigent `recruitment.manage`. Aucune permission `settings.manage` n'est modifiée.

**Scénarios à vérifier** :

1. **Aucun secret pré-rempli** — le formulaire de configuration ne réaffiche jamais un secret existant ; seul un booléen `has_credentials` indique qu'une configuration existe.
2. **Verdict de test relayé** — le message affiché après « tester » est celui du serveur, y compris quand le fournisseur répond qu'il n'est pas câblé (aucune promesse d'accès non vérifié).
3. **Connecteur sans offre visible** — un connecteur `connected` qui n'a importé aucune offre est distinguable à l'écran (c'est la raison d'être de `ImportedOffersView`).
4. **Synchronisation idempotente** — relancer une synchronisation n'affiche pas de doublons dans la liste des offres importées.
5. **Panne fournisseur** — un connecteur en `error` reste affiché avec son état, sans casser les autres écrans.
6. **Aucune régression de surface** — les écrans existants du dashboard ne sont pas touchés ; `git diff` sur `front/admin-dashboard/src/` ne contient que des additions (les deux nouvelles vues et leurs routes).

**Vérification** : `npx tsc --noEmit` exit 0 sur `front/web` ; les deux vues sont en Vue 3 + TypeScript et n'introduisent aucune dépendance nouvelle.

## Note de surface 2026-11-10 — ouverture d'espace d'essai (issues #9305/#9306, PR #9310)

**Aucun écran du dashboard super admin n'est ajouté, retiré ou modifié.** La
surface `front/admin-dashboard/src/` ne change que par la propagation i18n
standard : `node shared/i18n/sync/sync-web.js` a réécrit les quatre catalogues
`front/admin-dashboard/src/i18n/locales/*.json` après l'ajout d'une clé
`signup.activateElsewhere` dans `shared/i18n/locales/*.json`. Ces catalogues sont
des unions (le merge préserve les clés admin-only), donc aucune clé existante ne
disparaît.

Le lot corrige le parcours d'ouverture d'un espace d'essai côté vitrine et API :

- `POST /trial/signup` en `self_service` bascule sur le provisioning guidé quand
  l'OTP ne peut pas partir (plus de `503 TRIAL_OTP_SEND_FAILED`) ;
- `GET /trial/status` expose `activation_url` tant que le mot de passe n'est pas
  défini, relayé par le proxy Next `/api/forms/trial-status` ;
- l'écran de suivi du tunnel `/signup` affiche une issue de secours vers
  `/auth/set-password`.

**Scénarios à vérifier** :

1. **Non-régression de la surface admin** — `git diff` sur
   `front/admin-dashboard/src/` ne contient que les quatre fichiers de locales
   réécrits par le sync, aucune vue, aucun routeur, aucune permission.
2. **Parité i18n ×4** — `check-i18n-catalog-parity.sh` reste vert et
   `node shared/i18n/validators/validate.js` renvoie `I18N_VALIDATION_OK`.
3. **Panne du mailer** — un signup `self_service` répond 200 (`workflow:
   guided_trial`, `otp_sent: false`) et l'espace atteint `ready`.
4. **Chemin de connexion garanti** — `activation_url` pointe sur
   `/auth/set-password?token=…`, jamais sur `/auth/activate/[token]` (réservé aux
   invitations collaborateur), et disparaît une fois le mot de passe défini.
5. **Non-régression du parcours vérifié** — quand l'OTP part, la réponse reste
   `pending_verification` avec `workflow: self_service` et `otp_sent: true`.

**Vérification** : `Pint --test` PASS sur les fichiers PHP touchés ;
`npx tsc --noEmit` et `npx eslint --max-warnings 0` verts sur `front/web` ;
`npx jest` 33 tests passés ; `validate.js` OK sur 4 locales.

## Note de scénario 2026-11-13 — page Factures comptables (#9380, lot #9397)

La page `/accounting/invoices` (`front/web/src/app/(dashboard)/accounting/invoices/page.tsx`)
est la première surface web du lot comptable. Quatre scénarios sont verrouillés
par `__tests__/invoices-page.test.tsx` :

1. **Filtre par statut** — le `<select>` porte le nom accessible
   « Filtrer par statut » (clé `accountingModule.invoicesStatusFilter`) et
   déclenche `GET /accounting/documents?status=…`.
2. **Création de brouillon** — le formulaire poste sur
   `POST /accounting/documents` et la liste se rafraîchit.
3. **Annulation refusée (403)** — sur une facture payée, le message du backend
   est affiché tel quel (`invoicesActionError`), pas un message générique.
4. **Pas d'action d'annulation sur une facture payée** — le bouton n'est pas
   rendu, la règle #9379 est donc visible côté UI et pas seulement côté API.

**À retenir** : les 37 clés `accountingModule.invoices*` doivent exister dans
`shared/i18n/locales/*.json` (4 locales) — `sync-web.js` les propage vers
`front/web` et `front/admin-dashboard`. Une clé utilisée dans le JSX mais
absente du catalogue partagé casse à la fois `validate-and-sync` et le nom
accessible du contrôle, donc le test.
## Scénario — inventaire des chambres d’hôtel TravelAgency (#10718)

- `GET /api/v1/travel/hotels/{hotel}/rooms` renvoie des pages SQL de 50 chambres par défaut, au plus 100, ordonnées par numéro puis ID et limitées à l’hôtel du tenant.
- Le catalogue suit les pages jusqu’à `meta.last_page` avant de rendre l’inventaire; une page partielle ne doit pas masquer des chambres.
- Le test API traverse 65 chambres sur trois pages et vérifie l’ordre, l’absence de perte ou de doublon et le refus d’une page de plus de 100 éléments.

## Scénario — étapes de route TravelAgency (#10718)

- `GET /api/v1/travel/routes/{route}/stops` limite chaque réponse à 50 étapes par défaut et 100 maximum; le tri `rank`, puis `id`, et les métadonnées de pagination permettent une lecture complète tenant-scoped.
- Le panneau « Étapes » de `/travel/network` suit `meta.last_page` avant d’afficher la séquence complète.
- Le test API crée 65 étapes, parcourt les trois pages, compare tous les identifiants dans l’ordre et refuse `per_page=101`. Le scénario Playwright `e2e/travel-network-stops.spec.js` simule 101 étapes et vérifie que le panneau demande la deuxième page.

## Scénario — catalogue des positions d’annonce TravelAgency (#10718)

- `GET /api/v1/travel/advert-positions` garde le filtre de société, renvoie au plus 50 éléments par réponse et ordonne par `code`, puis `id`; `meta.next_cursor` et `meta.has_more` portent la suite.
- Le dashboard suit les curseurs jusqu’à la dernière page avant de rendre le catalogue. Un indicateur `has_more` sans curseur est une erreur visible, pas une liste partielle silencieuse.
- Le test API crée 64 positions et une position d’une autre société : les deux pages doivent rendre les 64 codes dans l’ordre, sans doublon ni ligne étrangère. Le scénario Playwright `e2e/travel-content.spec.js` sert deux pages simulées et vérifie que les positions des deux pages apparaissent dans le dashboard.

## Scénario — annuaire des sites touristiques TravelAgency (#10718)

- `GET /api/v1/travel/tourist-sites` et `/search` renvoient des pages SQL de 50 lignes par défaut, au plus 100, avec l’ordre `name, id` et des métadonnées `current_page`, `last_page`, `total`.
- `/travel/content` suit chaque page de l’API avant d’appliquer son tri et sa recherche locaux; le scénario Playwright `e2e/travel-content.spec.js` simule deux pages et vérifie que le site de la seconde apparaît.
- Le test API traverse 65 sites sur trois pages pour l’annuaire et la recherche par ville. Le scénario Playwright `e2e/travel-content.spec.js` simule deux pages et vérifie que le site de la seconde apparaît.

## Scénario — liste des quiz TravelAgency (#10718)

- `GET /api/v1/travel/quizzes` renvoie 50 quiz au maximum par défaut, accepte `page` et `per_page` jusqu’à 100, filtre les statuts `draft`, `published` et `closed`, et conserve le tri `id DESC` dans le périmètre de la société authentifiée.
- Le test API parcourt 65 quiz sur deux pages, contrôle les métadonnées, vérifie qu’une autre société ne fuit pas dans la liste et refuse `per_page=101` ainsi qu’un statut inconnu.
- Un quiz garde une liste complète de 1 à 50 questions; le détail participant ne révèle jamais `correct_option_index`, et la liste gestion le réserve au rôle manager. L’API sérialise les ajouts concurrents et répond 422 à la 51e question.
- Les vues `/travel/content` et `/travel/quizzes` suivent toutes les pages avant d’afficher leur tableau. Le scénario Playwright `e2e/travel-content.spec.js` simule deux pages et vérifie que les quiz des deux pages apparaissent.

Les référentiels `GET /api/v1/travel/advert-types` et `GET /api/v1/travel/advert-prices` appliquent le même contrat : curseur stable de 50 lignes, filtre société et métadonnées `next_cursor` / `has_more`. Le catalogue admin suit toutes les pages; les tests API parcourent 64 types et 64 tarifs, et Playwright vérifie deux pages pour les deux listes.

## Scénario — clés distributeur TravelAgency (#10718)

- `GET /api/v1/travel/distributor-keys` renvoie au plus 50 clés par défaut, 100 maximum, en ordre décroissant d’identifiant; `meta` décrit les pages suivantes.
- Le test API traverse 65 clés sur trois pages sans perte ni doublon, refuse `per_page=101`, et vérifie que le token brut et son hash n’apparaissent dans aucune entrée.
