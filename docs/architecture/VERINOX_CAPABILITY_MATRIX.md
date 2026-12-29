# Matrice des capacités Verinox

Dernière mise à jour : 26 décembre 2026. La garde des onze workspaces frontend est en CI via #10674/#10668. Le premier contrat de workspace mobile client a été livré par #10782. Cette matrice distingue une interface visible, un contrat API implémenté et une capacité réellement exploitable. Une page de présentation n'est pas une intégration fournisseur. Voir aussi l'[audit de production et le plan de sortie](VERINOX_DEVELOPMENT_PLAN.md#audit-de-production-et-verdict).

## Espaces et responsabilités

| Espace | Public visé | Propriétaire technique | Capacités présentes | Capacités bloquées ou absentes |
| --- | --- | --- | --- | --- |
| Site public `front/web/verinox-app` | Visiteurs et prospects | Vitrine, contenu et contact | Pages produit et institutionnelles, guides, annonces, catalogue de référence, contact derrière BFF et feature flag; 33 redirections publiques canoniques; `/panel` et ses anciennes rubriques dirigés vers la console cliente indépendante avec paramètres filtrés | Recherche registrar réelle, prix autoritatifs, commande, paiement et statut de service; les destinations de compatibilité n’ajoutent pas les écrans métier |
| Compte client `front/web/verinox-console-app` | Identités publiques vérifiées | Authentification globale + VerinoxCommerce | Inscription vérifiée, connexion, récupération, profil, changement d’adresse vérifié, changement/révocation de sessions, vérification du téléphone par SMS avec réauthentification, comptes clients isolés (tests ciblés PostgreSQL passés), invitations de membres avec code e-mail, révocation propriétaire d’un membre accepté, annulation propriétaire, export Verinox limité, tickets, boîte de notifications et préférences e-mail/WhatsApp des réponses support; compatibilité des URL historiques avec retour de connexion interne contrôlé et états d’indisponibilité explicites | Gestion des rôles, transfert du propriétaire, services, domaines, commandes, factures, paiements et export des produits futurs |
| Opérations Verinox `front/web/verinox-admin-app` | Opérateurs du service Verinox | Platform permissions + VerinoxCommerce | Annuaire, création/suspension de compte, file de support, réponses et triage audités, MFA | Inviter/révoquer les membres, vue unifiée client, domaines, hébergement, VDS, sauvegardes, paiement, remboursement, facture |
| Super-admin Leopardo web `front/admin-dashboard` (distinct de Verinox) | Opérateurs de la plateforme Leopardo | Platform permissions + Connectors/Payments | Configuration des connecteurs plateforme SMTP et WhatsApp, tests avant activation, secrets masqués, choix du connecteur par défaut; configuration des passerelles plateforme Stripe/Chargily; préparation auditée de l’offre SaaS Verinox (vendeur/pays, prix annuel TRY, confirmation fiscale) dans `/settings/verinox-commerce` | Adaptateur Iyzico SaaS, paiement et remboursement, publication de l’offre, provisioning fournisseur; la page de configuration maintient le checkout fermé |
| Super-admin Leopardo mobile `front/mobile_apps/leopardo_platform_admin` (distinct de Verinox) | Opérateurs de la plateforme Leopardo | Platform auth + API Platform | Gestion mobile des connecteurs plateforme et des passerelles Stripe/Chargily, secrets write-only et tests de connexion | Administration des ressources commerciales Verinox et de leur provisioning fournisseur |
| API Laravel | Navigateur via BFF, workers et opérateurs | Modules et BC propriétaires | Identité, comptes Verinox, support texte, notifications in-app; e-mail générique de réponse support mis en file pour les clients à l’adresse vérifiée; préférence WhatsApp client avec opt-in audité, numéro prouvé par SMS et envoi chiffré en file par le connecteur plateforme; connecteurs SMTP et WhatsApp configurables par plateforme et tenant, secrets chiffrés/masqués et tests requis avant activation; configuration plateforme Stripe/Chargily sous `billing.manage`; profils de paiement de réception propres au tenant dans `/billing/payment-profiles`; WhatsApp/SMTP tenant pour les parcours raccordés | Livraison réelle SMS/SMTP/WhatsApp non vérifiée; e-mail tenant des autres verticales marketplace, checkout/abonnement/payout Verinox, domaines, hosting et compute |
| Mobile client `front/mobile_apps/verinox_customer` | Clients Verinox | Identité publique vérifiée + VerinoxCommerce | Connexion et inscription vérifiée, comptes client, boîte de notifications avec statut de lecture et ouverture du fil lié, lecture/réponse aux tickets pour le propriétaire (membre affiché en lecture seule), préférences e-mail/WhatsApp avec vérification de téléphone par SMS; contrat API account-scoped et écran de workspace pour les résumés services, boîtes e-mail et factures; quand aucun adaptateur n’est configuré, l’app affiche un état indisponible sans inventer de données; session `user_api` dans le coffre sécurisé; CI Flutter validée par #10782 | Commandes, paiements, données réelles des fournisseurs, gestion des boîtes, services, domaines, factures et distribution store |
| Mobile opérations `front/mobile_apps/verinox_admin` | Opérateurs plateforme | Platform auth + VerinoxCommerce | MFA, annuaire client, file et réponse support; permissions vérifiées par l'API; CI Flutter et APK de débogage | Gestion mobile des membres/connecteurs/finance/provisioning et distribution store en attente des clients Firebase |

