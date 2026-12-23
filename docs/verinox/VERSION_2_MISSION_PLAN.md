# Plan Verinox v2 et registre des missions actives

État vérifié le 23 décembre 2026 dans le panneau Verinox, le dépôt et GitHub.
Issues de suivi : #10703 (ce registre), #10702 (mobile client), puis les issues liées dans le tableau.
Ce plan ne déclenche aucun déploiement.

## But de la nouvelle version

Remplacer progressivement le parcours Verinox actuel par trois surfaces distinctes :

1. la vitrine publique, pour présenter et vendre les offres ;
2. la console client web et mobile, pour les services, boîtes e-mail, factures, paiements, notifications et support ;
3. la console opérateur web et mobile, pour les comptes, les offres, les connecteurs, les paiements reçus et les opérations.

Le backend reste le monolithe modulaire Laravel partagé. VerinoxCommerce porte les règles propres à Verinox et appelle les propriétaires communs de l’identité, des permissions, de la facturation, des paiements et des connecteurs par des contrats explicites. Une API ou base séparée ne sera envisagée que si un besoin mesuré d’isolation, de résidence des données ou de charge la justifie.

## État constaté

### Panel Verinox observé

Le panel ouvert pendant la revue est l’espace client historique sous www.verinox.com.tr/panel. Il présente des rubriques de services, domaines, hébergement/VDS, e-mail, notifications, support et comptabilité (factures, factures officielles, transactions, cartes et devis). Le compte ouvert ne possède pas de service e-mail actif ; aucune donnée de paiement n’est reproduite dans ce plan.

La nouvelle app front/mobile_apps/verinox_customer existe et couvre les comptes, le support, les notifications et le profil. Elle ne propose pas encore les parcours Services, E-mail et Facturation.

Le contrôle DNS du 23 décembre confirme que www.verinox.com.tr résout, mais que panel.verinox.com.tr et ops.verinox.com.tr retournent NXDOMAIN. Les deux nouvelles origines ne sont donc pas encore accessibles ; le constat a été ajouté à #10664 sans modifier le DNS.

### Backend et connecteurs

Le README de api/app/Modules/VerinoxCommerce indique que les commandes, services achetés, paiements et factures ne sont pas encore dans le périmètre livré. Les routes client existantes couvrent les comptes, invitations, support et préférences de notification. Les APIs Billing existantes ne donnent pas automatiquement accès aux identités client Verinox ; l’autorisation doit résoudre le compte Verinox côté serveur.

La console d’administration dispose déjà d’un socle de connecteurs SMTP, WhatsApp et SSO, avec secrets write-only chiffrés. L’espace tenant a aussi un formulaire de connecteurs généré depuis le catalogue versionné, qui permet de renseigner les connexions disponibles pour les tenants. Les intégrations déclarées dans les interfaces ne prouvent pas une livraison réelle : celle-ci reste à valider dans #10667. L’ajout d’un nouveau type de fournisseur demande une évolution du catalogue versionné côté backend.

La configuration DNS des domaines personnalisés n’est pas une intégration réelle : PagesServiceProvider peut utiliser InMemoryCustomDomainProvider. Il faut un fournisseur DNS/SSL et une configuration d’exploitation vérifiables avant de promettre le provisionnement.

### Administration de plateforme déjà présente

Le code courant contient déjà dans l’admin :
- le changement des nom et e-mail du compte opérateur ;
- le changement du mot de passe ;
- le parcours « mot de passe oublié » ;
- des options de connexion Google et Microsoft.

Leur interface et leurs routes API existent dans front/admin-dashboard et api. Le fournisseur SSO réellement configuré, les identifiants OAuth, les URL de retour autorisées, l’envoi réel des messages de récupération et la recette de bout en bout restent à vérifier avec les configurations de test. Google et Microsoft sont les seuls fournisseurs de connexion choisis dans le catalogue actuel ; aucun troisième fournisseur n’est précisé. Ne pas déclarer ces parcours opérationnels en production sur la seule présence des écrans.

### Frontières du monorepo

Les limites entre vitrine publique, console client, console opérateur, front parapluie et backend sont déjà consignées dans ARCHITECTURE.md et le registre des workspaces. Garder ces espaces, sessions, routes et builds isolés. Les fronts ne lisent pas directement les tables de modules. Cette décision ne demande pas un second backend Verinox.

## Registre GitHub vérifié

Les issues suivantes étaient ouvertes lors de la revue. Le détail et les critères d’acceptation restent dans chaque issue.

