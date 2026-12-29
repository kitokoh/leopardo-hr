# Feature Specification: Accès simple aux e-mails professionnels Verinox

**Feature Branch**: docs/10847-verinox-email-access
**Created**: 2026-12-29
**Status**: Draft — recommandation produit pour la V1
**Issue parent**: #10702
**Dépendances**: #10672, #10665, #10666, #10667

## Constat vérifié dans le dépôt

Trois fonctions différentes portent aujourd’hui le mot « e-mail » :

1. **Notifications Verinox** — SMTP/WhatsApp sert aux invitations, alertes et réponses de support. La configuration de livraison réelle reste suivie dans #10667.
2. **Boîtes professionnelles hébergées** — le workspace web/mobile peut afficher une adresse, son état et son quota. Le lecteur API est indisponible par défaut; aucun fournisseur de boîtes n’est raccordé. Le cycle de création, suspension et réinitialisation dépend de #10672.
3. **Lecture et envoi du contenu des messages** — il n’existe pas de boîte de réception Verinox pour lire, chercher, répondre ou joindre des fichiers.

La connexion Google/Microsoft à l’identité Verinox est elle aussi séparée d’une autorisation d’accès au contenu Gmail ou Outlook.

## Décision recommandée pour la V1

Permettre au client de gérer son service de boîtes et d’ouvrir le webmail fourni par l’hébergeur. Afficher aussi les paramètres IMAP/SMTP validés pour configurer Apple Mail, Gmail ou Outlook. Verinox ne stocke ni ne synchronise le contenu des courriels dans cette première version.

Ce parcours donne au client une adresse professionnelle utilisable rapidement, sans développer un second Gmail/Outlook. Une boîte de réception intégrée à Verinox, avec synchronisation, recherche, pièces jointes et réponses, resterait une évolution séparée à décider après un fournisseur réel et une revue de sécurité.

## Frontières d’architecture

- **BC-45 VERINOX_COMMERCE** possède les offres, commandes et l’orchestration de vente; il ne possède pas l’état d’une boîte provisionnée.
- **BC-47 HOSTING_SERVICES** possède les boîtes et services d’hébergement, leurs quotas, leur provisionnement et leurs opérations fournisseur.
- **BC-13 COMMS** possède les notifications SMTP/WhatsApp et la communication CRM; son connecteur d’envoi ne devient pas un fournisseur de boîtes.
- Les factures et paiements restent dans leurs BC Billing/Payments. Les comptes client et l’autorisation par compte passent par les contrats déjà présents de VerinoxCommerce.
- Les surfaces web et mobile consomment les mêmes contrats. Aucun backend Verinox séparé n’est créé.

## User Scenarios & Testing

### User Story 1 — L’opérateur configure un fournisseur de boîtes (Priority: P1)

En tant qu’opérateur Verinox, je veux configurer un fournisseur de boîtes pris en charge et vérifier la connexion, pour que seuls les services réellement provisionnables apparaissent aux clients.

**Independent Test**: configurer un adaptateur de test, valider sa connexion, puis vérifier qu’un fournisseur absent ou invalide n’active aucune action client.

**Acceptance Scenarios**:

1. **Given** un opérateur MFA autorisé et un adaptateur reconnu, **When** il enregistre les paramètres valides et lance le contrôle, **Then** Verinox affiche l’état du test et conserve les secrets chiffrés sans les renvoyer.
2. **Given** des paramètres incorrects ou un fournisseur injoignable, **When** l’opérateur teste la connexion, **Then** l’état reste inactif avec une erreur exploitable et aucune capacité client n’est activée.
3. **Given** un tenant qui utilise un profil fournisseur, **When** l’opérateur change ou révoque ce profil, **Then** la modification est auditée et les opérations en attente restent visibles sans prétendre que le fournisseur les a exécutées.
4. **Given** un adaptateur qui autorise une connexion propre au compte, **When** le propriétaire renseigne ses identifiants, **Then** seuls les secrets de son compte sont chiffrés et gérés en write-only; sans cette capacité, le profil plateforme est utilisé.

### User Story 2 — Le propriétaire crée et suit une boîte (Priority: P1)

En tant que propriétaire d’un compte client Verinox, je veux créer une adresse sur un domaine actif et suivre sa création, afin de pouvoir la remettre à son utilisateur.

**Independent Test**: avec un adaptateur fournisseur simulé, créer une boîte dans un compte, vérifier la confirmation fournisseur, puis rejouer la même requête sans créer de doublon.

**Acceptance Scenarios**:

1. **Given** un compte actif, un domaine rattaché et un quota disponible, **When** le propriétaire crée une boîte, **Then** l’API valide son rôle et la capacité du fournisseur, puis affiche « en attente » jusqu’à la confirmation réelle.
2. **Given** une adresse déjà prise, un domaine inactif ou un quota dépassé, **When** le propriétaire tente la création, **Then** aucun état « créée » n’est affiché et une cause compréhensible est présentée.
3. **Given** un membre d’un autre compte ou un rôle non autorisé, **When** il rejoue l’identifiant d’un compte ou d’une boîte, **Then** l’API refuse l’accès sans appeler le fournisseur.
4. **Given** un délai d’attente fournisseur, **When** le client réessaie la même action, **Then** l’idempotence empêche une seconde boîte et l’interface montre l’état de traitement.

### User Story 3 — Le client ouvre sa messagerie (Priority: P1)

En tant qu’utilisateur d’une boîte Verinox, je veux ouvrir le webmail de mon fournisseur ou configurer mon application habituelle, afin de lire et envoyer mes messages sans recopier des paramètres au hasard.

**Independent Test**: un adaptateur de test fournit une URL webmail HTTPS et des paramètres IMAP/SMTP; le client ouvre la bonne destination et voit les paramètres, sans secret.

**Acceptance Scenarios**:

1. **Given** une boîte active et une URL webmail HTTPS fournie par un adaptateur autorisé, **When** l’utilisateur sélectionne « Ouvrir la messagerie », **Then** Verinox ouvre cette destination externe et n’affiche aucun faux écran de boîte de réception.
2. **Given** un fournisseur actif avec paramètres IMAP/SMTP documentés, **When** l’utilisateur choisit « Configurer mon application e-mail », **Then** Verinox affiche serveurs, ports, chiffrement et nom d’utilisateur, sans mot de passe ni jeton.
3. **Given** aucune URL webmail ou aucun paramètre validé, **When** l’utilisateur ouvre les détails, **Then** le bouton concerné est absent ou clairement indisponible; aucun lien n’est fabriqué.
4. **Given** une URL non HTTPS, un hôte hors liste autorisée ou un redirecteur vers un site non approuvé, **When** elle est enregistrée ou utilisée, **Then** elle est rejetée.

### User Story 4 — Le propriétaire protège ou suspend une boîte (Priority: P1)

En tant que propriétaire du compte, je veux réinitialiser l’accès ou suspendre une boîte, afin de répondre à un départ ou à une perte d’accès sans exposer le mot de passe.

**Independent Test**: exercer les opérations avec un adaptateur simulé, vérifier les droits, l’audit et l’absence de secret dans les réponses et journaux.

**Acceptance Scenarios**:

1. **Given** une réinitialisation prise en charge, **When** le propriétaire la démarre, **Then** le fournisseur exécute un flux à usage unique ou une action équivalente et Verinox n’affiche jamais le nouveau mot de passe.
2. **Given** un fournisseur qui ne sait pas réinitialiser le mot de passe, **When** le propriétaire demande cette action, **Then** l’interface explique l’indisponibilité et propose l’assistance liée à la boîte.
3. **Given** une suspension confirmée par le fournisseur, **When** l’API répond au client, **Then** l’état n’est « suspendu » qu’après confirmation; l’opération est idempotente et auditée.
4. **Given** une boîte déjà suspendue ou une réponse fournisseur incertaine, **When** le propriétaire rejoue l’action, **Then** aucun effet contradictoire n’est présenté comme confirmé.

### User Story 5 — Le client consulte le coût et la facture (Priority: P1)

En tant que propriétaire, je veux voir le coût, le renouvellement et la facture de mon service e-mail au même endroit, afin de savoir ce qui sera payé et quand.

**Independent Test**: connecter le workspace à une source de facturation de test et vérifier que seuls les montants serveur et les paiements confirmés sont affichés.

**Acceptance Scenarios**:

1. **Given** un service et une facture issus de la source de vérité, **When** le client consulte le workspace, **Then** le coût, la devise, l’échéance et le statut correspondent au serveur.
2. **Given** une facture impayée et un PSP sandbox raccordé, **When** le propriétaire choisit payer, **Then** la confirmation n’apparaît qu’après validation serveur du webhook signé.
3. **Given** aucune offre, facture ou connexion de paiement active, **When** le client ouvre la section, **Then** le parcours reste clairement indisponible et aucune somme n’est inventée.

## Functional Requirements

