# Plan Verinox v2 et registre des missions actives

État initial vérifié le 24 décembre 2026 à 11:15 UTC dans le panneau Verinox, le dépôt, les contrôles DNS et GitHub.
Le registre initial #10703 a été livré par la PR #10704 et l’issue est fermée. Le suivi fonctionnel continue dans #10702 et les issues liées ci-dessous.
Dernière réconciliation des fusions, sondes publiques et recette locale : 28 décembre 2026.
Ce plan ne déclenche aucun déploiement.

### Réconciliation opérationnelle et des fusions — 28 décembre 2026

- La tête `main` observée est `edd466d1280875630aa5542e87cd4eca87682d03` (#10831). La PR #10779 a été fusionnée le 26 décembre à 13:56 UTC et #10777 est fermée; la phrase plus bas qui les dit ouvertes est un instantané antérieur, pas leur état actuel.
- #10824 — La fiche mobile du propriétaire affiche les informations reçues pour les services, les quotas et les factures en TRY. Elle ouvre un brouillon de support sur le bon compte, y compris quand le fournisseur est absent. Une expiration de session ferme les écrans privés. La validation Flutter utilise des réponses de test. Les opérations sur les boîtes, le règlement et le téléchargement de factures restent à raccorder dans #10702.
- #10838 — La PR #10862 fixe la sémantique commune de `renewal_at`, `due_at` et `paid_at` : les dates civiles `YYYY-MM-DD` gardent leur jour; les horodatages ISO avec fuseau sont rendus en UTC dans la console et l’application. Le fuseau de l’appareil ne change donc jamais une échéance contractuelle. Les deux clients ignorent les dates invalides et n’affichent le paiement que pour une facture marquée payée. Un calendrier de facturation local à un compte exigera une configuration serveur explicite. Les [cas communs](../../front/fixtures/verinox-workspace.json) incluent les changements de jour et les entiers de 0 à 9 007 199 254 740 991 kuruş. Les builds et tests sont vérifiés en CI; la recette sur terminal réel reste à faire.

- La PR #10820 est fusionnée dans `main` (`21b5c7d611bc2adc32742280422f965c68699cf8`). Elle livre la configuration commerciale Verinox dans la console d’administration : vendeur, pays, tarif annuel TRY et confirmation explicite de la politique fiscale. Le checkout reste fermé; #10665 et #10666 restent ouvertes pour les règles financières et l’encaissement réel.
- Le relevé local de #10775 du 28 décembre donne HTTP 200 pour `/api/v1/health/ready` en 23,311 s puis 7,525 s, avec un GET `/up` à 19,093 s entre ces mesures. Une expiration précédente à 60 s et le relevé antérieur de moteur Docker indisponible restent des observations distinctes; aucun healthcheck Compose ni volume n’a été modifié.
- #10825 — Les deux réponses indiquaient une file `database` alors que le worker Compose écoute Redis. La commande de développement conserve désormais les variables Compose pour le serveur HTTP. Il faut appliquer cette commande sur les installations existantes et vérifier la livraison séparément dans #10667.
- Sondes VDS, lecture seule : `GET /api/v1/health` a répondu HTTP 200, `status=ok`, version `4.35.8` (9,7 s); `GET /api/v1/health/ready` a répondu HTTP 200, `status=ok` (5,3 s). La réponse publique n’expose pas le digest de l’image; le SHA déployé n’est donc pas prouvé.
- Render développement B n’a pas répondu à `GET /api/v1/health` dans la fenêtre de 15 s. Aucun parcours authentifié ni test synthétique n’a été exécuté.
- Les relevés Docker du 26 décembre et de la première session du 28 décembre sont des instantanés historiques; les mesures de reprise ci-dessus ne justifient aucun changement de healthcheck Compose ou de volume. Le guide racine `DEVELOPMENT.md` reçoit dans la PR #10819 une procédure GET non destructive et une distinction explicite moteur/TCP/readiness.
- Le smoke candidat de Gvoyage vérifie une navigation publique, un `<main>` et un pied de page sur `/` et `/billets` : run GitHub `52229568755`, SHA PR `652db1387e0d752f7fc945409d71cc91a5cb9cc2`. Ce contrôle du candidat ne remplace pas le contrôle du Worker publié; aucune publication n’a été lancée et la mesure live du 26 décembre reste la dernière.
- #10721 demeure ouverte : version/digest et parcours synthétiques ne sont pas complètement établis. #10645 demeure ouverte : le chrome du candidat est gardé, mais la recette persistée Zeat/Gvoyage exige une cible de test joignable. #10775 est liée à la PR #10819 pour la documentation du diagnostic local.

### Réconciliation des fusions et des bloqueurs — 26 décembre 2026

Depuis les instantanés historiques datés plus bas, trois changements concernant les fondations du projet ont été fusionnés dans `main` :

- #10782 (`92a979c41d69dcff13cd104ec92b0305461fbe65`) livre le premier contrat account-scoped du workspace client Verinox et son écran mobile en lecture seule. Les services, boîtes et factures indiquent explicitement leur indisponibilité lorsqu’aucun adaptateur n’est configuré. Ses contrôles actifs ont réussi (100 réussis, 16 ignorés); #10783 est fermée. Le parent #10702 reste ouvert pour les données réelles, les parcours de paiement et les capacités restantes.
- #10780 (`c6315dc8776512bd3516be38fe70b3aedb0e6205`) corrige la mise en cache Composer. Sa couverture Backend a réussi; 29 contrôles actifs ont réussi et 2 ont été ignorés.
- #10790 (`4b0e7d7f6f66ffe5e6e094567dd6a242f89afe2a`) améliore les builds mobiles Android et leur cache CI. 73 contrôles actifs ont réussi et 2 ont été ignorés; un cache Gradle chaud a été confirmé sur un build employé.

Le SHA `4b0e7d7f6f66ffe5e6e094567dd6a242f89afe2a` est la tête `main` observée. La PR Gvoyage #10779 et l’issue #10777 restent ouvertes même si `main` contient un commit squash associé : leur état doit être réconcilié par leur propriétaire. La PR #10789 (#10667, garde d’éligibilité e-mail) a été fermée sans fusion le 26 décembre; les essais Mailpit locaux décrits dans sa PR ne valident pas la livraison réelle SMTP ou WhatsApp. #10667 reste ouverte pour cette recette contrôlée.

Les contrôles publics du 26 décembre donnent HTTP 200 pour `https://www.verinox.com.tr/`; `/panel` redirige vers `/panel/giris`, qui répond HTTP 200. Les hôtes `api.verinox.com.tr`, `panel.verinox.com.tr` et `ops.verinox.com.tr` ne résolvent toujours pas. Aucun DNS ni déploiement n’a été modifié.

Mesure locale en lecture seule du 26 décembre à 11:37 UTC : Docker Engine 29.10.1 répond et `leopardo-api` apparaît sain selon son healthcheck TCP sur le port 8000. Trois GET vers `/up` ont répondu HTTP 200 en 32,157 s, 22,702 s et 20,975 s. Un GET vers `/api/v1/health/ready` a dépassé le délai client de 50 s sans réponse HTTP. Aucun conteneur ni donnée partagée n’a été modifié; l’issue #10775 reste ouverte pour diagnostiquer le worker/boot et mesurer de nouveau avant d’ajuster les sondes.

Issues Verinox toujours ouvertes au relevé : #10702 (compléter le workspace client), #10775 (liveness/readiness locale), #10672 (provisionnement), #10669 (distribution signée), #10667 (livraison réelle des notifications), #10666 (commande et encaissement), #10665 (décisions d’offre) et #10664 (origines/DNS). Les validations d’hébergement et de fournisseurs restent bloquées par leurs dépendances explicites; aucune preuve locale ou interface ne remplace un test réel.

## But de la nouvelle version

Remplacer progressivement le parcours Verinox actuel par trois surfaces distinctes :

1. la vitrine publique, pour présenter et vendre les offres ;
2. la console client web et mobile, pour les services, boîtes e-mail, factures, paiements, notifications et support ;
3. la console opérateur web et mobile, pour les comptes, les offres, les connecteurs, les paiements reçus et les opérations.

Le backend reste le monolithe modulaire Laravel partagé. VerinoxCommerce porte les règles propres à Verinox et appelle les propriétaires communs de l’identité, des permissions, de la facturation, des paiements et des connecteurs par des contrats explicites. Une API ou base séparée ne sera envisagée que si un besoin mesuré d’isolation, de résidence des données ou de charge la justifie.

## État constaté

### Panel Verinox observé

Le panel historique reste visible sous www.verinox.com.tr/panel et redirige vers `/panel/giris`. Il présente des rubriques de services, domaines, hébergement/VDS, e-mail, notifications, support et comptabilité (factures, factures officielles, transactions, cartes et devis). Le compte ouvert ne possède pas de service e-mail actif ; aucune donnée de paiement n’est reproduite dans ce plan.

La nouvelle app `front/mobile_apps/verinox_customer` couvre les comptes, le support, les notifications et le profil. Depuis #10782, elle possède aussi un premier écran de workspace account-scoped qui lit les résumés de services, boîtes e-mail et factures, avec un état indisponible explicite sans adaptateur. Cette lecture n’offre ni transactions ni paiement, ni données réelles de fournisseurs.

Le contrôle DNS du 26 décembre confirme que `www.verinox.com.tr` résout, mais que `api.verinox.com.tr`, `panel.verinox.com.tr` et `ops.verinox.com.tr` ne résolvent pas. Les nouvelles origines ne sont donc pas encore accessibles ; aucun DNS n’a été modifié.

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

Le catalogue d’offres Billing partagé se paramètre également depuis l’admin : prix mensuel/annuel, limites d’employés, fonctionnalités, durée d’essai de 0 à 365 jours, activation et archivage. Une page distincte `/settings/verinox-commerce` prépare maintenant l’offre SaaS Verinox : vendeur légal et pays, prix annuel en kuruş TRY, passerelle Iyzico retenue d’après le checkout public actuel, et confirmation manuelle des règles fiscales. Le vendeur et le pays sont préremplis depuis la divulgation publique; le prix reste vide et la confirmation fiscale désactivée. Les changements sont audités. Cette page n’active jamais le checkout : l’adaptateur SaaS Iyzico, les webhooks, la facturation/remboursement, les validations finales et la recette restent à livrer dans #10665/#10666.

Le modèle Verinox actuel conserve un nom légal facultatif, mais aucun identifiant d’entreprise vérifié; un nom seul ne permet pas de garantir l’unicité par entité juridique. Avant d’accorder l’année gratuite, il faudra choisir entre une validation opérateur auditée ou une référence d’immatriculation propre au pays, puis fixer la minimisation et la conservation de cette donnée.

### Frontières du monorepo

Les limites entre vitrine publique, console client, console opérateur, front parapluie et backend sont déjà consignées dans ARCHITECTURE.md et le registre des workspaces. Garder ces espaces, sessions, routes et builds isolés. Les fronts ne lisent pas directement les tables de modules. Cette décision ne demande pas un second backend Verinox.

## Registre GitHub des tâches encore ouvertes

Issues encore ouvertes au relevé du 26 décembre, dans le périmètre Verinox et ses bloqueurs directs. Le détail et les critères d’acceptation restent dans chaque issue.

| Issue | Travail restant |
| --- | --- |
| #10702 | Compléter le workspace mobile avec données réelles et parcours de paiement; le premier écran de lecture account-scoped est livré par #10782 |
| #10775 | Clarifier liveness, readiness et délai de démarrage de l’API locale |
| #10672 | Connecter le catalogue aux fournisseurs et exploiter les services achetés |
| #10669 | Préparer les versions signées Android et iOS des apps Verinox |
| #10667 | Prouver la livraison réelle e-mail/WhatsApp et les préférences |
| #10666 | Mettre en place commande, abonnements, paiements, factures et destinations de réception |
| #10665 | Confirmer prix, vendeur, devise et règles financières de l’offre SaaS |
| #10664 | Rendre les origines client/opérateur accessibles et cadrer DNS, certificats et transition |

### État des dépendances et des fusions au 24 décembre

La PR #10730 a été fusionnée dans `main` au commit `b67408edd9e5326d8be9aa42ec052d9c668f75ad`; elle corrige l’avis parse5 8.1.1 ([GHSA-wp8c-jm64-5g84](https://github.com/advisories/GHSA-wp8c-jm64-5g84)) en alignant JSDOM 27.4.0 et ses types avec Jest 30.5.2. L’issue #10687 est fermée. Le contrôle post-fusion Render a sauté le job et les huit jobs Vercel de vitrines ont tous sauté; aucun déploiement de production n’a eu lieu.

Les PR #10710 et #10712 sont fusionnées (`2f0b877ecb6106488050a838308b2d4c3d3c38bd` et `f2ab190a9f809cb9f35fa365dba03b6d37109b7d`). #10710 met à jour les preuves de vitrines et ferme #10709; #10712 recentre les huit pages publiques sur les actions visiteurs et ferme #10711. Les huit jobs Vercel de #10712 ont sauté. Le workflow GitHub Pages de #10710 a échoué après le téléversement : `actions/deploy-pages` a reçu zéro artefact `github-pages` via l’API, même si l’artefact est maintenant listé dans le run. Le correctif d’attente bornée de visibilité est livré par #10744, qui ferme #10743. La publication du registre GitOps n’est donc pas établie; #10741 reste ouvert jusqu’à une relance autorisée et à sa vérification. Aucune relance n’a été déclenchée.

Les issues #10680 et #10683 sont fermées après leurs recettes de liens professionnels; #10708 est fermée après le smoke post-publication. #10745 et la PR #10746 sont terminées : le reçu lie les métadonnées du run, le SHA, le Worker et l’UUID de version; la réconciliation exige la version à 100 % avant et après le smoke. #10738 reste ouvert pour la vérification opérationnelle des deux versions historiques; elle n’a pas été lancée.

La PR #10739 est fusionnée au commit `8a0e28769f8a0a8efd8a22a01d627d7705dd1da3` et ferme #7727. Les factures tenant gardent l’instantané chiffré des coordonnées de règlement. Le run de couverture backend `51570938723` a réussi; le run `Deploy - Leopardo` `51570938725` a réussi avec le job Render sauté.

#10699 et #10707 sont fusionnées; la couverture PostgreSQL de #10707 est verte et #4748 est fermée. #10692 a été fusionnée le 24 décembre après réussite de ses contrôles sur le SHA de PR. Son run post-fusion a sauté le job Render; le workflow de rattrapage a ensuite reçu HTTP 400 `cannot deploy suspended service` pour `leopardo-prod`. Aucun déploiement de production n’a abouti.

#10722 (restauration PostgreSQL 16 isolée) et #10731 (qualification du garde de performance) sont fusionnées; #10717 est fermée, tandis que #10718 reste ouverte pour la qualification des contrats API. #10728 est fusionnée avec ses 47 contrôles applicables verts; le garde de dérive et le parcours de réconciliation Cloudflare sont en place. La réconciliation est manuelle et en lecture seule côté Cloudflare; elle n’a lancé aucune publication.

#10729 est fusionnée après 40 contrôles applicables verts; elle borne et optimise les lectures inter-tenant des partages Cabinet, du sitemap public Catalog, de la modération Pages et des offres d’emploi publiques. #10719 et #10723 sont fermées. Son workflow post-fusion a terminé avec le job Render sauté; aucune publication n’a été réalisée.

#10752 a été fusionnée au commit `3b22dd17b70c6ace177563334fee37ba922b81bb` et ferme #10751; les avis npm concernés sont corrigés. Le run post-fusion `51581660067` a publié l’admin-dashboard sur Cloudflare Pages. Le run Render `51581660011` et les huit jobs Vercel ont sauté. Cette publication Cloudflare a précédé la coordination actuelle; aucune nouvelle publication n’est déclenchée dans ce travail.

#10750 a été fusionnée au commit `7bf0c95635fcc3bc764cd8705d1b3a4c5b826b21` et ferme #10749. Elle renforce les parcours de support et récupération, les formulaires POST, la MFA opérateur et les destinations de retour internes. Les huit jobs Vercel ont sauté; le run Render `51586218763` a sauté son job de publication. La couverture backend post-fusion `51586218780` reste en cours au relevé.

#10755 a été fusionnée au commit `346b25ccec95aaa8e54214d083c2df1b6c100378` et ferme #10753. L’inscription Zeat reste inactive jusqu’à la capture du pack; le HTML serveur est couvert sans JavaScript et le test synthétique confirme le pack exact lors de la soumission. Les huit jobs Vercel et le job Render ont sauté; la couverture backend post-fusion a réussi.

#10760 a été fusionnée au commit `1eaa197ac905bc90b96de2568eafdbd9fd0046db`; elle réconcilie le registre avec les fusions et contrôles observés. Ses contrôles PR étaient verts (19 réussis, 22 sautés). Le workflow post-fusion `Deploy - Leopardo` a réussi avec le job Render sauté; aucune publication n’a eu lieu.

#10762 a été fusionnée au commit `4601a84b261e16d0588d2e71b2c90f721022ac5e` et ferme #10761. La CI vérifie une promotion/rollback Compose avec des images BusyBox publiques et un projet isolé; le run post-fusion a sauté Render. Cette preuve ne remplace pas la recette VDS réelle de #10646 et n’a rien déployé.

#10737 reste ouverte sur le head `9f04a38bd801d8f3bdd41e702da80defd01dd9cf`. Les anciens échecs venaient de deux fixtures Backend : l’attente de scan des sociétés a été rendue dynamique, et le schéma de secours de `MetricsAccessTest` inclut maintenant `platform_role`. La CI de ce head compte 27 contrôles verts, 2 en attente et 20 sautés au relevé; la fusion attend le Backend complet vert.

#10757 reste ouverte et ferme #10756. Elle impose l’identifiant comme second critère de tri des sites et postes homonymes; 38 contrôles sont verts, la couverture Backend reste en attente et 21 contrôles sont sautés au relevé. Ses fichiers ne recouvrent pas ceux de #10737, hormis le changelog.

#10759 est sortie du brouillon et ferme #10758. Elle remplace l’intervalle inclusif par une borne de fin exclusive pour ne pas compter le premier instant du mois suivant. Son Backend échoue actuellement sur deux tests hors de son diff : le scan des sociétés de #10737 et le schéma de secours `super_admins` sans `platform_role`. Les correctifs de fixtures sont poussés dans #10737; #10759 attend une CI verte après leur intégration dans `main`.

Dans l’instantané historique du 24 décembre, #10733 était une PR brouillon liée à #10702. Elle a été remplacée et fermée après livraison du contrat de lecture propriétaire et du premier écran mobile fail-closed dans #10782 le 26 décembre. Ce contrat ne prouve pas de données réelles de services, d’e-mail ou de facturation. Aucun checkout mobile ni SDK local n’a été touché.

#10732 reste une PR brouillon liée à #10645 : son head `7e4c0cc8` mesure les liens pro Zeat/Gvoyage sur des origines loopback, mais ne couvre pas l’inscription par code, une commande Zeat ou une réservation Gvoyage persistée. Le seul rouge observé est le check tiers `Workers Builds: gestionemploye`, documenté comme non requis et extérieur au code dans #7480; l’issue #10645 reste ouverte.

#10691 reste bloquée par l’échec externe `Workers Builds: gestionemploye`; l’installation et le build local de Vite 8.4.4 passent, mais la réussite locale ne remplace pas le contrôle Cloudflare. Aucune de ces PR n’autorise une publication Verinox.

La PR #10746 (reçus Cloudflare) et son CI sont fusionnés; `deploy-prod.yml` se déclenche par tag ou lancement manuel. #10748 est fusionnée au commit `f48eb4038bec95b6860b81581f390875a76a22fc` et ferme #10747 : le mode `dry_run=true` bloque chaque job de publication, y compris `target=all`, et distingue le prévol VDS en lecture seule. Les tests hors réseau et le contrôle post-fusion passent; aucune publication n’a été lancée.

### Gate d’hébergement avant une publication

Le service Render de production `leopardo-prod` est suspendu : l’API Render a refusé le rattrapage avec `cannot deploy suspended service`. Le déclenchement automatique de `deploy-main` sur le SHA de #10728 a sauté le job de publication. Ne pas tenter de contourner l’état du fournisseur. Une reprise demande d’abord de rétablir le service dans Render, puis de préparer la fenêtre de publication et de vérifier les migrations, la santé API, les workers et le rollback.

Pour Verinox, les sous-domaines `api`, `panel` et `ops` sont encore NXDOMAIN. Les projets d’hébergement, les certificats, les origines BFF/API et la bascule restent à corriger dans #10664. Aucun DNS ni déploiement n’a été modifié par cette vérification.

L’issue #10685 sur l’annuaire GitHub Pages est fermée et ne fait plus partie du reste à faire. Sa PR n’est pas un déploiement Verinox.

## Ordre de livraison

### 1. Débloquer offre, origines et décisions financières

- #10665 : garder la règle produit explicite — douze mois de licence SaaS offerts une seule fois par entité juridique, à compter de l’activation initiale, puis renouvellement annuel choisi par le client à partir du mois 13; pas d’offre « à vie » pour le SaaS hébergé. Confirmer avant activation le prix, le vendeur, les devises, taxes, annulations et remboursements.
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
- #10832 — Le lecteur de l’espace client sépare services, boîtes et factures. Un résultat provenant d’un autre compte ou d’une autre rubrique est écarté avant sérialisation. Le [contrat de raccordement](../../api/app/Modules/VerinoxCommerce/README.md) précise les champs et les contrôles. Aucune source n’est active par défaut. Les actions de provisionnement, les paiements et les documents exigent encore des intégrations réelles.
- Gérer les états d’attente, provisionnement, renouvellement, suspension, restauration, annulation et incident sans double action.
- Présenter au client et à l’opérateur uniquement l’état confirmé par le fournisseur. Ajouter une recette sandbox qui ne crée pas de service payant réel.
- #10667 : vérifier l’envoi SMTP et WhatsApp, les workers, modèles autorisés, consentements, retours fournisseur, retries et désinscription.

#### Recette des courriels de support (#10830)

Les deux modes d’envoi passent par la file chiffrée `emails` après validation de la transaction. Lors de la mise à jour, renouveler tous les workers de cette file avant de reprendre les envois. Les anciens messages sans identité vérifiable sont ignorés. L’avis du portail reste disponible. Ne pas rejouer les anciennes réponses pour compenser.

1. Utiliser un compte fictif, une boîte de test contrôlée et un worker isolé. Suspendre le traitement de cette file de test puis répondre au même ticket deux fois avec la même clé. Vérifier un seul avis et une seule tâche.
2. Reprendre le traitement. Vérifier l’expéditeur configuré, le lien du compte et l’absence de texte du ticket. Refaire l’essai avec le connecteur plateforme puis avec le serveur de test seul.
3. Sur de nouvelles réponses, retirer l’accord pendant l’attente, changer l’adresse ou retirer sa vérification. Vérifier à chaque reprise que le portail garde l’avis et qu’aucune boîte ne reçoit le message.
4. Garder #10667 ouverte jusqu’aux essais de livraison et de retours fournisseur sur des destinations contrôlées. Ne conserver dans les preuves aucun secret ni adresse réelle.

Le 28 décembre 2026, un worker Laravel isolé a traité cinq tâches après commit avec une file SQLite en mémoire et un serveur SMTP local Mailpit. Une seule livraison a été reçue, avec l’expéditeur, le destinataire, l’objet et le lien attendus. Les quatre refus couvraient la désinscription, l’adresse remplacée, la vérification retirée et le compte désactivé. Ce test local ne mesure ni Redis partagé, ni un fournisseur SMTP public, ni WhatsApp.

### 4. Compléter les parcours client web et mobile

- #10828 — La console web du propriétaire lit le même contrat de compte que le mobile. Les liens de listes `/legacy/services` et `/legacy/invoices` proposent les comptes du propriétaire après authentification. Les anciens identifiants de détail restent sans correspondance automatique. Seules les données renvoyées par un fournisseur actif pourront apparaître.
- #10702 : compléter l’app mobile pour les services, les boîtes et quotas d’e-mail, la facturation, les paiements et les reçus sur des contrats API account-scoped. La première lecture propriétaire et son état indisponible par défaut sont livrés par #10782; les données fournisseur, transactions et paiements restent à construire.
- Tout accès et toute action vérifient côté serveur l’appartenance au compte et le rôle ; un UUID fourni par le client n’est pas une autorisation.
- #10677 : associer chaque lien historique à un écran réel, une destination précise ou une indisponibilité explicite ; couvrir query parameters, connexion, permissions et sessions expirées.
- #10834 — Dans la vitrine, les liens client passent par `/panel` et suivent `VERINOX_CONSOLE_URL`. Définir la même adresse dans `VERINOX_CONSOLE_ORIGIN` côté client. Les retours `/site` des deux consoles suivent `VERINOX_PUBLIC_URL`, identique à `VERINOX_PUBLIC_ORIGIN` côté vitrine. Configurer séparément `VERINOX_ADMIN_ORIGIN` sur la console opérateur. Utiliser trois origines HTTPS distinctes, sans chemin, paramètres ni identifiants. En développement, `npm run dev:verinox` configure les trois origines locales et refuse les doublons. Tester les retours avant toute bascule DNS.
- Garder support, profil et notifications existants ; aucun montant, facture, état ou action ne doit être simulé.

### 5. Valider les autres missions ouvertes

- #10680 et #10683 : vérifier les builds rendus et les destinations des liens vers les espaces professionnels des fronts publics.
- #10645 : recette Zeat/Gvoyage isolée, avec comptes de test et preuves reproductibles.
- #10646 : preuve de promotion puis rollback VDS à digest identique dans la fenêtre autorisée.
- #10524 et #10525 : stabiliser la stack dev et surveiller la consommation ; les services suspendus ou quotas ne doivent pas être masqués par une fausse recette.
- #10687/#10730 : la correction est prête et ses contrôles sont verts; organiser une publication web contrôlée avant de fermer l’issue. #10691 attend la correction ou la relance du build externe Cloudflare.
- #10718 : poursuivre la qualification des routes et de leurs consommateurs après le garde de scan livré par #10731.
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
| Services, e-mail professionnel et facturation dans l’app Verinox | Première lecture account-scoped livrée par #10782; transactions, données réelles et paiement absents | Développer après contrat serveur et adaptateurs |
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

## Vérifier les trois sites et l’API ensemble (#10839)

Depuis la racine du dépôt, lancer `node front/web/scripts/check-verinox-origins.mjs --local` après le démarrage de la vitrine, des deux consoles et de l’API. Cette commande utilise uniquement localhost sur les ports 3020, 3021, 3022 et 8000. Elle ignore les adresses distantes. La configuration Docker attend un serveur Redis joignable et une file Laravel sur Redis.

Pour la recette hébergée, définir `VERINOX_PUBLIC_URL`, `VERINOX_CONSOLE_ORIGIN`, `VERINOX_ADMIN_ORIGIN` et `VERINOX_API_URL` puis exécuter `node front/web/scripts/check-verinox-origins.mjs --https`. Les trois premières valeurs sont des origines HTTPS distinctes. L’URL API se termine par `/api/v1`. Les éventuelles variables `VERINOX_PUBLIC_ORIGIN` et `VERINOX_CONSOLE_URL` doivent correspondre aux destinations. Ne jamais y placer de secret.

Le contrôle vérifie treize réponses sans cookie, sans soumettre de formulaire et sans suivre les redirections. Il couvre la navigation introduite par #10834. Les codes de sortie sont 0 pour un succès, 1 pour un écart et 2 pour une configuration invalide. Les tests isolés se lancent avec `node --test front/web/scripts/check-verinox-origins.test.mjs`. Vérifier ensuite les parcours authentifiés, le MFA et la livraison des notifications avec des comptes de recette. Une réponse positive de la sonde ne prouve pas la réception d’un message.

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

---

## Détail technique et historique de livraison conservés

### Compatibilité des anciennes routes du panel

Le site public redirige les URL historiques vers le portail client séparé. `/panel` mène à l’entrée du portail et `/panel/giris` à la connexion. Les anciennes rubriques sont conservées sous `/legacy/` : services (`hizmetler`), factures (`faturalar`), factures officielles (`resmi-faturalar`), mouvements de compte (`hesap-hareketleri`), moyens de paiement (`kartlarim`), devis (`fiyat-teklifleri`), domaines (`alan-adlari`), solde (`bakiye`), notifications (`bildirimler`), support (`destek`), commentaires (`yorumlar`), récompense de commentaire (`yorum-odul`), roue (`carkifelek`) et marché de domaines (`alan-adi-pazari`). `/panel/destek/yeni` devient `/legacy/support/new`.

Le premier redirect conserve uniquement `page`, `status`, `sort` et `tab` avec des valeurs courtes, ainsi que le filtre `tur` sur la liste des services et un UUID `hizmet` sur la création d’un ticket. Le portail applique les mêmes règles, vérifie la session avant d’afficher l’état, reprend seulement une destination interne connue après connexion, envoie les notifications vers `/hesap/bildirimler` et répond 404 aux routes inconnues. Les fonctions non migrées sont annoncées sans simuler d’état ou de transaction. La migration métier, le DNS et le parcours complet entre origines restent dans [l’issue #10677](https://github.com/kitokoh/leopardo-hr/issues/10677).

| Ancienne URL observée | Destination interne conservée | Contexte conservé |
| --- | --- | --- |
| `/panel/hizmetler/{id}` | `/legacy/services/{id}` | `tur` seulement sur la liste des services |
| `/panel/faturalar/{id}` et `/panel/resmi-faturalar` | `/legacy/invoices/{id}` et `/legacy/official-invoices` | `page`, `status`, `sort`, `tab` |
| `/panel/hesap-hareketleri`, `/panel/kartlarim`, `/panel/fiyat-teklifleri` | `/legacy/transactions`, `/legacy/payment-methods`, `/legacy/quotes` | `page`, `status`, `sort`, `tab` |
| `/panel/alan-adlari/{id}`, `/panel/alan-adi-pazari` | `/legacy/domains/{id}`, `/legacy/domain-market` | `page`, `status`, `sort`, `tab` |
| `/panel/bakiye`, `/panel/bildirimler` | `/legacy/balance`, `/legacy/notifications` puis boîte disponible si connecté | `page`, `status`, `sort`, `tab` |
| `/panel/destek/yeni`, `/panel/destek/{id}` | `/legacy/support/new`, `/legacy/support/{id}` | UUID `hizmet` uniquement sur la création |
| `/panel/yorumlar`, `/panel/yorum-odul`, `/panel/carkifelek` | `/legacy/comments`, `/legacy/comment-reward`, `/legacy/rewards-wheel` | `page`, `status`, `sort`, `tab` |

Ces destinations décrivent la compatibilité des URL. Elles n’affichent encore ni services, ni factures, ni mouvements, ni moyens de paiement, ni devis réels; ces capacités restent bloquées sur l’absence de contrats commerce correspondants.

Dernière mise à jour : 23 décembre 2026. Les PR #10662 et #10713 ont été fusionnées; l’issue #10663 et la sous-tâche de routes #10714 sont fermées. Cette page consolide l’état audité, le plan d’exécution et les critères de sortie, sans document d’audit parallèle.

### Audit de production et verdict

Le 22 décembre 2026, `https://www.verinox.com.tr/panel` affichait le panel client historique et une vérification d’identité avant commande. `www.verinox.com.tr` résolvait, mais `panel.verinox.com.tr` et `ops.verinox.com.tr` ne résolvaient pas; le nouvel espace opérateur ne pouvait donc pas être vérifié sur son origine dédiée. Le panel montrait services, facturation, support, achats, notifications et compte; les listes vides visibles dépendaient du compte de test et ne prouvaient pas une absence globale de données.

Les workspaces web client et opérateur sont présents; l’opérateur couvre actuellement les comptes et le support. Le catalogue n’est pas une offre tarifaire autoritative, et le checkout, les versements Verinox et le provisionnement de domaines, hébergement, VDS et sauvegardes ne sont pas livrés. Le super-admin de plateforme a déjà des chemins de profil, récupération de mot de passe et connexion Google/Microsoft; les consoles plateforme/tenant peuvent configurer SMTP et WhatsApp. La livraison de notifications Verinox par workers et fournisseurs reste à prouver.

La direction retenue est un backend Laravel modulaire partagé, avec `VerinoxCommerce` propriétaire des parcours Verinox et les modules Billing, Payments, Identity et Connectors propriétaires de leurs contrats. Les apps web/mobile séparées ne suffisent pas à justifier une seconde API ou base.

Au moment de l’audit, la PR [#10662](https://github.com/kitokoh/leopardo-hr/pull/10662) était la seule PR ouverte. Sur le SHA `6c35402174`, la CI avait validé notamment les builds/lints web, la garde d’hygiène, OpenAPI, CodeQL Backend et plusieurs contrôles d’architecture; les suites restantes et la revue requise n’étaient pas terminées. La PR a ensuite été fusionnée à 08:44 UTC sous `e15ccc2a36`. Sa garde documentaire pré-fusion était rouge (1 942 fichiers Markdown pour un plafond de 1 940); les suites backend et paie n’ont pas terminé et ont été annulées à la fermeture. Le workflow Cloudflare de l’administration plateforme a ensuite terminé; le workflow `Deploy - Leopardo` était encore en vérification de ses prérequis au dernier contrôle. Le correctif documentaire de cette suite ramène le dépôt au plafond, mais le merge ne vaut pas validation complète de la CI ou du lancement Verinox.

#### État vérifié après l’audit — 22 décembre 2026

La PR [#10674](https://github.com/kitokoh/leopardo-hr/pull/10674) a ajouté le registre des onze workspaces, leurs propriétaires, les correspondances CI/déploiement et une garde qui refuse les imports privés entre apps. La CI de la PR est passée, puis la fusion a clôturé [#10668](https://github.com/kitokoh/leopardo-hr/issues/10668). Après fusion, `Guards Fast` a aussi réussi. La gate `Deploy - Leopardo` a fini avec le job `Deploy API + Web to Render` ignoré pour cet événement `push`; aucun `workflow_dispatch` de déploiement n’a été lancé.

Les branches Verinox suivantes ont toutes une PR fusionnée : `feature/verinox-connectors-surfaces` → [#10575](https://github.com/kitokoh/leopardo-hr/pull/10575), `feature/verinox-marketing-kit` → [#10581](https://github.com/kitokoh/leopardo-hr/pull/10581), `feature/verinox-mobile-apps` → [#10579](https://github.com/kitokoh/leopardo-hr/pull/10579), `fix/verinox-integration-follow-up` → [#10662](https://github.com/kitokoh/leopardo-hr/pull/10662). L’accord du propriétaire a été obtenu; les quatre refs étaient déjà absentes d’origin et leurs références de suivi périmées ont été retirées du checkout. Aucune reprise de code n’était nécessaire et aucune de ces branches n’a été fusionnée directement. L’issue #10670 a été clôturée après vérification.

L’issue historique #10588 a proposé une première année gratuite, une facturation annuelle dès la deuxième année et l’évaluation d’une option à vie. Décision de cadrage pour #10665 : douze mois de licence SaaS sans frais, une seule fois par entité juridique, à compter de l’activation initiale; puis renouvellement annuel uniquement sur choix explicite du client à partir du mois 13; aucune conversion automatique. Pas de licence à vie pour le SaaS hébergé : elle ferait porter à Verinox des coûts continus d’hébergement, de maintenance et de support sans recette récurrente. Une éventuelle licence perpétuelle auto-hébergée serait un produit et un contrat distincts, hors périmètre actuel. Domaines, hébergement, VDS, stockage, e-mail, communications et frais PSP gardent leurs prix, échéances et frais fournisseur. Aucun montant n’est inventé; vendeur contractuel, devises, KDV, factures et règles de remboursement restent à valider avant tout checkout.

Les tâches restantes sont #10664 (origines client/opérateur), #10677 (routes profondes du panel historique), #10665 (décision financière), #10666 (abonnements, encaissement et checkout), #10672 (provisionnement et cycle de vie des services), #10667 (livraison e-mail/WhatsApp) et #10669 (distribution mobile). #10663 a été fermé via #10662; #10668 a été fermé via #10674; #10670 a été fermé après audit et nettoyage des références obsolètes. Les travaux #10645 et #10646 restent suivis dans leur coordination séparée.

### Ordre des phases

Le chantier suit l’ordre demandé : **développement complet → vérifications → déploiement**. Des contrôles ciblés peuvent accompagner une tranche pour corriger les défauts découverts; la vérification complète et les builds finaux restent en phase 10. Aucune ressource de déploiement n’est modifiée et une phase n’est déclarée terminée qu’après ses critères vérifiés, pas à la seule présence de code.

| Phase | Périmètre | État | Critère de sortie |
| --- | --- | --- | --- |
| 0. Architecture et limites | Monolithe modulaire, comptes Verinox séparés des tenants Leopardo, inventaire des URLs et frontières BFF/API | Mesure initiale du code et du panel historique consignée dans la matrice; parité fonctionnelle non atteinte | Registre des BC, contrats et risques cohérents avec les capacités réellement accessibles |
| 1. Vitrine | Pages publiques turques, navigation par domaines, catalogue de référence, routes historiques, sitemap/SEO, contact fermé par défaut | Pages catalogue implémentées; 33 anciennes URL publiques et les deux URL `/panel` sont couvertes (35 redirections); build/typecheck et smoke ciblé vert sur 23 pages, nouvelles offres, garde d’origine du contact, sitemap et robots | Parcours complet, contenus, SEO et contact vérifiés; aucune disponibilité ou commande simulée |
| 2. Identité client | Connexion, inscription et changement d’adresse à e-mail vérifié, récupération, profil limité/audité, changement de mot de passe, révocation de sessions, ajout de téléphone par OTP et réauthentification | Code présent; inscription et changement d’adresse fermés par défaut; ajout de téléphone vérifié implémenté; livraison SMS/e-mail et tests de cette tranche non validés | Inscription et changements vérifiés, récupération d’identités préexistantes, anti-énumération, consentement légal, sessions et identité globale vérifiés |
| 3. Comptes clients | Compte Verinox, auto-création après vérification, invitations de membres vérifiées, adhésion, propriétaire, suspension/réactivation opérateur | Invitations code, retrait propriétaire des membres acceptés et membre lecture seule implémentés; invitation derrière deux flags; tests ciblés comptes/isolation/révocation : 5/33 assertions passées; invitation/codes et concurrence restent à vérifier | Deux comptes isolés; invitation/révocation/réutilisation code, retrait d’adhésion, compte suspendu, concurrence et audit vérifiés |
| 4. Support | Tickets authentifiés texte, centre client, file opérateur paginée/filtrée, permission dédiée et notification in-app au créateur après réponse opérateur | Web et mobile affichent les fils, permettent au client de répondre et ouvrent le ticket depuis l’avis; file opérateur filtrée/paginée; tests d’intégration non lancés | Isolement, contenu chiffré, idempotence, audit, notification et permissions vérifiés; limites visibles |
| 5. Catalogue, commandes et paiements | Offres réelles, panier, commande, échéances, KDV, paiements et rapprochement | Verinox commerce non développé; l'adaptateur Retail Chargily par tenant est maintenant câblé dans le dépôt, sans recette sandbox; décisions financières #10665 et checkout #10666 ouverts | Capacité et fenêtre du pilote, prix de l’année 2, devises, règles fiscales/contractuelles, accord de renouvellement et PSP validés; parcours sandbox de bout en bout |
| 6. Domaines | Recherche, disponibilité, enregistrement, transfert, renouvellement, DNS et titulaire | Non développé; provisionnement à traiter dans #10672 après validation de l’offre et du checkout | Registrar/API/sandbox et règles de titulaire connus; outbox, webhooks, reprises et sécurité vérifiés |
| 7. Hébergement et e-mail | Plans, activation, quotas, migration, boîtes, suspension et résiliation | Non développé; provisionnement à traiter dans #10672 après validation de l’offre et du checkout | Panel/hoster, API et règles d’exploitation connus; provisioning isolé et reprise testés |
| 8. VDS, sauvegardes et revendeurs | Compute, console éphémère, snapshots, pare-feu, backup/restauration, délégation | Non développé; provisionnement à traiter dans #10672 après validation de l’offre et du checkout | Hyperviseur, stockage backup, tarifs, limites, droits revendeur et procédures de restauration spécifiés |
| 9. Exploitation transverse | Notifications, SLA, incidents, légalité/KVKK, export/suppression, observabilité et migrations | Boîte in-app; préférences indépendantes e-mail/WhatsApp pour les réponses du support Verinox; vérification du téléphone par SMS; export Verinox limité; connecteurs SMTP et WhatsApp configurables par super-admin et tenants, secrets chiffrés/masqués/testés; WhatsApp pour employés et voyageurs consentants; autres verticales marketplace restent à raccorder; validation de livraison suivie dans #10667 | Livraison réelle des SMS, e-mails et WhatsApp, SLA et procédure d’incident à valider; consentements, rétention et export des futurs BC |
| 10. Vérifications | Tests API adversariaux, PostgreSQL/concurrence, web/accessibilité, migrations, builds web et Android/iOS des apps retenues | Les contrôles ciblés antérieurs et les garde-fous locaux des métriques d’architecture passent. Sur le SHA `6c35402174`, la CI distante a validé notamment build/lint web, garde d’hygiène, OpenAPI, CodeQL Backend et plusieurs contrôles d’architecture; les suites API, PHPStan, web marketing et autres contrôles restaient en cours à l’audit. Les suites complètes, l’accessibilité, les builds de distribution Android/iOS et la distribution restent à vérifier; aucun verdict global de phase n’est donné | Verdicts sur le même SHA; parcours e-mail, support, inscriptions mobiles, MFA opérateur et permissions vérifiés; builds de distribution des apps retenues; échecs corrigés et suites réellement exécutées |
| 11. Livraison | CI, secrets, sauvegarde/restauration, rollback et préparation de bascule | Différé après vérifications et décision utilisateur | Revue du SHA final, CI verte, rollback répétable; mise en production reste une autorisation distincte |

### Tranche en cours

Le parcours d’inscription et d’auto-création du compte client sont maintenant implémentés sans faire confiance à une adresse non vérifiée. Le flux d’inscription utilise un code de confirmation de huit chiffres, ne délivre pas de session avant la preuve de contrôle de l’e-mail, conserve un HMAC de l’adresse et un hash du code (noms chiffrés), limite les essais à cinq et les envois à cinq par heure avec un délai entre envois, utilise l’expéditeur Verinox dédié, et fixe `email_verified_at` uniquement après vérification. Une identité existante non vérifiée passe par le même code; son profil est conservé et ses sessions/récupérations antérieures sont révoquées. Le changement d’adresse exige la session, le mot de passe actuel, un code envoyé à la nouvelle adresse, cinq essais au maximum et un avis à l’ancienne adresse. Il ne stocke que le HMAC de la nouvelle adresse et le hash du code; la réussite invalide tous les jetons et demandes de récupération et force une nouvelle connexion. `VERINOX_CUSTOMER_REGISTRATION_ENABLED` et `VERINOX_EMAIL_CHANGE_ENABLED` sont fermés par défaut jusqu’à validation juridique et opérationnelle de l’expéditeur/worker e-mail. Ces flux et l’identité globale restent à valider par tests et livraison e-mail. Le propriétaire vérifié peut ouvrir un compte TRY et son adhésion `owner` de façon idempotente et auditée; aucune commande ni ressource n’est créée. Le flux est Verinox-spécifique; l’inscription publique générique n’a pas été modifiée.

### Dépendances externes à identifier avant les capacités commerciales

#### Catalogue public de référence

Le catalogue public reprend les offres affichées sur les pages produit Verinox relevées le 19 décembre 2026 : [web hosting](https://www.verinox.com.tr/hosting/web-hosting), [VDS](https://www.verinox.com.tr/sunucu/vds-sunucu), [e-mail professionnel](https://www.verinox.com.tr/e-posta/kurumsal-e-posta), [recherche de domaine](https://www.verinox.com.tr/domain-sorgulama) et [tarifs domaine](https://www.verinox.com.tr/domain/domain-fiyatlari). Les valeurs Hosting, VDS et e-mail sont centralisées dans `front/web/verinox-app/src/content/catalog.ts`; Web Maximum (₺129/mois), TR-VDS 7 (₺1.180/mois), TR-VDS 8 (₺1.875/mois) et Mail 50 (₺699/mois) sont ajoutés d’après les noms et prix publics observés, hors KDV, sans inventer leurs caractéristiques détaillées. Elles sont présentées comme offres de référence et portent une réserve de confirmation à l’achat; elles ne servent ni au calcul d’une commande, ni à l’émission d’une facture. Le crawler du site de référence a montré des valeurs domaine contradictoires entre pages et des promotions variables. C’est pourquoi la page domaine explique les catégories de frais sans publier un barème potentiellement faux.

La page de recherche de domaine accepte la saisie et rend explicitement l’absence de contrôle de disponibilité en direct. Les CTA des offres ouvrent le contact commercial, pas un panier fictif. Les étapes de commerce ne seront activées qu’avec tarifs autoritatifs (enregistrement, renouvellement et transfert), taxes, conditions contractuelles et canal de commande confirmés. Toute évolution des montants publics doit être synchronisée avec la grille tarifaire du fournisseur et datée.

Les phases 5 à 8 ne peuvent devenir achetables sans sources autoritatives : tarifs initiaux/renouvellements et KDV, contrats et remboursements, registrar, panel d’hébergement, mail, hyperviseur, stockage de sauvegardes, PSP/facturation et responsables d’exploitation. Le code peut préparer des ports et des états non achetables, mais ne doit inventer ni prix, ni fournisseur, ni faux état « actif ». Les identifiants sont configurés comme secrets hors du dépôt; aucun secret n’est demandé dans le chat.

Le contrat cible des modules commerciaux et fournisseurs est détaillé dans [Contrat d’intégration commerce Verinox](adr/VERINOX_COMMERCE_INTEGRATION_CONTRACT.md). Ce document rend explicites l’instantané immuable de prix, les sommes en unité mineure, l’outbox, les webhooks idempotents, le provisioning asynchrone et les preuves qui bloquent l’activation. Il ne constitue pas une implémentation des phases 5 à 8 : ces dernières restent bloquées tant que les décisions listées ne sont pas fournies et approuvées.

### Tranche en cours après les fondations client

Les surfaces publiques utilisent maintenant les URL produit historiques utiles, un catalogue de référence daté et une recherche domaine qui annonce clairement que la disponibilité réelle n’est pas encore connectée. Le support opérateur consomme les métadonnées de pagination de l’API et expose un filtre par état. Le propriétaire d’un compte peut inviter un membre lecture seule par code vérifié, voir les membres/demandes en attente, annuler une demande et retirer l’accès d’un membre accepté; le transfert du propriétaire reste désactivé faute de contrat validé. Les deux feature flags d’invitation restent fermés tant que l’e-mail n’est pas prêt. Le portail offre aussi un export JSON Verinox limité, en instantané repeatable-read, privé, audité sans contenu et décrit avec ses exclusions. La matrice [VERINOX_CAPABILITY_MATRIX.md](VERINOX_CAPABILITY_MATRIX.md) recense les espaces, propriétaires d’autorité, invariants et décisions encore nécessaires. Les prochaines tranches poursuivent les capacités locales de conformité et d’exploitation sans présenter comme actif un service qui n’a pas été provisionné. Le checkout, les paiements, les domaines et le provisioning restent des travaux de code, bloqués à l’activation réelle par les contrats et décisions fournisseur listés ci-dessus. Après la dernière tranche développable, seulement, les tests et builds demandés seront lancés sur le même SHA.

Les apps mobiles Verinox sont séparées des identités Leopardo : `front/mobile_apps/verinox_customer` utilise la session client `user_api` pour l’inscription vérifiée, les espaces, les notifications, les préférences de canal et les conversations de support; une réponse du support ouvre le fil concerné et peut recevoir une réponse client idempotente. Les membres d’équipe voient la limite de leur rôle et n’appellent pas les routes de support réservées au propriétaire. `front/mobile_apps/verinox_admin` utilise la session super-admin avec MFA pour l’annuaire et la file de support. Les permissions et les audits restent imposés par l’API. La CI analyse ces deux apps et construit leurs APK de débogage; elles ne simulent aucun service commercial. La distribution Firebase/store attend des projets, identifiants et secrets propres à Verinox.

L’app mobile client a été répartie entre `app/`, l’état partagé dans `core/` et des écrans par fonction sous `features/` (authentification, accueil, support, profil et notifications); `main.dart` ne conserve que le démarrage. `flutter analyze --no-pub` et `flutter test --no-pub` passent après ce déplacement; le test widget couvre uniquement la définition de la racine de l’application. Ce travail clarifie les frontières de code sans ajouter de capacités de commande ou de gestion des services.

L’app mobile admin est maintenant organisée de la même manière : démarrage minimal, shell dans `app/`, état et composants réutilisables dans `core/`, écrans d’authentification, d’annuaire, de support et de profil sous `features/`. Une réponse opérateur réutilise sa clé d’idempotence lors d’un nouvel essai avec le même texte et en génère une autre si le texte change. `flutter analyze --no-pub` et `flutter test --no-pub` passent après ces changements.

Le connecteur WhatsApp Business peut être configuré dans les espaces super-admin et tenant. Les secrets sont chiffrés en base et masqués en lecture; l’activation demande une vérification Meta réussie dans les dernières 24 heures, et toute modification remet le connecteur en brouillon. Le numéro et le modèle Utility approuvé avec exactement deux paramètres texte (titre et message) restent propres à chaque espace. Le SMTP transactionnel partage ce catalogue : TLS, DNS public et test d’authentification réussi sont requis avant activation. Les notifications d’employés et les messages voyageur consentants utilisent les connecteurs du tenant; les autres verticales marketplace restent à raccorder. Pour le client Verinox, le consentement WhatsApp est distinct de l’e-mail, désactivé par défaut et accepté seulement avec un numéro personnel vérifié par SMS et un connecteur plateforme actif. Un changement de numéro retire le consentement lié à l’ancien destinataire. L’écran de préférences existe sur web et mobile; le message reste générique et se limite aux réponses du support. La livraison par les fournisseurs réels reste à valider.

Le checkout public Retail peut maintenant résoudre la clé API Chargily du profil actif du vendeur; le webhook HMAC utilise cette même clé et le mode simulé est refusé en production. Ce parcours ne couvre pas le paiement des abonnements Verinox ni les autres verticales, et aucun essai sandbox réel n'a encore été exécuté. L'API Pay v2 consultée n'expose pas de remboursement automatisé : le système refuse de marquer un paiement remboursé pour Chargily; un remboursement doit être traité dans le tableau de bord Chargily, puis enregistré dans Verinox/Leopardo par un parcours manuel restant à construire.

Le connecteur SMTP tenant est ajouté pour les notifications d’employés et, sur la verticale voyage, les e-mails transactionnels aux clients consentants : transport TLS authentifié, relais joignable sur DNS public uniquement, adresse d’expédition déclarée et secrets chiffrés. Un test de connexion sans envoi de message doit réussir dans les dernières 24 heures avant activation; toute modification invalide ce test et remet la connexion en brouillon. En l’absence de connecteur actif, le transport e-mail plateforme garde son comportement. Les réponses aux demandes de support Verinox peuvent également utiliser le SMTP plateforme pour les clients dont l’adresse est vérifiée; les e-mails d’inscription et de récupération de compte restent sur la configuration applicative globale. Les autres verticales marketplace ne sont pas encore raccordées. Les préférences WhatsApp du client Verinox sont implémentées, mais l’envoi dépend du SMS de vérification et du connecteur Meta actif.

La verticale voyage peut également adresser les notifications de réservation par WhatsApp via le connecteur actif du tenant, uniquement si le registre de consentement comporte un opt-in WhatsApp non révoqué pour le numéro du voyageur. Les messages utilisent le modèle Utility configuré, sans contenu financier, et le journal de livraison distingue succès, échec et absence de configuration. Les parcours d’autres verticales marketplace ne sont pas encore raccordés à ce canal.
Le poste local peut maintenant lancer les trois surfaces Verinox avec `npm run dev:verinox` depuis `front/web` : vitrine `http://localhost:3020`, console client `http://localhost:3021`, console opérateur `http://localhost:3022`. Le lanceur pointe par défaut vers l’API Docker locale, reste lié à `127.0.0.1` et conserve fermés le contact, les invitations et le changement d’adresse e-mail. Vérification du 19 décembre : page publique, recherche de domaine et pages de connexion client/opérateur répondent toutes en HTTP 200; les deux racines privées redirigent vers leur connexion.

Le 24 décembre, `npm ci` a installé les dépendances web (678 paquets, zéro vulnérabilité signalée). `npm run dev:verinox` démarre les trois surfaces : la vitrine répond en HTTP 200 et les consoles redirigent vers `/giris` (HTTP 200). Le conteneur `leopardo-api` est déclaré sain par un contrôle qui vérifie seulement l’ouverture du port 8000; la requête HTTP `/up` expire sans réponse. La vérification locale de l’API et des parcours connectés reste donc bloquée.

Le contrôle du site de référence le 19 décembre a aussi relevé des URL publiques pour les variantes Windows, revendeur, colocation, SSL, procédures et transfert de domaines. Les redirections permanentes ont été complétées vers la rubrique équivalente ou les coordonnées Verinox lorsque le produit n’a pas encore de fiche raccordée. `/panel` et `/panel/giris` mènent à la console client indépendante. Le smoke public couvre maintenant les routes profondes observées : `/panel/hizmetler[/:id]`, `/panel/faturalar[/:invoice]`, `/panel/resmi-faturalar`, `/panel/hesap-hareketleri`, `/panel/kartlarim`, `/panel/fiyat-teklifleri`, `/panel/alan-adlari[/:domain]`, `/panel/bakiye`, `/panel/bildirimler`, `/panel/destek[/yeni|/:ticket]`, `/panel/yorumlar`, `/panel/yorum-odul`, `/panel/carkifelek` et `/panel/alan-adi-pazari`. Il vérifie aussi le filtrage des paramètres de requête et la conservation d’un identifiant de service valide pour une demande de support. Le smoke de la console valide le retour local sûr, l’exigence de session et les routes inconnues; les notifications rejoignent la boîte existante et les fonctions sans écran client affichent explicitement leur indisponibilité. Cela couvre la compatibilité de navigation, pas la parité des commandes, paiements, domaines ou services : aucune action d’achat n’a été observée ni activée. Le smoke des deux origines avec une session client réelle attend encore DNS, accès de recette et fenêtre de bascule; aucun déploiement n’a été lancé.

### Vérifications web supplémentaires — 21 décembre 2026

Les huit vitrines métiers (restaurant, retail, hôtellerie, entreprises, voyage, pharmacie, mobilité et carrières) passent leur build de production avec les URL canoniques définies par la CI; leurs huit smoke tests valident le manifeste et le refus des routes des autres identités. Les trois surfaces Verinox passent également leurs smoke tests d’origine, d’authentification et de non-indexation. Le web principal compile 158 routes et `/business` ainsi que `/decouvrir` répondent HTTP 200 en smoke. Ce build local a utilisé `https://example.invalid` uniquement pour éviter d’inventer une URL de marque; il ne constitue pas un artefact à déployer.

Les fontes Inter, Fraunces, Manrope et Space Grotesk sont maintenant auto-hébergées dans les frontends qui les utilisent, avec licences OFL versionnées. Le build n’a plus besoin de joindre Google Fonts. Le dashboard principal passe lint, TypeScript et un build webpack de 141 routes; Turbopack a échoué localement à la création d’un processus sous Windows/Node 26, sans empêcher webpack de terminer. Sa CI transmet maintenant `vars.NEXT_PUBLIC_SITE_URL` comme le web principal; l’exécution distante sous Node 20 reste nécessaire pour fermer ce contrôle.

### Vérifications Android locales — 21 décembre 2026

Le poste Windows utilise Temurin JDK 17.0.21.1+2, Flutter 3.50.2 et Android SDK Platform 37.0. Les Build Tools 37.0.0, platform-tools 37.0.3, NDK 28.2.13676358 et CMake 3.22.1 sont installés; Gradle a aussi installé Platform 34/35/36 et Build Tools 36 pour les dépendances natives. La licence Android requise par ces paquets a été acceptée après autorisation; les autres licences de paquets non nécessaires restent non acceptées. Le script partagé de session est documenté dans [VERINOX_ANDROID_WINDOWS.md](../development/VERINOX_ANDROID_WINDOWS.md).

Les APK debug client et admin ont été construits et leurs identifiants, minSdk 26 et targetSdk 36 vérifiés. Le client pèse 203 233 510 octets et l’admin 128 125 464 octets. L’APK admin reste multi-ABI même avec le paramètre Flutter `--target-platform android-arm64`; les fichiers sont des sorties locales ignorées par Git et ne sont pas des builds de distribution. Il n’y avait pas de téléphone/émulateur Android disponible; `flutter doctor` n’a pas pu lancer ADB, donc le test sur appareil n’est pas couvert.

Les deux apps lisent la signature release dans quatre variables d’environnement (`VERINOX_ANDROID_KEYSTORE_PATH`, `VERINOX_ANDROID_KEYSTORE_PASSWORD`, `VERINOX_ANDROID_KEY_ALIAS`, `VERINOX_ANDROID_KEY_PASSWORD`). Sans keystore, `:app:verifyReleaseSigning` échoue avant la production d’un paquet release et aucune clé debug n’est utilisée. La tâche a été vérifiée en échec attendu sans credentials. Un workflow manuel séparé construit les AAB client et admin, vérifie leur signature et dépose les artefacts avec leur SHA-256; il ne publie rien. Son exécution reste bloquée jusqu’à la configuration des quatre secrets Verinox, documentés dans [CI_CD_SECRETS.md](../CI_CD_SECRETS.md). Gradle 9.5/AGP 9.3.1 avertit aussi de l’usage obsolète du plugin Kotlin Android et d’API de variantes; il faudra migrer avant AGP 10.

La compilation iOS exige un poste macOS; la CI distante n’a pas encore vérifié ces nouveaux builds. Les tests sur appareil, les builds signés Android, la distribution Firebase/Play et l’audit d’accessibilité restent ouverts.
### Règle de suivi

Mettre à jour le statut et les critères de cette feuille à chaque tranche. Avant de quitter « développement », inventorier les écarts entre architecture cible et code et traiter les fonctionnalités locales terminables. Après développement seulement, exécuter les critères de la phase 10, corriger, puis re-mesurer le SHA final. La phase 11 reste en dernier et le déploiement reste différé tant qu’il n’est pas explicitement demandé.