| Issue | Travail restant |
| --- | --- |
| #10703 | Maintenir ce registre consolidé et daté |
| #10702 | Étendre l’app mobile client aux services, e-mail professionnel et facturation |
| #10687 | Corriger l’avis de sécurité parse5 pour les tests web |
| #10683 | Vérifier les builds et liens pros de Rouvana, Pharmax et Rimaya |
| #10680 | Vérifier les builds et liens pros de Tijaroq et Daryli |
| #10677 | Cartographier et migrer les routes profondes historiques du panel |
| #10672 | Connecter le catalogue aux fournisseurs et exploiter les services achetés |
| #10669 | Préparer les versions signées Android et iOS des apps Verinox |
| #10667 | Prouver la livraison réelle e-mail/WhatsApp et les préférences |
| #10666 | Mettre en place commande, abonnements, paiements, factures et destinations de réception |
| #10665 | Faire valider l’offre, la gratuité de la première année, le renouvellement et l’option à vie |
| #10664 | Rendre les origines client/opérateur accessibles et cadrer DNS, certificats et transition |
| #10646 | Prouver la promotion et le retour arrière VDS par digest |
| #10645 | Exécuter la recette navigateur Zeat/Gvoyage isolée |
| #10525 | Suivre les quotas d’hébergement et les limites des fournisseurs |
| #10524 | Rétablir une stack de développement saine ou documenter le blocage fournisseur |

### Blocage confirmé sur parse5 (#10687)

