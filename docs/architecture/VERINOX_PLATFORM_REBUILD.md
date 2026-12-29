# Refonte complète de Verinox

> Statut au 16 décembre 2026 : les trois applications web Verinox sont séparées (vitrine publique, console client et console opérateur) et leurs compilations, TypeScript et lint passent localement. Deux apps Flutter distinctes (client et opérations) sont ajoutées avec sessions protégées, MFA côté opérateur et intégration CI; leurs analyses locales passent, tandis que la compilation APK de CI reste à confirmer. La vitrine expose les pages de services, l’index et les articles du blog, l’aide, les annonces, les pages d’entreprise et un formulaire BFF server-to-server avec clé de rejeu; le formulaire reste fermé par défaut via `VERINOX_CONTACT_FORM_ENABLED`. Les anciennes familles de routes ont des redirections canoniques. Le portail client comprend une identité Verinox distincte des employés, l’inscription et le changement d’adresse vérifiés (flags fermés), récupération de mot de passe, profil limité, changement de mot de passe et révocation des sessions via cookie HttpOnly; les comptes et invitations de membres sont limités et vérifiés côté API. La console opérateur contient l’annuaire, les actions de compte MFA et la file de support paginée. Le support chiffre les messages au repos, audite les changements et notifie in-app le créateur après une réponse opérateur; une réponse déclenche aussi un e-mail générique chiffré en file pour une adresse vérifiée. La livraison réelle des e-mails et les tests d’intégration/concurrence n’ont pas été validés. Il manque encore le checkout Verinox, les paiements/rapprochements propres au commerce Verinox, les ressources provisionnées, les adaptateurs fournisseur, la facturation officielle et les pièces jointes de support. L’isolation PostgreSQL doit être mesurée. Aucun déploiement/bascule production n’est autorisé par cette tranche.

Le suivi exécutable, l’état de chaque phase, ses critères de sortie et ses dépendances figurent dans le plan de développement intégré ci-dessous.

Une réponse opérateur sur un ticket Verinox émet, après commit, une notification in-app générique et dédupliquée vers son créateur via le contrat partagé. La boîte du portail la liste, permet de marquer une notification comme lue et ouvre le ticket après nouvelle vérification de compte et d’adhésion. La notification ne contient ni sujet ni texte du ticket. La livraison e-mail reste à intégrer.

Le changement d’adresse e-mail du portail est développé derrière `VERINOX_EMAIL_CHANGE_ENABLED=false` : mot de passe actuel, code à huit chiffres envoyé à la nouvelle adresse, HMAC de l’adresse en attente, tentatives/envois limités, avis à l’ancienne adresse et révocation de toutes les sessions et récupérations après validation. Il attend un expéditeur Verinox et un worker de file opérationnels; tests d’intégration non exécutés.

Le [contrat d’intégration commerce Verinox](adr/VERINOX_COMMERCE_INTEGRATION_CONTRACT.md) précise la frontière entre commandes, paiements (BC-38), facturation (BC-21) et provisioning fournisseur. Il est une cible d’architecture, pas un parcours de paiement livré.

## Décision

Traiter **Verinox comme une solution produit** de Leopardo composée de plusieurs bounded contexts. Ce n’est pas un BC unique : l’achat, le cycle de vie des domaines, le provisioning d’hébergement/VDS et le support ont des règles et des privilèges différents.

Commencer en **monolithe modulaire** avec l’API Laravel existante. Garder les frontières de données et de code strictes; ne créer des microservices que si une exigence mesurée de charge, d’isolation ou de disponibilité le justifie. Toute mise en production reste une étape séparée.

## Périmètre

- Vitrine turque, pages produits, prix, comparatifs, blog, campagnes, aide, formulaires, pages juridiques, SEO et redirections.
- Recherche, enregistrement, transfert, renouvellement et DNS de domaines.
- Hébergement mutualisé Linux/WordPress, e-mail professionnel et migration assistée de sites, bases et boîtes mail.
- VDS/VPS : création, console, snapshots, pare-feu, réinstallation et cycle de vie.
- Sauvegardes gérées : planification, rétention, intégrité, restauration granulaire de fichiers/bases/e-mails et sauvegardes VDS.
- Vente revendeur : comptes délégués, périmètre des sous-clients, offres revendeur et gestion WHM; commissions/white-label seulement après validation des règles commerciales.
- Comptes client, panier, commande, paiement, facturation, renouvellement, support avec code de vérification client, notifications et administration opérateur.
- Contrats, consentements, confidentialité/KVKK, taxes, remboursement et fermeture de compte.

Les offres signalées « Yakında » restent non achetables jusqu’à vérification d’un fournisseur, d’un parcours et d’un responsable. Une offre ne doit pas paraître disponible si elle ne peut pas être provisionnée.

## Bounded contexts planifiés

| Code | Propriétaire métier | Comprend | Exclut |
| --- | --- | --- | --- |
| BC-45 VERINOX_COMMERCE | Vente et commandes | Offres Verinox, panier, commande, instantané des prix/conditions, coupons, checkout et orchestration du fulfillment | Ledger de paiement, facture officielle, état des ressources |
| BC-46 DOMAIN_SERVICES | Cycle de vie domaines | Disponibilité par extension, enregistrement, transfert/EPP, titulaire, renouvellement, verrou, DNS, état registrar | Panier, paiement, compte d’hébergement |
| BC-47 HOSTING_SERVICES | Hébergement mutualisé | Comptes, plans, quotas, suspension/réactivation, changements d’offre, sites et boîtes e-mail | Accès root et VDS |
| BC-48 COMPUTE_SERVICES | VDS/VPS | Instance, taille, image, démarrage/arrêt, réinstallation, snapshots instantanés, pare-feu, jeton console éphémère | Secrets hyperviseur côté navigateur, backup long-terme, facturation |
| BC-49 CUSTOMER_SUPPORT | Support client | Tickets, files, SLA, vérification client par PIN, pièces jointes protégées, base d’aide, migration assistée, escalade, lien vers statut d’incident | Inbox personnelle, opérations serveur |
| BC-50 BACKUP_SERVICES | Sauvegarde/restauration | Politiques, planification, rétention, inventaire, vérification d’intégrité et demandes de restauration de fichiers, bases, mails et sauvegardes gérées | Snapshot court terme détenu par Compute, sauvegarde des données de facturation |
| BC-51 RESELLER_CHANNEL | Revendeurs | Comptes revendeur, délégation des sous-clients, offres en gros, droits, commandes liées et limites de revente | Ledger/commissions sans règles validées, identité centrale |