## Parité avec le panel historique

Inventaire fonctionnel observé en lecture seule dans le panel de référence le 19 décembre 2026. Il ne couvre aucun détail client ni secret de service.

| Fonction historique | Nouvelle plateforme | État de parité |
| --- | --- | --- |
| Comptes, profil, notifications et support | Compte client web/mobile, notifications et tickets texte | Partielle : parcours de base présents; rôles supplémentaires, historique complet et livraison réelle des notifications restent à valider |
| Services et centre de services | URL historique reliée à un état d’indisponibilité; aucun registre de services Verinox ni statut de provisioning | Route raccordée; fonction métier absente |
| Domaines | Vitrine, tarifs de référence et saisie de recherche sans interrogation registrar | Présentation seulement; recherche, DNS, transfert, renouvellement et historique absents |
| Hébergement et e-mail professionnel | Pages de présentation, aucun compte fournisseur raccordé | Présentation seulement; gestion des ressources absente |
| Serveurs virtuels | Aucun inventaire ni commande de ressources VDS | Absente; console, réseau/sécurité, snapshots, sauvegardes, réinstallation et reprise ne sont pas disponibles |
| Comptabilité, paiements et factures client | URL historiques reliées à un état d’indisponibilité; passerelles plateforme Leopardo et profils de paiement des tenants existent; aucun compte financier Verinox | Routes raccordées; fonction métier absente côté Verinox. Les réglages Leopardo ne sont pas un portefeuille ou un historique de factures Verinox |
| Achat de services et place de marché des domaines | URL historiques reliées à un état d’indisponibilité; catalogue public indicatif | Routes raccordées; aucun panier, paiement ni achat confirmé |
| Accès historique | `/panel`, `/panel/giris`, services, factures, factures officielles, mouvements, cartes, devis, domaines, solde, notifications, support, commentaires et récompenses dirigés vers la console indépendante | Pont livré : destination conservée après connexion; `tur` est gardé uniquement pour les services et `hizmet` uniquement comme UUID sur la création d’un ticket; les écrans métier absents restent explicitement indisponibles (#10677) |
| Commentaires et récompenses | URL historiques reliées à des états d’indisponibilité explicites | Routes raccordées; fonctions métier absentes |

**Le nouveau panel Verinox ne peut pas encore remplacer l'ancien en parité fonctionnelle.** La bascule exige que les ressources, opérations autorisées, échéances et écritures financières existantes soient migrées ou raccordées, puis rapprochées avec l'ancien système. Une page marketing, un lien vers un fournisseur ou un état d'exemple ne satisfait pas ce contrôle.

## Surfaces, contrôle d'accès et données

Les réglages de paiement existants répondent à deux cas Leopardo distincts : `/platform/billing/gateways` configure Stripe/Chargily pour les abonnements de la plateforme, tandis que `/billing/payment-profiles` permet au tenant de configurer ses propres moyens de réception auprès de ses clients (secrets PSP, IBAN ou mobile money selon le profil). Les connecteurs plateforme relèvent d’une troisième surface. La page `/settings/verinox-commerce` prépare seulement le prix et l’identité commerciale de l’offre SaaS Verinox; elle retient Iyzico d’après l’expérience publique existante, mais ne configure aucun secret et n’accepte aucun paiement. Les profils de versement client Verinox et le checkout restent à construire.

| Surface | Contrôle obligatoire | Source d'autorité | État |
| --- | --- | --- | --- |
| Produit et catalogue public | Aucun secret; prix affiché explicitement indicatif jusqu'à confirmation | Pages produit publiques Verinox; pas une cotation serveur | Référence seulement |
| Contact public | Origine BFF exacte, taille/champs validés, feature flag fermé, API Marketing et secret uniquement serveur | API Marketing | Implémenté; configuration/consentement à valider |
| Session client | Cookie host-only `HttpOnly`; BFF même origine; bearer conservé côté serveur | API identité | Implémenté; e-mail/worker requis pour les flux de vérification |
| Compte client | Authentification utilisateur, statut actif et adhésion active contrôlés à chaque lecture et mutation | Tables `public.verinox_customer_accounts` et memberships | Implémenté; mesure d'isolation à exécuter; export JSON Verinox traçable |
| Support client | Compte du chemin revalidé; adhésion owner active; idempotence et audit | API VerinoxCommerce | Texte implémenté; capacité opérationnelle à compléter |
| Notification de réponse support | Préférences par canal. WhatsApp exige un numéro vérifié par SMS et un accord renouvelé après changement de numéro. Le worker e-mail vérifie le compte actif, l’absence de demande de suppression, l’adresse initiale toujours vérifiée, le destinataire de l’avis et sa préférence. File chiffrée et contenu générique sans texte du ticket. | API identité + préférences Verinox + connecteur plateforme | #10830 couvre la file e-mail et l’expéditeur SMTP par simulation. #10667 reste ouverte pour la livraison réelle et le modèle Utility approuvé. |
| Support opérateur | Guard opérateur, MFA, permission `verinox.support.manage`, limite de débit et audit | API Platform | File paginée/filtrée par statut; réponse notifiée dans l’application et e-mail générique mis en file pour l’adresse vérifiée; livraison SMTP/worker et SLA à valider |
| Commande/finances | Membre autorisé, prix serveur versionné, clé idempotente, transaction, ledger/contrat Payments et facture propriétaire | BC-21 Billing et BC-38 Payments, puis VerinoxCommerce pour l'orchestration | Non implémenté; décisions et checkout suivis par #10665 et #10666 |
| Domaine/hosting/VDS | Propriétaire de ressource distinct, compte actif et adaptateur fournisseur derrière le serveur; aucun jeton dans le navigateur | Fournisseur via adaptateur dédié | Non implémenté; provisioning et cycle de vie suivis par #10672 |

## Invariants d'architecture

1. Une identité `users` peut ouvrir plusieurs comptes Verinox; l'identité ne confère pas automatiquement un accès à chaque compte.
2. Un UUID de compte ou de ressource fourni par le navigateur est un sélecteur, jamais une preuve d'autorisation.
3. Les comptes Verinox ne sont ni des entreprises employeur, ni des tenants de Leopardo. Aucune requête Verinox ne doit dépendre du middleware `tenant` employeur.
4. L'activation d'une commande exige une offre publiable et une révision de prix serveur. Les valeurs marketing du catalogue ne sont jamais recopiées comme montant dû.
5. Paiement confirmé par redirection navigateur est interdit : seule la preuve PSP vérifiée dans le BC propriétaire peut faire évoluer l'état financier.
6. Un service n'est `active` qu'après confirmation fournisseur et écriture idempotente de provisioning. Timeout ou perte de webhook = résultat à réconcilier, pas nouvel achat.
7. Les actions opérateur sensibles exigent permission dédiée, MFA récent, motif lorsque l'état change et audit sans texte de ticket ni secret.
8. Les feature flags fermés ne sont ouverts qu'après préparation de transport e-mail, textes juridiques approuvés et vérification du comportement réel.

## Décisions structurantes encore nécessaires

- Membres : rôles et droits au-delà du membre lecture-seule, transfert du rôle owner et traitement des propriétaires qui quittent l'entreprise. Le propriétaire peut retirer un membre actif; l’invitation vérifiée reste derrière deux feature flags jusqu’à la préparation de l’e-mail.
- Consentement et conformité : textes turcs approuvés, versions, responsable de traitement, durées par type de données, exports, suppression, sauvegardes et demandes d'exercice de droits.
- Support : horaires, SLA par priorité, attribution, escalade, e-mail, pièces jointes et règles d'analyse antivirus/rétention. Aucun délai SLA n'est codé tant qu'il n'est pas décidé.
- Finance : décision de cadrage — licence SaaS gratuite douze mois, une seule fois par entité juridique, à compter de l’activation initiale; puis renouvellement annuel uniquement sur choix explicite à partir du mois 13. Aucune conversion payante automatique et aucune licence « à vie » pour le SaaS hébergé. Une éventuelle licence perpétuelle auto-hébergée serait un produit distinct hors périmètre. Domaines, hébergement/VDS, stockage, e-mail, communications et frais PSP gardent leurs échéances et coûts fournisseur. Le checkout reste fermé tant que prix, vendeur, KDV, devise, arrondis, facture électronique, remboursements et rapprochement ne sont pas validés (#10665/#10666).
- Fournisseurs : registrar, cPanel/hosting, e-mail, hyperviseur, stockage de sauvegarde, API/sandbox, politiques de reprise et limites.

## Ordre de fermeture des écarts

1. Finir les parcours locaux client/opérateur : gestion d'adhésions, préférences de notification, journal personnel, écrans d'état et procédures d'export/suppression conçus derrière validation métier.
2. Implémenter les BC commerciaux avec des ports fournisseur, snapshots immuables, outbox et webhooks idempotents après obtention de contrats et règles financières.
3. Revoir tous les contrôles d'accès au niveau API; ajouter les tests adversariaux, concurrence PostgreSQL et migrations.
4. Vérifier chaque frontend, accessibilité, responsive, i18n, build Android si une app mobile Verinox fait partie du périmètre retenu; mesurer tous les résultats sur le même SHA.
5. Préparer les secrets, sauvegarde/restauration, déploiement et rollback. Le déploiement est une étape distincte et reste différé.

## Documents de contrat

- [Plan de développement Verinox](VERINOX_DEVELOPMENT_PLAN.md)
- [Contrat d'intégration du commerce Verinox](adr/VERINOX_COMMERCE_INTEGRATION_CONTRACT.md)
- [Module VerinoxCommerce](../../api/app/Modules/VerinoxCommerce/README.md)
- [Portail client Verinox](../../front/web/README.md#verinox-customer-console)
- [Console opérateur Verinox](../../front/web/README.md#verinox-operator-console)