L’avis est corrigé dans parse5 8.1.1 ([GHSA-wp8c-jm64-5g84](https://github.com/advisories/GHSA-wp8c-jm64-5g84)). Le stack actuel Jest 30.5.2 → jest-environment-jsdom 30.5.2 → jsdom 26.1.0 → parse5 7.3.0 ne peut pas recevoir ce correctif par simple mise à jour transitive : l’environnement Jest déclare jsdom 26, tandis que jsdom 27+ passe à parse5 8 ESM, qui ne se charge pas correctement avec Jest 30 dans ce parcours ([compatibilité JSDOM/Jest](https://github.com/jsdom/jsdom/issues/4013)). JSDOM 31.3.0 déclare les moteurs Node.js `^22.22.2 || ^24.15.0 || >=26.0.0`, alors que web-ci.yml exécute Node 20. Ne pas forcer un override. Garder #10687 ouverte jusqu’à une combinaison Jest/JSDOM compatible ou une décision de migration de l’environnement de test.

Trois PR de dépendances sont également ouvertes : #10699 (Flutter/core), #10692 (dépendances PHP), #10691 (dépendances backend/frontend). Suivre leur CI et leur revue séparément ; ne pas les considérer comme fusionnées avant leur état réel.

L’issue #10685 sur l’annuaire GitHub Pages est fermée et ne fait plus partie du reste à faire. Sa PR n’est pas un déploiement Verinox.

## Ordre de livraison

### 1. Débloquer offre, origines et décisions financières

- #10665 : préciser le prix SaaS, l’année offerte, le début de facturation en année 2, le périmètre exact de l’option à vie, les devises, taxes, annulations et remboursements.
- #10664 : faire correspondre les origines réelles, DNS, certificats, projets d’hébergement, BFF/API et documentation ; prévoir une transition de /panel qui préserve les liens et les sessions.
- Choisir les PSP, fournisseurs de domaine/hébergement/VDS/e-mail, leurs comptes sandbox et responsables. Garder les offres fermées tant que ces choix et les règles métier ne sont pas validés.

### 2. Livrer l’encaissement et les destinations de paiement

Dans #10666, distinguer sans ambiguïté les deux flux et leurs propriétaires :

- **Abonnement payé à Verinox** : l’administration de la plateforme configure la destination de réception et les identifiants PSP de la plateforme.
- **Service vendu par un tenant à son client** : le tenant configure sa propre destination et ses identifiants, isolés des autres tenants.
- **Paiement par le client final** : le client règle le service dans la vitrine/console web, puis dans l’app mobile.

Dans les deux cas, prix et taxes sont calculés côté serveur ; secrets chiffrés ; commandes idempotentes ; webhooks signés ; états, factures, remboursements et rapprochement audités. L’interface ne peut jamais déclarer un paiement réussi. Ne pas stocker les numéros de carte ou codes de sécurité.

### 3. Relier l’achat aux services réellement fournis

- #10672 : adaptateurs et cycle d’exploitation pour domaines/DNS, hébergement, VDS, sauvegardes et e-mail.
- Gérer les états d’attente, provisionnement, renouvellement, suspension, restauration, annulation et incident sans double action.
- Présenter au client et à l’opérateur uniquement l’état confirmé par le fournisseur. Ajouter une recette sandbox qui ne crée pas de service payant réel.
- #10667 : vérifier l’envoi SMTP et WhatsApp, les workers, modèles autorisés, consentements, retours fournisseur, retries et désinscription.

### 4. Compléter les parcours client web et mobile

- #10702 : ajouter à l’app mobile les services, les boîtes et quotas d’e-mail, la facturation, les paiements et les reçus sur des contrats API account-scoped.
- Tout accès et toute action vérifient côté serveur l’appartenance au compte et le rôle ; un UUID fourni par le client n’est pas une autorisation.
- #10677 : associer chaque lien historique à un écran réel, une destination précise ou une indisponibilité explicite ; couvrir query parameters, connexion, permissions et sessions expirées.
- Garder support, profil et notifications existants ; aucun montant, facture, état ou action ne doit être simulé.

### 5. Valider les autres missions ouvertes

- #10680 et #10683 : vérifier les builds rendus et les destinations des liens vers les espaces professionnels des fronts publics.
- #10645 : recette Zeat/Gvoyage isolée, avec comptes de test et preuves reproductibles.
- #10646 : preuve de promotion puis rollback VDS à digest identique dans la fenêtre autorisée.
- #10524 et #10525 : stabiliser la stack dev et surveiller la consommation ; les services suspendus ou quotas ne doivent pas être masqués par une fausse recette.
- #10687 et les PR #10699/#10692/#10691 : traiter sécurité et dépendances après validation de leur CI.
- #10669 : préparer Firebase, identifiants store et signature des deux apps, puis piste de test interne. Les APK debug ne prouvent pas la distribution.

## Vérification des missions antérieures

| Mission | État constaté | Suite |
| --- | --- | --- |
| Séparer les workspaces web par audience et préciser les limites du monorepo | Documenté dans ARCHITECTURE.md et le registre des workspaces | Conserver les gardes et vérifier chaque workspace touché |
| Décider si Verinox a un backend séparé | Décision documentée : garder le backend Laravel modulaire partagé | Réévaluer seulement sur besoin mesuré d’isolation, résidence ou charge |
| Profil opérateur, changement du mot de passe et récupération | Écrans et routes présentes dans le dépôt | Vérifier l’envoi réel et le parcours de bout en bout sur comptes de test |
| Connexion Google/Microsoft | UI et routes d’authentification présentes | Configurer les fournisseurs et prouver les callbacks sur environnement de test |
| Connecteurs plateforme et tenant (SMTP/WhatsApp) et SSO opérateur | Catalogue, formulaires, APIs et secrets write-only présents | #10667 valide la livraison effective ; un nouveau fournisseur exige une évolution de catalogue |
| Paiement entrant plateforme/tenant et achat client | Pas encore livré ; cadré par #10665/#10666 | Réaliser les deux destinations et le checkout avec PSP sandbox |
| Services, e-mail professionnel et facturation dans l’app Verinox | Pas encore livré ; cadré par #10702 | Développer après contrat serveur et adaptateurs |
| Kit de vidéos et prompts marketing Verinox (#10580/#10581) | PR #10581 fusionnée le 17 décembre : brief, scripts turcs, prompts vidéo/voix off et garde-fous de promesse présents dans docs/marketing/verinox | Vérifier URLs et CTA au montage final ; aucun ticket marketing ouvert à reprendre |
| Branches locales inconnues (#10534) et idempotence Verinox (#10663/#10671) | Les travaux tenant/paiements (#10513), reconstruction Verinox (#10602), E2E auth (#10520), sécurité (#10517) et idempotence (#10662) sont déjà fusionnés. La PR #10671 est fermée comme redondante ; sa branche restante pointe sur un commit documentaire. | Ne pas reprendre ni fusionner une branche obsolète ; la migration d’idempotence est déjà dans main |
| Ancien panel Verinox | Toujours visible à l’URL historique observée | Garder l’ancienne route tant que #10664/#10677 et la recette ne sont pas clos |
| Annuaire GitHub Pages #10685 | Fermé | Rien à reprendre dans ce plan |

## Dépendances externes et informations à rendre configurables

- DNS, certificats et projets d’hébergement pour les origines client/opérateur.
- Comptes PSP sandbox, statut marchand, devise et coordonnées de versement séparés pour la plateforme et chaque tenant.
- Fournisseurs de domaines, hébergement/VDS, stockage et e-mail avec APIs et environnements sandbox.
- Domaine e-mail et enregistrements DNS (MX, SPF, DKIM, DMARC) nécessaires à la livraison.
- Paramètres OAuth Google/Microsoft, identifiants et URL de retour autorisées.
- Comptes Firebase/Play/App Store et clés de signature conservées dans un coffre de release.
- Accès de mesure aux quotas des fournisseurs ; les clés Neon absentes restent un indicateur non mesuré dans #10525.

Les interfaces d’administration peuvent rendre configurables les paramètres prévus par un contrat fournisseur. Elles ne peuvent pas remplacer les comptes marchands, la validation légale, l’activation d’un produit fournisseur ou des secrets réels. Ne jamais ajouter ces secrets au dépôt.

## Critères de remplacement de l’ancien panel

La nouvelle version ne peut remplacer l’ancien parcours que lorsque :

1. les décisions de #10665 et les origines de #10664 sont validées ;
2. les parcours commandes, paiements plateforme/tenant, factures et remboursements de #10666 passent avec un PSP sandbox ;
3. les services, e-mails et notifications affichent l’état confirmé des fournisseurs (#10672, #10667) ;
4. les consoles web et mobile client couvrent les parcours du panel, avec autorisation par compte et tests inter-comptes ;
5. chaque route historique possède une destination vérifiée (#10677) ;
6. les parcours opérateur et les comptes de test sont vérifiés sur les origines séparées ;
7. les preuves et blocages restants sont inscrits dans les issues et la matrice de capacités.

Une préparation locale, une CI verte, un écran présent ou un paiement simulé ne suffisent pas. La bascule et le déploiement restent une décision distincte ; aucun déploiement de production n’est inclus dans ce travail.
