# Contrat d’intégration commerce Verinox

Statut : **cible documentée, non implémentée**
Date : 13 décembre 2026
Portée : catalogue, commandes, facturation, paiements et provisioning des produits Verinox.

Ce document fixe les frontières techniques qui peuvent être décidées sans connaître le fournisseur. Il ne rend aucun produit achetable et ne remplace ni la validation financière/fiscale ni le choix du PSP, du registrar ou des panels.

## Frontières

- `VerinoxCommerce` possède les comptes Verinox, leurs adhésions, le checkout, les commandes et l’orchestration de fulfillment. Les contrats existants de Payments (BC-38) et Billing (BC-21) restent propriétaires du ledger et des factures officielles; leur couverture Verinox doit être vérifiée avant de les appeler. Aucune table de ces BC ne sera lue ou écrite directement.
- `VerinoxDomains`, `VerinoxHosting` et `VerinoxCompute` possèdent leurs ressources et parlent à leurs fournisseurs derrière des ports. Ils ne prélèvent pas d’argent et ne décident pas du prix.
- Le portail appelle l’API Verinox via son BFF same-origin. Le navigateur ne reçoit jamais de secret fournisseur ni de droit opérateur.
- Les transitions financières sont enregistrées dans VerinoxCommerce. Un adaptateur fournisseur ne peut pas déclarer un paiement réussi sans preuve vérifiée du PSP.

## Modèle commercial à implémenter après décisions métier

Le catalogue doit avoir des révisions immuables. Une ligne vendable référence une révision publiée; une commande copie l’identifiant et la révision du produit, la description affichée, la devise, le prix unitaire, la quantité, la règle fiscale appliquée et les totaux présentés au client. Une édition ultérieure du catalogue ne réécrit jamais une commande existante.

Les montants sont des entiers en unité mineure (TRY kuruş), jamais des flottants. La devise est explicite à chaque niveau monétaire. Le taux, la catégorie et la base de calcul de TVA sont des données de configuration approuvées, versionnées et copiées dans la commande; aucun taux n’est codé en dur dans l’application. Les arrondis sont centralisés dans le contrat financier applicable et leur règle est validée par le responsable financier avant activation.

### Décision de packaging recommandée