- **FR-001**: Le système doit distinguer le transport des notifications, le provisionnement des boîtes hébergées et l’accès au contenu d’une boîte.
- **FR-002**: Le parcours doit réutiliser le monolithe modulaire partagé. BC-45 gère les offres et commandes, BC-47 les boîtes provisionnées, BC-13 les notifications, et Billing/Payments les factures et paiements; les modules échangent par contrats et les accès restent liés au compte client.
- **FR-003**: L’interface d’administration ne doit proposer que des adaptateurs connus et versionnés. Un formulaire dynamique ne peut pas rendre un fournisseur non implémenté opérationnel.
- **FR-004**: Les secrets fournisseur doivent être chiffrés au repos, masqués après saisie et absents des logs, réponses API, exports client et captures de support.
- **FR-005**: Chaque requête client doit vérifier côté serveur le compte actif, l’appartenance et le rôle, avant tout appel fournisseur.
- **FR-006**: Les opérations de création, réinitialisation et suspension doivent avoir une clé d’idempotence, un audit et un statut distinct entre demandé, confirmé, en échec et inconnu.
- **FR-007**: Les états affichés comme actifs, suspendus ou payés doivent provenir d’une confirmation de la source compétente.
- **FR-008**: Les liens webmail ne peuvent provenir que d’une configuration fournisseur validée en HTTPS avec hôte autorisé.
- **FR-009**: La page de configuration IMAP/SMTP ne doit exposer que des paramètres non secrets fournis par l’adaptateur; l’utilisateur gère le mot de passe auprès du fournisseur.
- **FR-010**: L’accès à un webmail externe doit indiquer clairement que l’utilisateur quitte Verinox. Le contenu des messages ne doit pas être copié dans Verinox en V1.
- **FR-011**: Les actions indisponibles doivent expliquer la raison et proposer le support; elles ne doivent pas ressembler à un échec de chargement infini.
- **FR-012**: Les clients web et mobile doivent réutiliser les mêmes contrats et présenter les mêmes états métier.
- **FR-013**: Les identifiants d’un fournisseur ne peuvent être enregistrés qu’avec un adaptateur pris en charge; le profil plateforme et les éventuels paramètres par compte restent isolés.

## Edge Cases

- Le domaine n’est pas vérifié, est expiré ou appartient à un autre compte.
- Le fournisseur accepte la création, mais la réponse HTTP est perdue.
- Un webhook fournisseur arrive avant la réponse synchrone ou arrive deux fois.
- Un changement de fournisseur rend un ancien webmail inutilisable.
- Le quota du service change entre l’affichage du formulaire et sa soumission.
- Le service est suspendu pendant le paiement ou une réinitialisation.
- Un opérateur retire une intégration pendant qu’une action est en attente.
- Le fournisseur est disponible en lecture, mais pas en création ou en réinitialisation.
- L’utilisateur a oublié le mot de passe du webmail alors que son compte Verinox reste accessible.
- Un tenant demande une boîte partagée, un alias ou une redirection qui n’est pas pris en charge.

## Non-Goals V1

- Lire, synchroniser, rechercher, classifier ou stocker le contenu des messages dans Verinox.
- Envoyer des e-mails depuis une boîte client à travers un client intégré.
- Pièces jointes, règles de boîte, alias, boîtes partagées ou migration historique.
- Accepter des identifiants API arbitraires pour un fournisseur non pris en charge.
- Confondre connexion Google/Microsoft à Verinox avec l’autorisation d’accéder à Gmail/Outlook.

## Key Entities

- **Mailbox provider profile**: type d’adaptateur, endpoints/capacités validés, portée plateforme ou compte, état de connexion et secret chiffré.
- **Mail service**: service souscrit par le compte, domaine, offre, quotas, fournisseur et état de provisionnement.
- **Mailbox**: adresse, état, quota, usage et référence opaque fournisseur; aucun mot de passe lisible.
- **Access configuration**: URL webmail et paramètres clients non secrets livrés par l’adaptateur.

## Success Criteria

- **SC-001**: Un propriétaire peut créer une boîte prise en charge et savoir si elle est réellement prête, sans intervention technique.
- **SC-002**: Un utilisateur actif ouvre le webmail configuré en une action depuis le mobile ou le web.
- **SC-003**: Les 100 % des tests d’accès inter-comptes, de statut fournisseur incertain et d’actions répétées passent avant ouverture du service.
- **SC-004**: Aucun mot de passe de boîte, jeton de fournisseur ou contenu de courriel n’apparaît dans les réponses API, journaux ou erreurs.
- **SC-005**: Si le fournisseur ne permet pas une action, le client obtient un état clair et un chemin de support.

## Assumptions and Decision

- **Recommendation**: choisir un fournisseur de boîtes pour la première intégration avant d’ouvrir le service. L’adaptateur devra exposer ses capacités réelles; les tests peuvent utiliser une fausse implémentation sans accès fournisseur.
- La configuration SMTP des notifications et les connecteurs WhatsApp restent suivis dans #10667.
- Les offres, frais, factures et paiements dépendent de #10665 et #10666.
- Le provisionnement, les secrets fournisseur et les opérations réelles dépendent de #10672.
- Si le fondateur exige une boîte de réception directement dans Verinox, ce choix change substantiellement la portée; il faut définir un produit séparé (OAuth, lecture/envoi, stockage, recherche, pièces jointes, conservation et conformité) avant tout développement.
