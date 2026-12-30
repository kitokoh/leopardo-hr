# Feature Specification: Support client multi-tenant — architecture MVP

**Feature Branch**: `docs/10863-support-architecture`
**Created**: 2026-12-30
**Status**: Draft
**Issue**: #10863
**Cadrage parent**: #10849

## Objectif

Définir un produit de service client Leopardo pour que chaque entreprise gère les demandes de ses propres clients dans un widget web et une boîte d’équipe. Ce produit possède ses contrats, ses permissions et ses données. Il ne réutilise pas les tickets destinés aux clients de Verinox, les boîtes Gmail de Communication ou les conversations génériques de Notification.

## Décisions de produit

- Produit propriétaire Leopardo, présenté comme un produit frère de Verinox dans l’offre Business.
- Bounded context existant : **BC-49 CUSTOMER_SUPPORT**, état planifié, chemin prévu `api/app/Modules/CustomerSupport`. Ne pas créer un BC parallèle.
- Nom public, logo et domaine non décidés. Le libellé de travail « Service client » ne vaut pas identité marketing.
- MVP web : widget de conversation et boîte partagée tenant. E-mail, WhatsApp, centre d’aide, automatisation, IA autonome, application mobile et prix sont des lots distincts.
- Segment initial : PME utilisant déjà un workspace Leopardo et répondant à des demandes de clients sur leur site. Le produit ne sert ni aux campagnes commerciales ni au centre d’appel.
- Le produit support n’hérite pas des prix Verinox. Toute tarification attend le chiffrage des coûts par tenant et une décision commerciale dédiée.

## Acteurs et frontières

1. **Client final connecté** : voit ses propres conversations après preuve d’identité délivrée par le serveur du tenant.
2. **Visiteur** : peut démarrer et reprendre une conversation à l’aide d’une session signée, limitée à un tenant et à une conversation. Une adresse e-mail identique ne transforme pas un visiteur en utilisateur connecté.
3. **Agent/responsable du tenant** : voit et traite les conversations de son entreprise selon son rôle; il peut répondre publiquement, ajouter une note interne, assigner, changer l’état et gérer le widget selon sa permission.
4. **Administrateur plateforme** : gère offre, activation, limites et état des connecteurs. Il n’accède pas au contenu des messages en usage ordinaire; toute intervention exceptionnelle est limitée, motivée, autorisée et auditée.

Le tenant provient du contexte d’authentification pour les agents. Le navigateur public ne choisit jamais un `company_id`, un `user_id`, un rôle ou un droit. Les données et recherches sont isolées et filtrées par tenant côté serveur.

## User stories

### US-1 — Ouvrir une conversation sur le site

Un client d’une entreprise veut décrire sa demande depuis le site de cette entreprise et retrouver la suite dans une session autorisée.

**Acceptation** : l’origine est autorisée; le serveur lie la session au tenant; aucun secret fournisseur ou de plateforme n’est livré au widget; un visiteur ne lit aucune conversation d’un autre tenant ou d’un autre visiteur.

### US-2 — Répondre depuis la boîte d’équipe

Un agent veut traiter la demande dans une boîte partagée, attribuer un responsable et répondre sans révéler les notes internes.

**Acceptation** : liste paginée, recherche et détail sont tenant-scoped; permissions de lecture, réponse, note, assignation et état sont séparées; le client ne voit que les messages publics.

### US-3 — Administrer l’offre sans lire les conversations

L’administrateur plateforme veut activer ou suspendre l’offre et suivre la santé des connecteurs sans accéder à son contenu.

**Acceptation** : activation, limites et état technique sont audités; les secrets sont write-only et chiffrés côté serveur; les routes plateforme ne renvoient ni messages ni corps de conversation.

## Exigences fonctionnelles