- Limiter la promotion « première année offerte » à une cohorte pilote plafonnée et à une fenêtre d’inscription déterminée. Elle couvre uniquement l’abonnement logiciel Verinox, commence à l’activation du compte commercial vérifié et ne se répète pas à chaque ajout d’utilisateur ou de sous-compte; elle ne constitue pas une gratuité générale pour tous les tenants.
- À partir du treizième mois, proposer un renouvellement annuel dont le montant, la devise et la date sont présentés avant l’acceptation. Aucun paiement n’est déclenché par la simple création d’un compte. Le renouvellement récurrent demande une acceptation explicite; pour les contrats consommateurs en Turquie, la [règle officielle des abonnements à durée déterminée](https://tuketici.ticaret.gov.tr/data/5e81982d13b876a1b04c7a42/Tuketicinin_Korunmasi_Hakkinda_Kanun_6502_Ocak_2021.pdf#page=179) interdit la prolongation sans demande ou consentement exprès. Les parcours B2B et les autres marchés doivent également recevoir une revue juridique locale avant activation.
- Ne pas proposer de formule « à vie » pour une plateforme hébergée. L’hébergement, la sécurité, les sauvegardes, les mises à jour et le support continuent de générer des coûts; une vente unique créerait une obligation sans revenu correspondant. Une licence perpétuelle ne pourrait concerner qu’un produit autonome qui n’exige aucun service cloud continu, absent du catalogue Verinox actuel.
- Exclure de la gratuité annuelle les produits avec coûts fournisseurs variables dès le premier jour — domaines, hébergement, VDS, stockage, e-mail et frais de messagerie/paiement. Ils doivent avoir un tarif propre et une marge validés avant achat; aucune dépense fournisseur ne doit être masquée dans l’offre SaaS gratuite.
- Tant que Finance et le propriétaire produit n’ont pas validé les tarifs, la devise, les taxes, les conditions et le mode de renouvellement, ces règles restent une recommandation de packaging et aucun checkout ne devient achetable.

Une commande suit une machine d’états explicite, avec transitions autorisées, motif d’annulation et horodatages. Une commande ne devient pas « payée » à la création d’une session PSP. Les tentatives sont liées par contrat à Payments (BC-38); paiements et remboursements ne sont pas un second ledger dans VerinoxCommerce. Billing (BC-21) ou le fournisseur légalement autorisé émet les factures immuables avec numérotation attribuée par le système autorisé; une commande ne les fabrique pas à partir d’un simple reçu.

## Séquence et reprise

1. Le serveur revalide l’adhésion active et la révision publiable du produit.
2. Il recalcule le devis, enregistre son instantané, puis crée commande et tentative dans une transaction.
3. Une clé d’idempotence du client est liée à l’utilisateur, au compte et à l’empreinte canonique de la requête. Le rejeu identique rend le résultat initial; une même clé avec des données différentes répond en conflit.
4. Après commit, un outbox transactionnel demande à Payments (BC-38), via son contrat, de créer la session. Aucune requête réseau au fournisseur ne reste ouverte dans la transaction SQL.
5. Le retour navigateur est informatif uniquement. Seul un événement authentifié et vérifié par Payments selon le contrat du PSP et protégé contre le rejeu peut confirmer une transition financière.
6. L’identifiant événement fournisseur est unique. Un webhook répété est un succès idempotent; un événement invalide est journalisé sans modifier la commande.
7. L’outbox et les tentatives ont un nombre de reprises borné, un état terminal visible, une alerte exploitable et une procédure de réconciliation. Un timeout fournisseur reste « résultat inconnu » jusqu’à interrogation/réconciliation par le contrat Payments; il ne déclenche pas un second débit aveugle.
8. Le provisioning est un consommateur d’un événement « paiement confirmé » idempotent. Sa panne ne rembourse pas implicitement le client et ne marque jamais le service actif; elle crée une tâche de reprise opérateur.

## Contrat minimal des adaptateurs

Chaque fournisseur expose un port côté application et un adaptateur infrastructure isolé. Les entrées/sorties utilisent des DTO internes sans modèles Eloquent du fournisseur. Le port documente délais, erreurs transitoires/permanentes, référence externe, statut vérifié, clé d’idempotence, capacité de recherche/réconciliation et comportement sur timeout. Les webhooks conservent l’identifiant, l’horodatage, le résultat de vérification et un hash du corps brut; les secrets et données de carte ne sont jamais journalisés.

Les secrets sont propres à l’environnement et au fournisseur. Les interfaces d’opérateur demandent permission dédiée, MFA récente, motif et audit. Les actions destructrices (annulation, suspension, restauration, changement DNS) sont distinctes de la lecture. Les accès et les données client sont toujours bornés par `customer_account_id` et l’identité courante.

## Décisions requises avant activation

| Domaine | Décision/proof requis |
| --- | --- |
| Catalogue | Plans réellement vendus, unités, limites, prix initiaux et de renouvellement, devises, révisions et règles de disponibilité |
| Finance et fiscalité | Couverture BC-21/BC-38 pour Verinox, entité vendeuse, KDV, calcul/arrondi, facture électronique, numérotation, avoirs, remboursements, rétention et validation comptable |
| Paiement | PSP, compte marchand, méthodes, environnement sandbox, signature webhook, répétition, interrogation de statut et rapprochement |
| Domaines | Registrar, accès sandbox, disponibilité en temps réel, prix/renouvellements, EPP, titulaire, DNSSEC, transferts et limites de débit |
| Hébergement et e-mail | Panel, API, noms de plans, quotas, provisioning, suspension, migration, résiliation et reprise |
| Compute et sauvegarde | Hyperviseur, réseau, limites, stockage, clés/console, RPO/RTO, rétention, chiffrement et exercices de restauration |
| Juridique et exploitation | Conditions, KVKK, consentements et versions, support/SLA, responsables, conservation/suppression et procédures d’incident |

Ces éléments doivent provenir d’une documentation fournisseur ou d’une décision écrite du propriétaire produit; aucune clé ou donnée client ne doit être copiée dans le dépôt ou le chat.

## Critères avant achat réel

- Tests PostgreSQL sur deux connexions : isolation de comptes, course de clés d’idempotence, double webhook, annulation contre paiement, et mutation concurrente de l’adhésion.
- Tests de contrat des adaptateurs sur sandbox et fixtures de webhooks valides, invalides, répétés, retardés et désordonnés.
- Tests de montants couvrant zéro, limites, quantité, KDV, arrondis et devise, alignés sur la règle signée par Finance.
- Vérification de bout en bout sur un seul SHA : devis → commande → tentative → webhook vérifié → facture autorisée → provisioning ou reprise opérateur → remboursement/avoir si applicable.
- Interface clairement désactivée tant que toute capacité correspondante n’a pas de configuration et de preuve de santé valides.
