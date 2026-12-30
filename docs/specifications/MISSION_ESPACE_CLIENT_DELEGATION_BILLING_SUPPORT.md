# Spécification — Espace client : délégation d'accès, facturation, support, crédits IA

> **Statut** : validée par le fondateur (mandat direct, session du 2026-09-19 — carte blanche
> donnée à l'agent pour spécifier, ouvrir les issues, implémenter et merger).
> **Périmètre freeze 60j** : billing/checkout = ✅ autorisé (funnel) ; tickets support = rattaché
> au SLA pilotes ; crédits IA = exception de scope **décidée par le fondateur** (issue marquée
> `[FREEZE-EXCEPTION]`).
> **BC concernés** : BC-01 PLATFORM, BC-02 TENANT, BC-21 BILLING, BC-23 AI.

## 1. Contexte

Leopardo a deux espaces web : `front/admin-dashboard` (super-admin plateforme) et `front/web`
(portail unique du client/tenant — fondateur de PME et ses collaborateurs). Le fondateur veut
garantir quatre capacités côté client :

1. **Délégation d'accès** : le responsable du tenant (principal) invite des collaborateurs et
   leur délègue l'accès à des modules précis (marketing, comptabilité, tickets…), de façon
   **composable** (plusieurs modules par collaborateur). Le collaborateur reçoit un email
   d'invitation et accède uniquement à son périmètre.
2. **Facturation** : le client dispose d'un espace où payer ses factures d'abonnement Leopardo
   et **recevoir** sa facture (email + PDF), y compris en mode sandbox tant que les identifiants
   bancaires réels ne sont pas posés.
3. **Tickets support** : le client ouvre des tickets depuis son espace ; l'administration
   plateforme les reçoit et y répond ; la gestion des tickets est **délégable** à un
   collaborateur comme n'importe quel module.
4. **Crédits IA** : à côté de l'abonnement, achat **facultatif** de tokens IA, visible
   **uniquement** dans l'espace Facturation.

## 2. État des lieux (audit du 2026-09-19, main @ 953a685)

| Capacité | Existant | Manques |
|---|---|---|
| Invitations collaborateurs | `user_invitations`, `UserInvitationService`, mail d'activation par lien (choix du mot de passe par l'invité — plus sûr que des identifiants en clair), UI `settings/team` (#7555) | pas de révocation d'invitation ; rôles proposés limités |
| Accès par module | `api.manager:<roles>` (enum `manager_role`), `hasRoleAccess()` front | 1 seul rôle par collaborateur, pas de composition multi-modules ; front autorise par défaut hors modules listés ; rien pour « support » |
| Billing | Module `Billing` complet (plans, souscription, factures PDF, checkout/portal Stripe, webhooks idempotents) | aucun email de facture/reçu ; `stripe_invoice_id` jamais rapproché ; prix dupliqués (env / plans admin / `GenerateMonthlyInvoices`) |
| Tickets | API tenant complète (`/support-tickets`), UI admin plateforme (`SupportTicketsView.vue`), permission plateforme `support.manage` | **aucune UI tenant** dans front/web (i18n déjà prête) ; zéro notification email ; pas de délégation tenant |
| Crédits IA | Budgets techniques (`TokenBudgetGuard`), quotas en cache **volatils** avec plan codé en dur `'starter'` | tout est à créer : ledger, achat one-shot Stripe, décompte persistant, UI billing |

## 3. Cible

### 3.1 Délégation par module (BC-02 TENANT)

- Nouvelle table **tenant** `employee_module_grants` (`company_id` obligatoire — preset
  multitenancy) : `employee_id`, `module_key`, `granted_by_employee_id`, timestamps ;
  unique (`company_id`,`employee_id`,`module_key`).
- `module_key` ∈ registre fermé : `marketing`, `accounting`, `support`, `crm`, `showcase`,
  `hr`, `billing_view` (extensible par constante, pas d'entrée libre).
- API (principal uniquement) : `GET/PUT /api/v1/employees/{id}/module-grants`.
- Enforcement : le middleware d'accès module accepte `manager_role` historique **ou** grant
  explicite. Le `principal` a implicitement tout.
- Front `settings/team` : composition des modules par collaborateur (cases à cocher),
  libellés FR/EN/AR/TR. `hasRoleAccess()` passe en **refus par défaut** + prise en compte
  des grants (le menu ne montre que le périmètre accordé).
- Invitations : ajout `DELETE /invitations/{id}` (révocation) + bouton UI.
- L'email d'invitation existant (lien d'activation) reste le canal de remise des accès.

### 3.2 Tickets côté client + notifications (BC-01 PLATFORM)

- Page `front/web` `(dashboard)/support` : liste (statut, catégorie, priorité), création,
  fil de messages, réponse, clôture — consomme l'API existante `/api/v1/support-tickets`,
  réutilise les clés i18n `support_tickets` déjà présentes.
- Accès : visible pour `principal` + collaborateurs ayant le grant `support` (cf. 3.1).
- Emails : nouveau ticket → équipe plateforme (super-admins avec `support.manage`) ;
  réponse plateforme → auteur du ticket ; réponse client → admin assigné (ou équipe).
  Mailables i18n via `EmailTemplateResolver`, envoi en queue.
- Entrée de menu + badge de statut dans le layout dashboard.

### 3.3 Facturation aboutie (BC-21 BILLING)

- **Email de facture** à l'émission (`GenerateMonthlyInvoices`) et **reçu** au passage à
  `paid` (webhook) — PDF joint, i18n.
- **Rapprochement Stripe** : écrire `stripe_invoice_id` à la création/paiement Stripe et
  faire transiter la facture interne vers `paid` sur `invoice.paid`.
- Source de prix unique : `GenerateMonthlyInvoices` lit les plans admin (table `plans`),
  suppression de `PLAN_PRICES` codé en dur.
- Sandbox : le flux complet (checkout simulé → facture → email) reste jouable avec
  `SANDBOX_CHECKOUT=true` sans identifiants bancaires réels.

### 3.4 Crédits IA (BC-23 AI / BC-21 BILLING) — `[FREEZE-EXCEPTION]` décidée fondateur

- Tables tenant : `ai_credit_ledger` (achats +, consommation −, `company_id`, idempotence
  webhook) ; solde = somme du ledger (ou table de solde matérialisée).
- Packs de tokens (constantes versionnées) ; achat via Stripe Checkout `mode=payment`
  one-shot ; webhook `checkout.session.completed` (mode payment) crédite le ledger,
  idempotent via `WebhookEventRegistry`.
- Consommation : `AIRateLimiter` dérive le plan réel via `EntitlementGuard`
  (fin du `'starter'` codé en dur), quota du plan d'abord, puis débit des crédits achetés ;
  compteur persistant en DB, plus de cache volatil. Fail-closed si solde nul.
- UI : section « Crédits IA » **uniquement** dans `(dashboard)/billing` — solde, packs,
  historique. Facultative : aucun blocage d'abonnement si jamais achetée.

## 4. Hors périmètre

- Config PSP par l'admin + profils de paiement tenant (lot BC-21 « deep maturity », backlog).
- Rôles personnalisés définissables par le tenant (matrice permission×module libre).
- Pièces jointes dans les tickets ; temps réel (broadcast `support.ticket.created`).
- Envoi de mots de passe en clair par email (refusé : le lien d'activation est conservé).

## 5. Critères d'acceptation globaux

- Chaque lot passe les 4 checks requis (PHPStan Strict, Module Structure Validator,
  Frontend ESLint+TS, actionlint) + gardes migrations (collisions basename, zéro
  `Schema::create` dupliqué).
- Toute nouvelle table tenant porte `company_id` ; aucune fuite cross-tenant (tests).
- i18n fr/en/ar/tr pour toute chaîne UI/email ; entrées `CHANGELOG.md` par PR.
- Issues fermées par `Closes #N` dans le body des PRs de lot (PA2-OPS-008).


Cette proposition reste distincte des tickets de support de Leopardo décrits plus haut : elle vise le support que chaque entreprise cliente rend à ses propres clients. Elle n’est pas encore approuvée pour implémentation.

## 6. Proposition distincte — Support client et conversations multi-tenant
**Issue de cadrage :** [#10849](https://github.com/kitokoh/leopardo-hr/issues/10849)
**Statut :** proposition de produit et d’architecture, avant implémentation
**Nom de travail :** « Service client » — nom commercial, logo et domaine à décider
**Référence produit :** Intercom, utilisé comme référence d’expérience et de fonctions, pas comme identité de notre produit

### 6.1 Décision proposée

Créer une offre propriétaire de conversations et de support client, présentée comme un produit frère de Verinox dans Leopardo Business. Chaque tenant gère les échanges avec **ses propres clients** dans une boîte partagée et peut intégrer un widget sur son site.

Ce produit ne remplace ni Verinox, ni son support opérateur, ni la boîte Gmail connectée du module Communication. Il peut à terme servir Verinox lui-même comme un workspace séparé, mais seulement après que le contrat générique et son isolation soient éprouvés.

La piste recommandée est un produit Leopardo de première partie. Une connexion à un workspace Intercom existant peut devenir un connecteur facultatif distinct. Pour un connecteur public multi-tenant, les comptes clients se lient avec OAuth et des scopes minimaux; il ne faut jamais leur demander de copier un jeton d’accès.

### 6.2 Ce que montre la référence

L’expérience Intercom associe quatre parties dans un même service :

1. Un point d’entrée client dans le site ou l’application (Messenger), avec conversation et libre-service.
2. Une boîte partagée pour l’équipe, avec contexte client et traitement des demandes.
3. Des tickets et des règles de circulation pour les cas qui exigent un suivi.
4. Des canaux, de l’automatisation, de l’analyse et de l’assistance IA ajoutés autour du flux principal.

La leçon produit est de conserver le contexte d’une demande entre le widget, l’équipe et son éventuel ticket. Il faut commencer par un parcours complet de conversation humaine avant d’ajouter les canaux et automatisations les plus coûteux.

La référence saisie était `interface.com`, qui présente une entreprise de revêtements de sol. Le cadrage retient Intercom comme hypothèse fonctionnelle.

### 6.3 Audit du dépôt

| Brique actuelle | Ce qu’elle couvre | Ce qu’elle ne couvre pas pour ce produit |
|---|---|---|
| BC-29 `Communication` | Boîtes Gmail connectées par utilisateur, synchronisation, classification, propositions IA et relances | Pas de widget client, de boîte d’équipe omnicanale ou de gestion générique des demandes des clients des tenants |
| `VerinoxCommerce` | Comptes clients Verinox, leurs tickets et la file des opérateurs Verinox | Données et autorisations propres à Verinox; ce n’est pas encore une offre activable pour chaque entreprise Leopardo |
| `Notification` / `/chat` | Notifications et conversations pour les parcours existants de Leopardo | Pas le contrat d’un helpdesk commercial générique |
| `CRM` et canaux | Contacts, consentements et capacités de communication existantes | À réutiliser via des contrats publics lorsque pertinent; ne pas importer les détails internes des modules |
| Vitrine Business et workspaces web | Une vitrine B2B et des racines applicatives indépendantes, dont Verinox; BC-49 `CUSTOMER_SUPPORT` existe au registre en état planifié | La fiche et l’identité publique n’existent pas; le BC-49 doit couvrir le widget et la boîte partagée au-delà du cadrage initial centré tickets/centre d’aide |

Le BC-49 `CUSTOMER_SUPPORT` est déjà réservé et planifié. Le premier travail doit aligner son périmètre et ses contrats sur le produit générique; ne pas créer un second BC. Renommer `/communication` ou afficher une carte marketing seule ne suffirait pas.

### 6.4 Utilisateurs et surfaces

#### Client final du tenant

- Ouvre une conversation depuis un site ou une app du tenant.
- Peut commencer en visiteur; s’il est connecté, son identité est vérifiée par le backend du tenant.
- Reçoit les réponses et peut retrouver l’historique ou l’état de sa demande.

#### Agent et responsable du tenant

- Travaille dans la boîte partagée du tenant.
- Consulte le contexte autorisé du contact, assigne ou réassigne la demande, répond, ajoute une note interne et change le statut.
- Configure les membres, catégories, horaires, widget, canaux et règles dont il a la permission.

#### Administration plateforme

- Gère l’offre catalogue, l’activation, les droits, les quotas, les fournisseurs globaux et l’état des intégrations.
- Ne lit pas automatiquement le contenu des conversations. Un accès d’assistance exceptionnel doit être séparé, justifié, autorisé et audité.

#### Placement proposé

- La fiche publique apparaît dans la vitrine Business, à côté de Verinox, avec son identité propre et un parcours de démonstration/activation.
- La console quotidienne appartient au produit et à ses utilisateurs métier. Elle ne doit pas être ajoutée comme écran de travail de l’administration super-admin.
- L’administration plateforme expose uniquement la gestion globale du produit et des connecteurs.
- Le choix du domaine, du SSO et du workspace frontend exact est une tâche de conception d’architecture. Une app web distincte est la cible recommandée pour préserver l’identité et la cadence de livraison du produit; ses imports partagés doivent rester déclarés et limités.
- L’app mobile agent n’est pas dans le premier lot. Le widget doit d’abord fonctionner sur les sites web; la décision mobile viendra avec des usages et volumes mesurés.

### 6.5 Périmètre MVP recommandé

### Inclus

- Un workspace de support par entreprise, activé par entitlement et isolé du reste des tenants.
- Widget web embarquable et personnalisable : couleur, logo, langue, texte d’accueil, pages d’affichage et domaines autorisés.
- Conversations visiteur et client connecté; attribution d’une identité stable signée côté serveur pour un utilisateur connecté.
- Boîte d’équipe : liste paginée/recherchable, états, priorité, assignation, tags, messages publics et notes internes.
- Fil de conversation transformable en demande suivie sans perdre son historique.
- Réponse humaine, notification de réponse et historique côté client.
- Réglages de membres et de rôles tenant, plus configuration et suivi d’état par le super-admin.
- Journal d’audit et politique de conservation définie avant activation publique.

### Lots suivants

1. **Email** : adresse d’assistance, réception et réponse dans le même fil, configuration de domaine et preuve de délivrabilité.
2. **WhatsApp** : consentement, vérification du numéro, configuration tenant, templates requis, webhooks authentifiés et validation d’un fournisseur réel.
3. **Libre-service** : centre d’aide/FAQ relié au widget, formulaires catégorisés et suggestions d’articles.
4. **Automatisation** : règles d’assignation, horaires, SLA, macros et rapports d’équipe.
5. **IA assistive** : résumé, classification et brouillon de réponse avec validation humaine et audit. Pas de réponse automatique au premier lancement.
6. **Canaux supplémentaires et mobile** : à prioriser depuis les demandes et l’utilisation réelles.

### Non-objectifs du MVP

- Remplacer le service d’hébergement, de domaines, d’e-mail professionnel et de facturation de Verinox.
- Synchroniser les boîtes personnelles Gmail et leurs dossiers; ce besoin reste dans BC-29.
- Faire des campagnes marketing de masse ou envoyer des relances sans consentement.
- Ajouter un centre d’appel vocal, les réseaux sociaux ou un agent IA autonome avant d’avoir la mesure, les coûts et les garde-fous nécessaires.
- Fusionner les données support Verinox avec celles d’un tenant Leopardo.

### 6.6 Frontières d’architecture proposées

#### Backend

Réutiliser le bounded context planifié BC-49 `CUSTOMER_SUPPORT`, chemin prévu `api/app/Modules/CustomerSupport`; ne pas créer un deuxième contexte. BC-49 possède les workspaces, conversations, messages, participants, affectations, statuts, widget et réglages de canaux. Il expose des API versionnées et des contrats d’intégration documentés.

Le tenant ID provient du contexte authentifié, jamais d’un champ libre choisi par le widget. Toutes les lectures et écritures métier sont tenant-scoped, fail-closed, paginées et soumises à permissions. Le visiteur anonyme reçoit une identité limitée au tenant et un secret de session à durée contrôlée; les données d’un visiteur ne deviennent pas celles d’un compte connecté par simple correspondance d’e-mail.

Réutiliser les contrats CRM, identité, notifications, file d’attente, audit et connecteurs lorsqu’ils sont publics et adaptés. Éviter les imports directs entre les modèles internes de `Communication`, `VerinoxCommerce`, `Notification` et le nouveau contexte.

#### Frontend

- Marketing produit : vitrine Business.
- Expérience agent/admin du tenant : espace produit métier, avec routes et identité séparées de la console super-admin.
- Widget public : bundle client minime; aucune clé secrète, credential fournisseur ou jeton plateforme dans le navigateur.
- Administration plateforme : écran dédié à l’offre, aux entitlements et aux intégrations globales.
- L’app mobile est différée; les contrats API doivent cependant rester compatibles avec un client mobile futur.

#### Connecteurs

Chaque connecteur a un propriétaire explicite : plateforme (credential global et abonnement fournisseur) ou tenant (OAuth/credential propre à l’entreprise). Les secrets sont chiffrés côté serveur, masqués à la relecture, testés avec des erreurs sûres et révocables. Aucun secret ne passe dans `NEXT_PUBLIC_*`, les journaux, les exports clients ou un widget.

Un connecteur Intercom optionnel utilise OAuth pour les espaces d’autres entreprises, une permission par besoin, une révocation/rotation et des webhooks vérifiés, idempotents et rejouables. La clé privée n’est acceptable que pour une automatisation de l’espace interne Leopardo; elle ne doit pas être demandée à un client.

### 6.7 Sécurité, confidentialité et exploitation

- Scinder explicitement les permissions plateforme, propriétaire de workspace, agent et client final.
- Vérifier l’origine du widget par liste d’autorisation et limiter l’abus, le spam, le débit et les pièces jointes.
- Signer côté serveur l’identité d’un client connecté; ne pas accepter `user_id`, tenant, e-mail ou rôle affirmé par le navigateur comme preuve.
- Chiffrer les credentials de canaux et les contenus sensibles selon le modèle de données retenu; ne pas inclure le texte des messages dans l’audit ou la télémétrie inutile.
- Définir consentements, conservation, suppression, export, droits d’accès internes et isolation des sauvegardes avant la production.
- Vérifier signature, horodatage, doublons et rejeu des webhooks; rendre les commandes d’envoi idempotentes et traçables.
- Définir une disponibilité mesurable, les alertes, le traitement des échecs de livraison et l’état visible du connecteur.
- Faire du test inter-tenant une condition d’acceptation, pas un contrôle ajouté après le lancement.

### 6.8 Découpage de réalisation

| Phase | Résultat vérifiable | Dépend de |
|---|---|---|
| A — Produit et architecture (#10863) | Nom de travail, audience, choix des surfaces, modèle d’offre, contrats, menace/risques, registre BC et critères de lancement validés | Ce cadrage |
| B — Socle backend (#10864) | BC-49 aligné, tables/API, permissions, audit, configuration tenant et plateforme, contrats OpenAPI | A |
| C — Widget + boîte partagée (#10865) | Un client du tenant ouvre une conversation et reçoit une réponse d’un agent; historique, affectation et isolation vérifiés | B |
| D — Offre et vitrine (#10866) | Fiche sœur de Verinox, activation tenant et parcours de configuration sans promettre de canal non branché | A, B |
| E — Email (#10867) | Réception/réponse traçable, domaine vérifiable, préférences et livraison réelle mesurée | C, D pour l’activation publique |
| F — WhatsApp (#10868) | Envoi/réception réelle, consentement, templates, webhooks et contrôles tenant validés | C, D; E si fil unifié requis |
| G — Libre-service, règles et IA (#10869) | Aide, SLA, automatisation et assistance humaine d’abord; mesures de qualité, coût et audit | C, E/F selon canal |
| H — Mobile (#10870) | Interface d’agent et notification mobile si l’usage observé le justifie | C et validation UX |

Chaque phase de réalisation est suivie par une issue distincte avec dépendances, surfaces, contrat, critères d’acceptation et preuves de recette; son propriétaire est affecté lorsque ses prérequis sont satisfaits afin de garder un seul chantier actif sur BC-49. Cette phase-ci ne revendique aucune fonctionnalité livrée.

### 6.9 Décisions retenues et points de lancement à valider

1. Nom technique : BC-49 `CUSTOMER_SUPPORT`; nom public, logo et domaine attendent une recherche de disponibilité avant publication.
2. Produit propriétaire Leopardo en premier; connecteur Intercom facultatif dans un lot ultérieur.
3. Segment initial : PME Leopardo qui reçoivent des demandes de leurs clients sur leur site; le produit n’est ni un outil de campagne ni un centre d’appel.
4. Premier lancement : widget web et boîte d’équipe; email, puis WhatsApp après validation fournisseur, consentement et coûts.
5. Aucun tarif hérité de Verinox; prix et frais fournisseurs requièrent une décision après mesure du coût par tenant.
6. Résidence et durée de conservation à valider selon les pays servis; rendre la rétention configurable et garder la production fermée jusque-là.

### 6.10 Conditions de lancement du MVP

- Une entreprise A ne peut pas lire, modifier, chercher ou notifier une conversation de l’entreprise B, y compris par UUID deviné ou webhook rejoué.
- Un visiteur peut créer une demande sur le domaine autorisé et retrouver uniquement sa conversation à l’aide d’une session valide.
- Un agent autorisé répond depuis la boîte partagée; le client voit la réponse et le statut sans exposer les notes internes.
- Le tenant peut configurer les membres et le widget; le super-admin peut activer/désactiver l’offre et constater l’état du connecteur sans voir les credentials.
- Les parcours web sont utilisables au clavier, sur mobile et dans les quatre locales FR/EN/AR/TR.
- Les métriques, audits et exports ne divulguent pas de corps de message à des acteurs non autorisés.
- Le guide opératoire couvre panne fournisseur, livraison différée, révocation, suppression de compte et retour arrière.

### Sources de référence

- [Intercom Helpdesk](https://www.intercom.com/helpdesk) — boîte partagée, canaux et assistance.
- [Intercom Inbox](https://www.intercom.com/helpdesk/inbox) — travail d’équipe dans une boîte commune.
- [Intercom Tickets](https://www.intercom.com/helpdesk/tickets) — continuité entre conversation et ticket.
- [Messenger identity verification](https://developers.intercom.com/installing-intercom/web/identity-verification) — identité utilisateur signée côté serveur.
- [Intercom API authentication](https://developers.intercom.com/docs/build-an-integration/learn-more/authentication) et [OAuth setup](https://developers.intercom.com/docs/build-an-integration/learn-more/authentication/setting-up-oauth) — accès privé vs intégration multi-clients.
- [Intercom webhooks](https://developers.intercom.com/docs/webhooks/setting-up-webhooks) — endpoint HTTPS et validation de webhook.
- Architecture locale : `ARCHITECTURE.md`, `front/web/AGENTS.md`, `docs/specifications/MODULE_COMMUNICATION_EMAIL_IA.md` et `api/app/Modules/VerinoxCommerce/README.md`.