La solution réutilisera les contrats Identity (BC-03), Tenant (02), CRM (11), Comms (13), Integration (14), Documents (20), Billing (21), Catalog (28) et Payments (38) **après vérification de leur couverture**. Le BC Catalog décrit un catalogue B2B et des demandes de devis; Billing décrit surtout l’activation/facturation de plateforme. Ne pas supposer qu’ils couvrent un checkout Verinox, des factures turques et les paiements d’hébergement. Réutiliser leurs interfaces si elles couvrent le besoin; sinon ajouter une capacité ou un contrat explicite, sans lire/écrire directement leurs tables.

Les dépendances effectives seront déclarées dans bounded-context-dependencies.json quand les interfaces sont implémentées. Les nouveaux BC sont marqués planifiés, pas encore fonctionnels. Les affiliés restent différés tant que leur parcours commercial n’est pas confirmé.

## Inventaire initial des URL

Inventaire établi le 13 décembre 2026 : `robots.txt` et `sitemap.xml` de production ont répondu HTTP 200 par accès direct; le sitemap déclarait 100 URLs. Le tableau ci-dessous reste un échantillon des parcours principaux, pas l’inventaire détaillé de chaque entrée. Le sitemap est un instantané qui peut changer; avant bascule, comparer une nouvelle extraction avec toutes les anciennes routes, canonical, hreflang, trafic et backlinks.

| Parcours | URL observée |
| --- | --- |
| Accueil / offres | https://www.verinox.com.tr/ |
| Recherche domaines | https://www.verinox.com.tr/domain-sorgulama |
| Prix domaines | https://www.verinox.com.tr/domain/domain-fiyatlari |
| Whois | https://www.verinox.com.tr/domain/whois-sorgulama |
| DNS | https://www.verinox.com.tr/domain/dns-yonetimi |
| Hébergement mutualisé | https://www.verinox.com.tr/hosting/web-hosting |
| VDS | https://www.verinox.com.tr/sunucu/vds-sunucu |
| Serveur géré | https://www.verinox.com.tr/sunucu/yonetilen-sunucu |
| E-mail professionnel | https://www.verinox.com.tr/e-posta/kurumsal-e-posta |
| Mail hosting | https://www.verinox.com.tr/e-posta/mail-hosting |
| Aide / demande support | https://www.verinox.com.tr/bilgi-bankasi/destek-talebi-acma |
| Connexion client | https://www.verinox.com.tr/panel/giris |

Les routes domaines, hosting, serveurs et e-mail non conservées en page dédiée redirigent vers leurs pages canoniques; `/panel/giris` pointe vers `https://panel.verinox.com.tr/giris`. Les 100 chemins du snapshot sitemap ont maintenant une route éditoriale/institutionnelle ou un mapping service. Blog, auteur, aide, annonces et pages d’entreprise sont conservés directement; la notice de maintenance historique est archivée et exclue du sitemap. Le smoke HTTP préparé vérifie les routes et redirections représentatives; il sera exécuté après la fin du développement conformément à l’ordre de travail demandé. Le crawl doit être refait au moment de la bascule, car le sitemap et les backlinks peuvent évoluer.

