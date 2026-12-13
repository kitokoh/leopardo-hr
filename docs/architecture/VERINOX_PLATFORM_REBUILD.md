# Refonte complète de Verinox

> Statut au 13 décembre 2026 : socle architecture, vitrine, BFF client, fiche de compte client revalidée par l’API à chaque lecture, console opérateur en lecture seule sur l’annuaire, et registre/contrat d’appartenance sont implémentés sur `codex/verinox-rebuild`. L’API client ne renvoie que les comptes actifs avec appartenance active et rend un même 404 pour un compte inconnu ou inaccessible; l’API opérateur exige MFA et `verinox.accounts.view`, puis journalise la consultation. Les comptes restent distincts des tenants employeur Leopardo. L’isolation PostgreSQL doit encore être exécutée avec le service de test local. Domaines, commandes, paiements, provisioning fournisseur, facturation, support opérationnel et mutations de comptes ne sont pas livrés. Aucun déploiement/bascule production n’est autorisé par cette tranche.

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

Les anciennes familles de routes domaines, hosting, serveurs, e-mail, aide et annonces ont des redirections permanentes vers leurs pages canoniques; `/panel/giris` pointe vers `https://panel.verinox.com.tr/giris`. Le smoke test vérifie 25 routes historiques représentatives, plus l’ancienne connexion, avec statut 308 et destination exacte. Ce n’est pas une migration complète des 100 entrées du sitemap : les articles de blog, l’auteur et les informations commerciales de l’entreprise nécessitent encore des décisions de contenu/destination; ils ne sont pas rabattus arbitrairement sur une page sans rapport.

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
9. **Support et exploitation** : tickets/PIN, SLA, migration assistée, aide, incidents/status et console opérateur (capacité, exceptions de paiement, coûts/revenus et audit).
10. **Surfaces publiques développeur/mobile** : OpenAPI/SDK si API partenaire validée; PWA d’abord, Flutter ensuite si les parcours le justifient.
11. **Préparation à la mise en service** : restauration, rapprochement, sécurité, observabilité, import de données, répétition de migration et rollback vérifiable. La bascule production reste une décision distincte.

## Critères d’acceptation

- Commande, paiement, provisioning, renouvellement, annulation, remboursement et support couverts par tests API, intégration et E2E.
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