- **FR-001** : le modèle sépare workspace, conversation, participant, message public, note interne, affectation et configuration du widget.
- **FR-002** : chaque donnée métier tenant porte un tenant non nul et toute requête applique le tenant authentifié; les routes publiques utilisent une session signée, limitée et révocable.
- **FR-003** : les identifiants de conversation ne sont jamais une autorisation; lecture, recherche, réponse, assignation et changement d’état vérifient rôle et appartenance côté API.
- **FR-004** : l’API distingue contenu public et note interne dans le domaine, les ressources, les notifications, les exports et l’audit.
- **FR-005** : l’origine du widget est une allowlist enregistrée par le tenant; l’API applique limites de débit, protections anti-abus et validation d’entrée.
- **FR-006** : le contenu de message n’est pas copié dans les logs ou métriques; les accès sensibles sont audités avec des références opaques.
- **FR-007** : les intégrations sont consommées via des contrats publics. Le BC-49 n’importe pas les modèles internes de CRM, Communication, Notification ou VerinoxCommerce.
- **FR-008** : le système offre export, suppression et conservation configurables. La durée légale n’est pas inventée; la production reste désactivée jusqu’à validation de la politique applicable.
- **FR-009** : la première version n’annonce que le widget et la boîte d’équipe. L’état d’un connecteur ne prouve pas une livraison réelle e-mail/WhatsApp.

## Hors périmètre MVP

- E-mail entrant, boîte d’assistance, WhatsApp, SMS et réseaux sociaux.
- Pièces jointes, SLA, automatisations avancées, rapports d’équipe et centre d’aide.
- Réponse IA automatique, accès plateforme de routine aux messages ou fusion avec le support opérateur Verinox.
- App mobile agent, nom public, logo, domaine, offre tarifaire et ouverture du checkout.

## Risques et règles de protection

- **Usurpation d’identité** : identité connectée signée par le serveur; session visiteur aléatoire, limitée et expirante; aucune liaison automatique par e-mail.
- **Fuite inter-tenant** : company scope obligatoire, réponse 404 pour références hors périmètre et tests d’isolation comme condition de lancement.
- **Abus du widget** : origines autorisées, quotas, throttling, anti-spam et observabilité sans corps de message.
- **Fuite de notes privées** : types de message distincts et tests de sérialisation de chaque surface.
- **Conservation indéfinie** : politique à valider avant production; suppression/export prévus dans le modèle.
- **Couplage** : contrats partagés uniquement; aucune importation directe depuis VerinoxCommerce/Communication/Notification.

## Dépendances et phases

- **Phase A (#10863)** : décisions produit, spécification, responsabilités et dépendances BC-49; aucun code produit.
- **Phase B (#10864)** : socle backend, modèle tenant, permissions, audit, API et contrat OpenAPI.
- **Phase C (#10865)** : widget web et boîte partagée, parcours de bout en bout et tests inter-tenant.
- Les lots offre/vitrine (#10866), email (#10867), WhatsApp (#10868), libre-service/règles/IA (#10869) et mobile (#10870) sont des issues séparées, séquentielles selon leurs dépendances.

## Conditions de lancement

- Tests visiteur, agent et plateforme démontrent les frontières de données.
- Une entreprise ne peut pas lire ou notifier les conversations d’une autre, même avec un UUID deviné ou une requête rejouée.
- Une note interne n’apparaît jamais au client; aucun secret ne passe au navigateur.
- Widget, boîte partagée et parcours clavier sont utilisables sur mobile web.
- Politique de conservation, suppression, export, support exceptionnel et réponse aux incidents validée avant mise en production.
- Toutes les locales de l’app sont couvertes avant ajout de textes UI.

## Références

- `docs/specifications/MISSION_ESPACE_CLIENT_DELEGATION_BILLING_SUPPORT.md`, §6.
- `dev-hub/governance/bounded-context-registry.json`, BC-49.
- `AGENTS.md`, `front/web/AGENTS.md` et `ARCHITECTURE.md`.