Le site expose recherche/achat de domaines, DNS, renouvellement, transfert EPP, hébergement/VDS, e-mail, support, connaissances et services gérés. Les prix de vitrine et règles de renouvellement changent : l’application doit les lire depuis leur source métier, sans les coder en dur. [Domaines](https://www.verinox.com.tr/domain-sorgulama), [hébergement](https://www.verinox.com.tr/hosting/web-hosting), [VDS](https://www.verinox.com.tr/sunucu/vds-sunucu), [support](https://www.verinox.com.tr/bilgi-bankasi/destek-talebi-acma).

## Architecture applicative

~~~mermaid
flowchart LR
  U[Client / opérateur] --> W[front/web/verinox-app (Next.js)]
  U --> P[front/web/verinox-console-app (Next.js)]
  U --> M[front/web/verinox-admin-app (Next.js)]
  W --> A[API Laravel 12]
  P --> A
  M --> A
  A --> O[Commerce]
  A --> D[Domaines]
  A --> H[Hébergement]
  A --> C[VDS / Compute]
  A --> S[Support]
  O --> X[BC partagés via contrats]
  D --> Q[Outbox + files de travaux]
  H --> Q
  C --> Q
  Q --> Z[Plan de contrôle isolé : commandes typées]
  Z --> R[Adaptateur registrar]
  Z --> L[Adaptateur hosting / mail]
  Z --> V[Adaptateur hyperviseur]
  Z --> B[Adaptateurs backup]
  A --> DB[(PostgreSQL)]
  Q --> Redis[(Redis / workers)]
  S --> F[Stockage privé des pièces jointes]
~~~

### Frontends

- Garder front/web (Next.js 16, React 19, TypeScript) pour Leopardo et ses verticales. Le déploiement est rattaché à leopardo-rh.com; ne pas y servir la marque ou les sessions Verinox.
- Créer `front/web/verinox-app`, workspace Next.js indépendant pour www.verinox.com.tr, aligné sur les applications autonomes déjà présentes dans Leopardo : rendu serveur, SEO, métadonnées canoniques, contenu turc, sitemap XML, robots.txt, données structurées, package/lockfile, CI et livraison propres. Seules les pages publiques approuvées sont dans le sitemap; espace client, checkout et données de compte sont `noindex`.
- Créer `front/web/verinox-console-app`, application Next.js indépendante pour panel.verinox.com.tr, et `front/web/verinox-admin-app` pour l’administration opérateur. Ils suivent le modèle des applications autonomes déjà présentes sous `front/web`. Ils peuvent partager des composants visuels, mais gardent origines, audiences, rôles, sessions, cookies, CSP et politiques de déploiement distincts. L’admin utilise MFA et des permissions opérateur; le portail client ne reçoit aucun privilège d’administration. Isoler les origines protège aussi les actions VDS.
- Locale initiale tr-TR. Servir prix et devise depuis le backend, avec durée, prix initial, prix de renouvellement et KDV distingués. Ajouter des traductions avec catalogues traduits et vérifiés.

### Identité client et rattachement au tenant

Le terme « tenant » doit garder le sens de Leopardo : une organisation isolée par le BC-02, avec ses membres et politiques d’accès. Il ne faut pas transformer automatiquement chaque client Verinox en tenant de plateforme. Le modèle proposé sépare : (1) l’identité de connexion; (2) le compte client Verinox et ses éventuels utilisateurs délégués; (3) l’organisation Leopardo/tenant qui porte le contexte métier; (4) les ressources achetées, chacune avec son propriétaire et son périmètre. Le mapping exact compte client ↔ tenant doit être arrêté avant migration et migrations de schéma.

Pour chaque requête du portail, l’API déduit l’identité de la session vérifiée, charge les adhésions/permissions et sélectionne un compte client actif autorisé côté serveur. Un `tenant_id`, `customer_id`, identifiant de ressource ou rôle fourni par le navigateur ne constitue jamais une preuve. Les workers reprennent le même contexte d’autorisation depuis un message signé/idempotent et revalident le propriétaire avant toute mutation. Les domaines personnalisés, si nécessaires, sont une résolution d’hôte vérifiée et non un mécanisme d’authentification.

### Parcours d’identité client déjà développés

- Le portail conserve le jeton d’accès API exclusivement dans un cookie host-only `HttpOnly`, `SameSite=Strict`; le navigateur ne reçoit jamais le bearer. Les mutations BFF exigent l’origine exacte du portail et les réponses de compte sont `no-store`.
- Le profil permet seulement prénom, nom et langue; l’e-mail reste immuable dans l’interface tant qu’un parcours vérifié de changement d’adresse n’existe pas.
- Les changements de profil et de statuts personnels sont verrouillés par ligne et auditent les noms de champs modifiés, sans dupliquer les noms, le téléphone ni les autres valeurs dans les journaux.
- Le changement de mot de passe requiert le mot de passe courant, applique la politique commune (12 caractères minimum, chiffre, liste de mots de passe interdits) et révoque les sessions existantes. Le BFF retire alors son cookie et demande une nouvelle connexion.
- La récupération du mot de passe des utilisateurs publics Verinox est séparée de celle des employés tenant. `POST /api/v1/user/password/forgot` répond de façon anti-énumération; le token aléatoire n’est stocké qu’en SHA-256 avec l’identifiant utilisateur (aucune adresse e-mail copiée dans la table), expire après 60 minutes et remplace les demandes antérieures. La commande `verinox:purge-expired-password-reset-tokens` nettoie les hashes expirés chaque jour. `VERINOX_CONSOLE_URL` détermine l’origine du lien e-mail.
- Le token ne figure dans aucune URL : l’e-mail ouvre le formulaire sans secret, puis le client saisit l’adresse et le code séparément. Il n’est donc transmis ni dans une requête de navigation, ni dans l’historique, un Referer ou une redirection de suivi d’e-mail. `POST /api/v1/user/password/reset` consomme atomiquement le token à usage unique, applique la même politique et révoque tous les jetons d’accès et demandes de récupération restantes.
- La révocation « tous les appareils » appelle le contrat public existant `POST /api/v1/user/logout-all`; le portail retire aussi son cookie local.
- Après inscription vérifiée, un client crée son compte Verinox dans le portail. `POST /api/v1/verinox/customer-accounts` dérive le propriétaire de la session, verrouille et revalide l’identité active/vérifiée, puis crée compte, adhésion `owner` et audit dans une transaction idempotente. L’opération ouvre un espace de compte uniquement : aucun achat ni service n’est provisionné.
- L’e-mail de récupération utilise la file `emails` et marque le job `ShouldBeEncrypted` pour que le code en clair ne soit pas exposé dans le payload de queue. `VERINOX_CONSOLE_URL`, `VERINOX_MAIL_FROM_ADDRESS`, le transport mail, la clé Laravel et un worker actif de cette file sont requis; sans adresse expéditeur Verinox valide, le code n’envoie pas depuis l’identité générique Leopardo. L’existence du code et d’une URL ne prouve pas la livraison de l’e-mail; la mesure sera faite dans la phase de tests demandée après l’achèvement du développement.
- La console opérateur peut créer un compte et lui rattacher un propriétaire qui possède déjà une identité Verinox active et une adresse e-mail vérifiée. Cette commande est distincte de `view`: `verinox.accounts.manage`, MFA fraîche, `Idempotency-Key`, transaction unique et audit sont obligatoires. Le compte est créé en TRY et le premier rôle est explicitement `owner`. Aucune création d’identité ou invitation n’est implicite; l’adresse saisie doit correspondre exactement à l’adresse vérifiée d’une identité existante et active.
- Le même droit `manage` permet la suspension/réactivation motivée. Une mise à jour verrouille la ligne du compte, autorise uniquement `active`/`suspended` (contrainte PostgreSQL), et écrit statut et audit dans une transaction. Les mutations BFF imposent l’origine exacte et une clé d’idempotence; le portail client masque un compte suspendu comme un compte inconnu/non-membre. Une opération rejouée sur l’état déjà demandé est sans effet et ne crée pas un second événement de transition.
- Les tickets Verinox résident dans des tables séparées des tickets entreprise Leopardo et portent un `customer_account_id`. Le portail ne les expose qu’à un propriétaire avec adhésion active; l’API répète ce contrôle pour liste, détail et chaque mutation, verrouille le compte et l’adhésion avant les écritures et répond 404 aux références hors périmètre. Les réponses opérateur exigent MFA et `verinox.support.manage`, une file dédiée au rôle Support, un motif pour triage et des clés d’idempotence pour les messages/triages. Sujet et corps des messages sont chiffrés avec la clé Laravel; replay et audit ne stockent pas leur texte en clair et l’ID de l’utilisateur public n’est pas versé dans la colonne `user_id` (réservée à l’audit employé). Après commit, une adresse vérifiée reçoit une notification e-mail générique, chiffrée dans la file `emails`, qui renvoie vers le portail sans copier le contenu du ticket. Le transport et le worker réel restent à valider. Les pièces jointes, messages invités par PIN et automatisation SLA ne sont pas implémentés.

### API, données et intégrations

- Laravel 12/PHP 8.4 : module par BC, organisé en Domain, Application, Infrastructure et Interfaces. Les contrôleurs délèguent aux cas d’usage.
- PostgreSQL : tables possédées par un BC et contraintes en base. Chaque ressource est limitée par tenant et compte client; un customer_id fourni par le navigateur n’est jamais une autorisation.
- Redis et workers pour provisioning, webhooks, renouvellements et notifications. Laravel Horizon peut superviser les workers, il ne remplace pas la queue. RabbitMQ n’est ajouté que si des mesures imposent un broker durable multi-consommateur ou des livraisons indépendantes. Les opérations longues ne bloquent pas une requête HTTP.
- Outbox transactionnelle pour les intentions de provisioning; inbox et clés idempotentes pour webhooks, retries et doubles clics.
- Adaptateurs fournisseurs derrière des ports : registrar, panel hébergement, e-mail, hyperviseur, paiement, stockage et statut. Délais, reprises contrôlées, limites, logs expurgés, reprise manuelle. Identifier les systèmes et API existants avant de choisir les adaptateurs concrets.
- Commerce conserve l’instantané de commande en unités monétaires mineures entières et devise, jamais en flottants. BC-38 Paiements possède déjà wallets et ledger en partie double : valider le contrat avant toute nouvelle implémentation. BC-21 Billing couvre plans et facturation de plateforme; vérifier son adéquation aux factures/renouvellements Verinox. Le BC financier approprié détient ledger, factures, taxes et échéances; pas de comptabilité parallèle.

## Évaluation de l’analyse de ton ami

### Idées intégrées

- Vitrine, portail client et administration sont des applications Next.js distinctes, avec sessions et origines séparées.
- Backups/restaurations et revendeurs deviennent des BC planifiés, car ils ajoutent des états, autorisations et parcours métier propres.
- Le contrôle d’infrastructure est une frontière de confiance : commandes typées, outbox, idempotence, compte fournisseur limité, réseau isolé, audit et réconciliation. Un worker Laravel isolé suffit d’abord; le contrat garde l’option d’extraction Go.
- Réécrire les applications ne supprime pas la nécessité de préserver les comptes, domaines, commandes, factures et historiques légaux : l’import doit être répétable, réconcilié et réversible.
- Offre Verinox cadrée dans #10665 : douze mois de licence SaaS offerts une seule fois par entité juridique, à compter de l’activation initiale; puis renouvellement annuel à partir du treizième mois uniquement sur choix explicite du client. Il n’y a pas de conversion payante automatique ni de formule « à vie » pour le SaaS hébergé. Le checkout reste fermé tant que prix, vendeur, devises, taxes, facturation, remboursements et rapprochement ne sont pas validés. Les domaines, hébergements, licences fournisseurs et ressources de calcul gardent leurs frais et échéances propres.
- Pas d’option « lifetime » pour les domaines, l’hébergement, les e-mails ou les VDS : leurs coûts et engagements restent récurrents. Une licence perpétuelle d’un logiciel autonome ne pourra être envisagée qu’après mesure des coûts de support, maintenance et sécurité; aucun montant n’est fixé avant validation financière.
- Le super-administrateur configure les canaux globaux de paiement et de notification dans l’administration web et mobile. Chaque compte client renseigne séparément son moyen de versement et ses préférences de notification. Les identifiants sont chiffrés et restent côté API; les connecteurs de plateforme sont séparés des connecteurs tenant Leopardo.

### Idées conditionnelles, pas des choix décidés

- Proxmox, cPanel/WHM, PowerDNS, Cloudflare, stockage S3-compatible, Terraform/Ansible et Prometheus/Grafana/Loki/Sentry sont des candidats à vérifier avec contrats, API, licences, datacenters, coûts et compétences. Commencer avec des ports/adaptateurs.
- Go est justifié si isolation, parallélisme ou SDK fournisseur le demandent; il n’est pas requis pour le premier worker.
- RabbitMQ reste conditionnel; les files Redis et l’outbox existants donnent un premier chemin.
- Flutter, API partenaire publique, portail développeur et affiliation restent ultérieurs à la stabilisation des contrats web/API et à la validation du besoin.
- Kubernetes et multi-datacenter attendent des objectifs de disponibilité, reprise, capacité et budget mesurés.

### Ajustements à sa liste de modules

Sa liste de modules est une bonne carte de sujets, pas une raison de créer vingt BC supplémentaires. Leopardo en a déjà 44. Identity, Tenant, Integration, Documents, Notifications, Billing et Paiements ont des propriétaires; ne pas dupliquer Customer, Organization, Wallet, Payments et audit. Vérifier les contrats avant réutilisation.

Pricing peut commencer dans Verinox Commerce avec des devis versionnés; le séparer si tarification multi-marché, récurrences et usage deviennent un domaine autonome. Networking/IP reste avec Compute jusqu’à vente indépendante. Un stockage objet partagé n’est pas le même sujet qu’un backup : sauvegardes d’infrastructure ont rétention, chiffrement, copie indépendante et exercices de restauration.

Pour les montants, utiliser des unités monétaires mineures entières et la devise, jamais des flottants. Intégrer un fournisseur de facturation électronique turc et faire valider KDV/e-Fatura/e-Arşiv par les responsables comptables/juridiques; ce n’est pas un simple tax_rate.

## Sécurité obligatoire

1. **Isolation** : tenant + compte client + Policy sur chaque endpoint, requête, job, export, fichier et canal temps réel. Tester les accès entre deux comptes et deux tenants.
2. **Authentification** : MFA opérateur et pour actions VDS sensibles; révocation de session et réauthentification pour réinstallation, suppression, récupération EPP et transfert du titulaire.
3. **Opérations privilégiées** : droits lecture/commande/administration distincts, quotas vérifiés côté serveur, rate limiting, confirmation et audit immuable des actions destructrices.
4. **Secrets et plan de contrôle** : aucun secret registrar/panel/hyperviseur dans le navigateur ni dans l’API exposée. L’API commerciale ne contacte pas directement le réseau de gestion des hyperviseurs : elle publie des commandes typées, signées ou authentifiées par service, limitées par liste d’autorisation, tenant, ressource, quota et durée; un worker isolé les valide et appelle les adaptateurs avec comptes de service minimaux. Jetons console courts et révocables, coffre de secrets et rotation; commandes et réponses auditées sans secrets.
5. **Paiements** : saisie carte chez le prestataire PCI; ne jamais stocker PAN/CVV. Vérifier signature, horodatage, montant, devise et commande des webhooks.
6. **Données personnelles** : minimisation, chiffrement des identifiants nationaux/fiscaux, logs expurgés, rétention/suppression documentées, accès journalisé et exigences KVKK validées.
7. **Fichiers** : stockage privé, contrôle d’accès au téléchargement, antivirus, limites de type/taille et liens signés courts.

## Commande et provisioning

1. Le backend calcule le prix depuis l’offre, la durée et la remise; jamais depuis un montant client.
2. Commerce enregistre commande, instantané de prix, version des conditions et clé idempotente avant paiement.
3. Webhook signé : une unique transition vers paid et une intention de fulfillment.
4. Le BC du service vérifie propriétaire et quota, puis publie une commande typée sur le plan de contrôle restreint; celui-ci contacte le fournisseur avec un compte de service à privilèges minimaux.
5. L’état durable est explicite (provisioning, active, action_required, failed, suspended, terminated). Un retry ne crée ni seconde VM ni second enregistrement.

~~~mermaid
sequenceDiagram
  participant C as Vitrine / console
  participant O as Commerce
  participant P as Paiement / passerelle
  participant I as Integration outbox
  participant S as BC du service
  participant Z as Worker plan de contrôle isolé
  participant V as Fournisseur
  C->>O: commande + clé idempotente
  O->>P: paiement du montant calculé
  P-->>O: webhook signé payment.succeeded
  O->>I: publier OrderPaid transactionnellement
  I->>S: demander provisioning
  S->>Z: commande typée, autorisée et idempotente
  Z->>V: appel via adaptateur à privilèges minimaux
  V-->>Z: référence et état fournisseur
  Z-->>S: résultat expurgé
  S-->>C: service actif ou action requise
~~~

## Tranches de réalisation

1. **Inventaire technique** : code/API du panneau client, base et export client, registrar/EPP, hébergeur/cPanel/WHM, KVM/VDS, e-mail, paiements carte/virement, facturation, sauvegardes, support, statut, SLA, prix/renouvellements. Vérifier les promesses du site au lieu de les prendre pour capacités prouvées.
2. **Contrats et design system** : routes, contenu turc, prix/KDV, rôles, OpenAPI, sandbox et contrats fournisseurs simulés.
3. **Vitrine** : navigation, pages, recherche en mode démonstration tant que le registrar n’est pas intégré, SEO, accessibilité, performance, redirections et tests navigateur.
4. **Compte et commerce** : inscription/récupération, MFA, portail, panier, commande, paiement et facture; sandbox, webhooks rejoués et connexions PostgreSQL concurrentes.
5. **Domaines** : disponibilité, enregistrement, transfert, renouvellement, DNS, échec et récupération.
6. **Hébergement/e-mail et revendeurs** : activation, panel, quotas, changements d’offre, délégation, suspension et résiliation.
7. **VDS/VPS et contrôle d’infrastructure** : provisionnement, jeton console éphémère, snapshots, pare-feu, réinstallation, arrêt/démarrage, quotas et audit.
8. **Sauvegardes** : politiques, rétention, backup distant, vérification et restauration granulaire testée; séparer backups des snapshots rapides.
9. **Support et exploitation** : premier flux de tickets texte livré pour un propriétaire authentifié, isolé par compte et traité dans la file opérateur Verinox. La suite comprend les notifications et pièces jointes sécurisées, parcours de support PIN pour les demandes non connectées, SLA, migration assistée, incidents/status et console opérateur complète (capacité, exceptions de paiement, coûts/revenus et audit).
10. **Surfaces publiques développeur/mobile** : OpenAPI/SDK si API partenaire validée; PWA d’abord, Flutter ensuite si les parcours le justifient.
11. **Préparation à la mise en service** : restauration, rapprochement, sécurité, observabilité, import de données, répétition de migration et rollback vérifiable. La bascule production reste une décision distincte.

## Critères d’acceptation

- Commande, paiement, provisioning, renouvellement, annulation, remboursement et support couverts par tests API, intégration et E2E.
- Support Verinox : tests adversariaux avec deux comptes, propriétaire non membre, adhésion révoquée, compte suspendu, replay concurrent, fermeture/réouverture, contrôle de permission opérateur, contenu chiffré et absence de texte en clair dans idempotence/audit/logs.
- Preuve qu’un client ne peut lire, modifier, arrêter ou télécharger les ressources d’un autre; mêmes garanties entre tenants.
- Prix testé par durée, remise, devise, renouvellement, KDV et arrondi; factures conformes au contrat local validé.
- Webhooks rejoués, timeout fournisseur, double clic, retry, panne partielle et rollback testés avec PostgreSQL/Redis et sandbox.
- URLs cartographiées et redirections vérifiées; turc/encodage, clavier, lecteur d’écran et tailles mobiles vérifiés.
- Toute offre achetable a fournisseur, prix/renouvellement, conditions, support, monitoring et procédure d’incident.
- Chaque BC actif est au registre, couvert par CODEOWNERS/tests/shards CI, avec dépendances justifiées.
- Les pages publiques Verinox ont canonicals, sitemap, règles robots, métadonnées sociales, liens internes, données structurées valides et redirections de toutes les anciennes URL effectivement inventoriées.
- Le portail client résout côté serveur l’utilisateur, ses adhésions et le compte actif; des tests adversariaux couvrent deux comptes, deux tenants, délégations, ressources devinées et jobs asynchrones.
- Les sauvegardes ont un exercice de restauration vérifié par type de service et une rétention déclarée; un snapshot ne compte pas comme copie de secours indépendante.
- Les revendeurs ne peuvent agir que sur leurs sous-clients, avec limites et isolation testées.

## À confirmer avant l’implémentation fonctionnelle

- Quelles données existantes (comptes, domaines, commandes, renouvellements, factures, tickets) doivent migrer vers la nouvelle application, et quel export est possible ? Refaire l’application n’efface pas le besoin de préserver correctement les données client.
- Quels systèmes fournissent réellement registrar, hosting, mail, VDS/KVM, backups, support, paiements et factures ? Quelles API, sandbox, limites et contrats ?
- Quelles sources font autorité pour clients, commandes, services actifs, prix de renouvellement, factures et données titulaires ?
- Quelles règles contractuelles gouvernent domaines, langues, KDV, renouvellement, remboursement et rétention ?


## Matrice des capacités Verinox

Dernière mise à jour : 15 décembre 2026. Cette matrice distingue une interface visible, un contrat API implémenté et une capacité réellement exploitable. Une page de présentation n'est pas une intégration fournisseur.

## Espaces et responsabilités

| Espace | Public visé | Propriétaire technique | Capacités présentes | Capacités bloquées ou absentes |
| --- | --- | --- | --- | --- |
| Site public `front/web/verinox-app` | Visiteurs et prospects | Vitrine, contenu et contact | Pages produit et institutionnelles, guides, annonces, catalogue de référence, contact derrière BFF et feature flag | Recherche registrar réelle, prix autoritatifs, commande, paiement, statut de service |
| Compte client `front/web/verinox-console-app` | Identités publiques vérifiées | Authentification globale + VerinoxCommerce | Inscription vérifiée, connexion, récupération, profil, changement d’adresse vérifié, changement/révocation de sessions, comptes clients isolés, invitations de membres avec code e-mail, révocation propriétaire d’un membre accepté, annulation propriétaire, export Verinox limité, tickets et boîte de notifications | Gestion des rôles et révocation des membres déjà acceptés, services, domaines, commandes, factures, paiements et export des produits futurs |
| Opérations `front/web/verinox-admin-app` | Opérateurs plateforme | Platform permissions + VerinoxCommerce | Annuaire, création/suspension de compte, file de support, réponses et triage audités, MFA | Inviter/révoquer les membres, vue unifiée client, domaines, hébergement, VDS, sauvegardes, paiement, remboursement, facture |
| App mobile client `front/mobile_apps/verinox_customer` | Clients Verinox | Session `user_api` + VerinoxCommerce | Connexion, inscription e-mail vérifiée, comptes isolés, tickets; jeton dans le coffre sécurisé | Commandes, paiements, services, domaines, notifications WhatsApp et distribution store |
| App mobile opérations `front/mobile_apps/verinox_admin` | Opérateurs plateforme | Platform auth/MFA + VerinoxCommerce | MFA, annuaire client, file et réponses support; droits imposés côté API | Membres, connecteurs, finance, domaines, hébergement, VDS, provisioning et distribution store |
| API Laravel | Navigateur via BFF, workers et opérateurs | Modules et BC propriétaires | Identité, comptes Verinox, support texte, notifications in-app, journal d'audit | Commerce, domaines, hosting, compute et workflows de facturation/paiement Verinox |

## Surfaces, contrôle d'accès et données

| Surface | Contrôle obligatoire | Source d'autorité | État |
| --- | --- | --- | --- |
| Produit et catalogue public | Aucun secret; prix affiché explicitement indicatif jusqu'à confirmation | Pages produit publiques Verinox; pas une cotation serveur | Référence seulement |
| Contact public | Origine BFF exacte, taille/champs validés, feature flag fermé, API Marketing et secret uniquement serveur | API Marketing | Implémenté; configuration/consentement à valider |
| Session client | Cookie host-only `HttpOnly`; BFF même origine; bearer conservé côté serveur | API identité | Implémenté; e-mail/worker requis pour les flux de vérification |
| Compte client | Authentification utilisateur, statut actif et adhésion active contrôlés à chaque lecture et mutation | Tables `public.verinox_customer_accounts` et memberships | Implémenté; mesure d'isolation à exécuter; export JSON Verinox traçable |
| Support client | Compte du chemin revalidé; adhésion owner active; idempotence et audit | API VerinoxCommerce | Texte implémenté; capacité opérationnelle à compléter |
| Support opérateur | Guard opérateur, MFA, permission `verinox.support.manage`, limite de débit et audit | API Platform | File paginée/filtrée par statut; e-mail générique en file pour adresse vérifiée, livraison réelle à valider; SLA absent |
| Commande/finances | Membre autorisé, prix serveur versionné, clé idempotente, transaction, ledger/contrat Payments et facture propriétaire | BC-21 Billing et BC-38 Payments, puis VerinoxCommerce pour l'orchestration | Non implémenté |
| Domaine/hosting/VDS | Propriétaire de ressource distinct, compte actif et adaptateur fournisseur derrière le serveur; aucun jeton dans le navigateur | Fournisseur via adaptateur dédié | Non implémenté |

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

- Membres : rôles et droits au-delà du membre lecture-seule, révocation d'un membre accepté, transfert du rôle owner et traitement des propriétaires qui quittent l'entreprise. Le premier flux d'invitation vérifiée est implémenté mais fermé par deux feature flags jusqu'à la préparation de l'e-mail.
- Consentement et conformité : textes turcs approuvés, versions, responsable de traitement, durées par type de données, exports, suppression, sauvegardes et demandes d'exercice de droits.
- Support : horaires, SLA par priorité, attribution, escalade, e-mail, pièces jointes et règles d'analyse antivirus/rétention. Aucun délai SLA n'est codé tant qu'il n'est pas décidé.
- Finance : identité du vendeur, KDV, devise, règles d'arrondi, facture électronique, paiements, remboursements et rapprochement.
- Fournisseurs : registrar, cPanel/hosting, e-mail, hyperviseur, stockage de sauvegarde, API/sandbox, politiques de reprise et limites.

## Ordre de fermeture des écarts

1. Finir les parcours locaux client/opérateur : gestion d'adhésions, coordonnées de versement du compte client, préférences de notification et connecteurs tenant-scoped e-mail/WhatsApp, journal personnel, écrans d'état et procédures d'export/suppression conçus derrière validation métier. Ajouter côté super-admin la configuration globale des PSP et connecteurs de notification, distincte des connecteurs tenant.
2. Implémenter les BC commerciaux avec des ports fournisseur, snapshots immuables, outbox et webhooks idempotents après obtention de contrats et règles financières.
3. Revoir tous les contrôles d'accès au niveau API; ajouter les tests adversariaux, concurrence PostgreSQL et migrations.
4. Apps Flutter client et opérations maintenant séparées; confirmer leurs analyses et APK Android en CI, puis vérifier les parcours, l’accessibilité, le responsive, l’i18n et les permissions sur le même SHA.
5. Préparer les secrets, sauvegarde/restauration, déploiement et rollback. Le déploiement est une étape distincte et reste différé.

## Documents de contrat

- [Plan de développement Verinox intégré](#ordre-des-phases)
- [Contrat d'intégration du commerce Verinox](adr/VERINOX_COMMERCE_INTEGRATION_CONTRACT.md)
- [Module VerinoxCommerce](../../api/app/Modules/VerinoxCommerce/README.md)
- [Portail client Verinox](../../front/web/README.md#verinox-customer-console)
- [Console opérateur Verinox](../../front/web/README.md#verinox-operator-console)


## Plan d’exécution — refonte Verinox

Dernière mise à jour : 16 décembre 2026. Branche de suivi : `feature/verinox-mobile-apps`.

## Ordre des phases

Le chantier suit l’ordre demandé : **développement complet → vérifications finales → déploiement**. Les builds, vérifications TypeScript, lint et contrôles ciblés utilisés pour corriger les tranches en cours sont exécutés au fil du développement; la suite complète et les contrôles finaux sur un même SHA restent après l’implémentation. Aucune ressource de déploiement n’est modifiée. Une phase n’est déclarée terminée qu’après ses critères vérifiés, pas à la seule présence de code.

| Phase | Périmètre | État | Critère de sortie |
| --- | --- | --- | --- |
| 0. Architecture et limites | Monolithe modulaire, comptes Verinox séparés des tenants Leopardo, inventaire des URLs et frontières BFF/API | Documenté; code non encore mesuré | Registre des BC, contrats et risques cohérents avec les capacités réellement accessibles |
| 1. Vitrine | Pages publiques turques, navigation par domaines, catalogue de référence, routes historiques, sitemap/SEO, contact fermé par défaut | Navigation et pages catalogue implémentées; tests non lancés | Routes, contenus, redirections, SEO et contact vérifiés; aucune disponibilité ou commande simulée |
| 2. Identité client | Connexion, inscription et changement d’adresse à e-mail vérifié, récupération, profil limité/audité, changement de mot de passe, révocation de sessions | Code présent; inscription et changement d’adresse fermés par défaut; livraison de la file e-mail et tests non lancés | Inscription et changement vérifiés, récupération d’identités préexistantes, anti-énumération, consentement légal, sessions et identité globale vérifiés |
| 3. Comptes clients | Compte Verinox, auto-création après vérification, invitations de membres vérifiées, adhésion, propriétaire, suspension/réactivation opérateur | Invitations code et membre lecture seule implémentés, deux flags fermés; tests non lancés | Deux comptes isolés; invitation/revocation/réutilisation code, adhésion, compte suspendu, concurrence et audit vérifiés |
| 4. Support | Tickets authentifiés texte, centre client, file opérateur paginée/filtrée, permission dédiée et notification in-app au créateur après réponse opérateur | Code présent, filtres/pagination opérateur ajoutés; tests non lancés | Isolement, contenu chiffré, idempotence, audit, notification et permissions vérifiés; limites visibles |
| 5. Catalogue, commandes et paiements | Offres réelles, panier, commande, échéances, KDV, paiements et rapprochement | Non développé | Sources de prix/renouvellement, règles fiscales/contractuelles et PSP décidés; parcours sandbox de bout en bout |
| 6. Domaines | Recherche, disponibilité, enregistrement, transfert, renouvellement, DNS et titulaire | Non développé | Registrar/API/sandbox et règles de titulaire connus; outbox, webhooks, reprises et sécurité vérifiés |
| 7. Hébergement et e-mail | Plans, activation, quotas, migration, boîtes, suspension et résiliation | Non développé | Panel/hoster, API et règles d’exploitation connus; provisioning isolé et reprise testés |
| 8. VDS, sauvegardes et revendeurs | Compute, console éphémère, snapshots, pare-feu, backup/restauration, délégation | Non développé | Hyperviseur, stockage backup, tarifs, limites, droits revendeur et procédures de restauration spécifiés |
| 9. Exploitation transverse | Notifications, SLA, incidents, légalité/KVKK, export/suppression, observabilité et migrations | Notifications in-app et export Verinox limité ajoutés; tests non lancés | Responsables, rétention, transport e-mail, secrets et procédure d’incident définis; export étendu aux futurs BC |
| 10. Applications mobiles Verinox | Portail client et console opérateur Android/iOS, sessions mobiles protégées, parité des parcours utiles | Deux projets Flutter distincts implémentés; analyses Flutter locales passées; CI Android en cours | APK Android de CI, parcours d’authentification/permissions vérifiés et apps distribuables sans duplication métier |
| 11. Vérifications | Tests API adversariaux, PostgreSQL/concurrence, web/accessibilité, migrations, builds web et Android/iOS | Builds web, TypeScript, lint strict et PHPStan ciblé passés; analyse Flutter locale passée; builds APK CI en cours; suites d’intégration/concurrence différées | Verdicts sur un même SHA; e-mail change vérifié (mauvais mot de passe/code, collision, limites, rejeu, révocation, avis à l’ancienne adresse); échecs corrigés et suites réellement exécutées |
| 12. Livraison | CI, secrets, sauvegarde/restauration, rollback et préparation de bascule | Différé après vérifications et décision utilisateur | Revue du SHA final, CI verte, rollback répétable; mise en production reste une autorisation distincte |

## Tranche en cours

Le parcours d’inscription et d’auto-création du compte client sont maintenant implémentés sans faire confiance à une adresse non vérifiée. Le flux d’inscription utilise un code de confirmation de huit chiffres, ne délivre pas de session avant la preuve de contrôle de l’e-mail, conserve un HMAC de l’adresse et un hash du code (noms chiffrés), limite les essais à cinq et les envois à cinq par heure avec un délai entre envois, utilise l’expéditeur Verinox dédié, et fixe `email_verified_at` uniquement après vérification. Une identité existante non vérifiée passe par le même code; son profil est conservé et ses sessions/récupérations antérieures sont révoquées. Le changement d’adresse exige la session, le mot de passe actuel, un code envoyé à la nouvelle adresse, cinq essais au maximum et un avis à l’ancienne adresse. Il ne stocke que le HMAC de la nouvelle adresse et le hash du code; la réussite invalide tous les jetons et demandes de récupération et force une nouvelle connexion. `VERINOX_CUSTOMER_REGISTRATION_ENABLED` et `VERINOX_EMAIL_CHANGE_ENABLED` sont fermés par défaut jusqu’à validation juridique et opérationnelle de l’expéditeur/worker e-mail. Ces flux et l’identité globale restent à valider par tests et livraison e-mail. Le propriétaire vérifié peut ouvrir un compte TRY et son adhésion `owner` de façon idempotente et auditée; aucune commande ni ressource n’est créée. Le flux est Verinox-spécifique; l’inscription publique générique n’a pas été modifiée.

## Dépendances externes à identifier avant les capacités commerciales

### Catalogue public de référence

Le catalogue public reprend les offres affichées sur les pages produit Verinox relevées le 19 décembre 2026 : [web hosting](https://www.verinox.com.tr/hosting/web-hosting), [VDS](https://www.verinox.com.tr/sunucu/vds-sunucu), [e-mail professionnel](https://www.verinox.com.tr/e-posta/kurumsal-e-posta), [recherche de domaine](https://www.verinox.com.tr/domain-sorgulama) et [tarifs domaine](https://www.verinox.com.tr/domain/domain-fiyatlari). Les valeurs Hosting, VDS et e-mail sont centralisées dans `front/web/verinox-app/src/content/catalog.ts`; Web Maximum (₺129/mois), TR-VDS 7 (₺1.180/mois), TR-VDS 8 (₺1.875/mois) et Mail 50 (₺699/mois) reprennent les noms et prix observés hors KDV, sans caractéristiques détaillées non confirmées. Elles sont présentées comme offres de référence et portent une réserve de confirmation à l’achat; elles ne servent ni au calcul d’une commande, ni à l’émission d’une facture. Le crawler du site de référence a montré des valeurs domaine contradictoires entre pages et des promotions variables. C’est pourquoi la page domaine explique les catégories de frais sans publier un barème potentiellement faux.

La page de recherche de domaine accepte la saisie et rend explicitement l’absence de contrôle de disponibilité en direct. Les CTA des offres ouvrent le contact commercial, pas un panier fictif. Les étapes de commerce ne seront activées qu’avec tarifs autoritatifs (enregistrement, renouvellement et transfert), taxes, conditions contractuelles et canal de commande confirmés. Toute évolution des montants publics doit être synchronisée avec la grille tarifaire du fournisseur et datée.

Les phases 5 à 8 ne peuvent devenir achetables sans sources autoritatives : tarifs initiaux/renouvellements et KDV, contrats et remboursements, registrar, panel d’hébergement, mail, hyperviseur, stockage de sauvegardes, PSP/facturation et responsables d’exploitation. Le code peut préparer des ports et des états non achetables, mais ne doit inventer ni prix, ni fournisseur, ni faux état « actif ». Les identifiants sont configurés comme secrets hors du dépôt; aucun secret n’est demandé dans le chat.

Le contrat cible des modules commerciaux et fournisseurs est détaillé dans [Contrat d’intégration commerce Verinox](adr/VERINOX_COMMERCE_INTEGRATION_CONTRACT.md). Ce document rend explicites l’instantané immuable de prix, les sommes en unité mineure, l’outbox, les webhooks idempotents, le provisioning asynchrone et les preuves qui bloquent l’activation. Il ne constitue pas une implémentation des phases 5 à 8 : ces dernières restent bloquées tant que les décisions listées ne sont pas fournies et approuvées.

## Phase suivante après les fondations client

Les surfaces publiques utilisent maintenant les URL produit historiques utiles, un catalogue de référence daté et une recherche domaine qui annonce clairement que la disponibilité réelle n’est pas encore connectée. Le support opérateur consomme les métadonnées de pagination de l’API et expose un filtre par état. Le propriétaire d’un compte peut inviter un membre lecture seule par code vérifié, voir les membres/demandes en attente, annuler une demande avant acceptation et retirer l’accès d’un membre accepté. Le retrait est verrouillé, idempotent et audité; il ne peut pas supprimer le propriétaire. Les deux feature flags restent fermés tant que l’e-mail n’est pas prêt. Le portail offre aussi un export JSON Verinox limité, en instantané repeatable-read, privé, audité sans contenu et décrit avec ses exclusions. La matrice intégrée dans la section [Espaces et responsabilités](#espaces-et-responsabilités) recense les espaces, propriétaires d’autorité, invariants et décisions encore nécessaires. Les prochaines tranches poursuivent les capacités locales de conformité et d’exploitation sans présenter comme actif un service qui n’a pas été provisionné. Le checkout, les paiements, les domaines et le provisioning restent des travaux de code, bloqués à l’activation réelle par les contrats et décisions fournisseur listés ci-dessus. Les contrôles finaux seront lancés après les dernières tranches développables, sur le même SHA.

## Règle de suivi

Mettre à jour le statut et les critères de cette feuille à chaque tranche. Avant de quitter « développement », inventorier les écarts entre architecture cible et code et traiter les fonctionnalités locales terminables. Après développement seulement, exécuter les critères de la phase 10, corriger, puis re-mesurer le SHA final. La phase 11 reste en dernier et le déploiement reste différé tant qu’il n’est pas explicitement demandé.
