# Verinox v2 — plan de travail consolidé

## But

Remplacer progressivement le parcours Verinox actuel par trois surfaces distinctes : vitrine publique, console client web/mobile et console opérateur. La bascule n'est prête qu'après vérification des parcours et des dépendances de production. Aucun déploiement de production n'est inclus dans ce plan.

## État constaté

### Panel Verinox actuellement visible

Le panel client actuel regroupe les services, domaines, hébergement/VDS, e-mail, notifications, support et les rubriques de facturation (factures, factures officielles, mouvements, cartes et devis). Dans l'espace ouvert pendant l'audit, le filtre E‑Posta indique qu'aucun service e-mail n'est actif pour ce compte.

### Nouvelle application mobile client

`front/mobile_apps/verinox_customer` existe et dispose de connexion, comptes d'entreprise, support, notifications et profil. Sa navigation actuelle n'a pas d'écran Services, E‑mail ou Facturation.

`api/app/Modules/VerinoxCommerce/README.md` précise que commandes, services achetés, paiements et factures sont hors du périmètre actuel. Les routes client de `api/routes/modules/verinox_commerce.php` couvrent comptes, invitations, support et préférences de notification; elles ne couvrent pas ces trois capacités.

Les APIs Billing existantes sont principalement sous l'identité d'un tenant Leopardo. Elles ne donnent pas à elles seules une autorisation à une identité Verinox; leur réutilisation doit passer par des contrats explicites, avec vérification de l'appartenance au compte Verinox.

### Connecteurs et administration

La console admin possède déjà une configuration de connecteurs avec secrets write-only pour SMTP et WhatsApp, ainsi que les identifiants SSO Google/Microsoft. Le catalogue est versionné par le backend; ajouter un nouveau fournisseur demande encore du code et une mise à jour du catalogue.

La configuration des domaines personnalisés n'est pas une intégration DNS de production : `PagesServiceProvider` retombe actuellement sur `InMemoryCustomDomainProvider`. Le panel client historique affiche des instructions DNS et des états de service, mais cela ne signifie pas que la nouvelle plateforme provisionne ces services.

## Ordre d'exécution

### P0 — Fermer les décisions et dépendances de mise en production

1. **Origines et DNS (#10664)** : fixer les origines publiques client/opérateur, configurer DNS/certificats/hébergement, vérifier les variables API/BFF et définir la transition de `/panel`. Garder le contrôle de production séparé de la préparation locale.
2. **Offre et règles financières (#10665)** : préciser la gratuité de première année, la facturation à partir de la deuxième année, le sens de l'option à vie, les devises, taxes, remboursements et frais des services. Cible déjà demandée : distinguer la licence logicielle des coûts récurrents de domaines, VDS, hébergement, e-mail et fournisseurs.
3. **Vendeurs et accès opérateur** : choisir les fournisseurs réellement utilisés pour les boîtes e-mail et services, leurs APIs documentées, les comptes de test et les propriétaires des identifiants. Ne pas saisir de secrets de production dans le dépôt.

### P1 — Construire la boucle client complète

4. **Catalogue, commande et encaissement (#10666)** : prix/version calculés côté serveur, commande idempotente, checkout PSP, validation par webhook signé, factures et historique. Aucun écran client ne doit pouvoir déclarer un paiement réussi lui-même.
5. **Provisionnement et exploitation (#10672)** : contrats d'adaptateur par famille (domaines/DNS, hébergement, VDS, sauvegardes, e-mail), états de provisionnement/renouvellement/suspension, erreurs récupérables et journal opérateur. Pas de second backend Verinox.
6. **Application mobile client (#10702)** : ajouter Services, E‑mail professionnel et Facturation à l'app existante. Utiliser les APIs account-scoped ci-dessus, avec contrôle d'accès côté serveur pour chaque requête et action.
7. **Routes historiques (#10677)** : couvrir les liens profonds du panel historique vers la nouvelle console, notamment services, DNS/domaines, factures, notifications et support, sans rediriger vers une page qui prétendrait offrir une fonction absente.

### P1/P2 — Valider et distribuer les autres chantiers actifs

8. **Notifications réelles (#10667)** : valider SMTP, worker, WhatsApp, modèle approuvé, opt-in, retries et idempotence avec une destination de test contrôlée.
9. **Distribution mobile (#10669)** : identifiants Android/iOS, projets Firebase, comptes stores, signatures protégées et publication sur piste de test. Cette tâche vient après les parcours fonctionnels.
10. **Zeat/Gvoyage (#10645)** : recette isolée Playwright avec comptes/OTP de test, sans faux positifs ni cible de production.
11. **Promotion/rollback VDS (#10646)** : garder les contrôles digest/manifeste dans la CI et obtenir une preuve de promotion/retour arrière dans la fenêtre de release autorisée.
12. **Apps publiques (#10680, #10683)** : le code de liens est fusionné; conserver ces issues ouvertes jusqu'à la vérification des builds rendus et de la destination réelle de chaque parcours.
13. **Annuaire GitHub Pages (#10685, PR #10686)** : revue encore requise; sa fusion publie GitHub Pages. Elle reste distincte de tout déploiement Verinox.
14. **Avis parse5 (#10687)** : vérifier une mise à niveau compatible Jest/JSDOM, mettre à jour le lockfile et valider la suite avant clôture.

## Contrat mobile client à livrer dans #10702

- **Services** : liste et détail avec produit, domaine/identifiant, état réel, date de renouvellement, tâches permises selon la famille et chemin vers l'aide. Les actions VDS destructives restent confirmées et auditées.
- **E-mail professionnel** : boîtes et quotas par service; création/suspension si le fournisseur le permet; récupération/réinitialisation sécurisée du mot de passe; domaines et état DNS; aucune réapparition d'un mot de passe après création.
- **Facturation** : liste des factures, statut, montant/devise/date d'échéance, détail et PDF; payer une facture impayée par checkout PSP; afficher le résultat seulement après confirmation serveur; historique de paiement et reçu.
- **Autorisations** : seuls les rôles explicitement habilités peuvent acheter, payer ou modifier des services. Chaque API résout le compte et vérifie l'appartenance active; un UUID fourni par l'app n'est jamais une autorisation.
- **Fiabilité** : clés d'idempotence pour mutations, webhooks signés, absence de PAN/CVV dans les logs ou la base, tests d'isolation inter-comptes, états vide/chargement/erreur, liens profonds et accessibilité.

## Dépendances qui ne sont pas du travail d'interface

- Le panneau web fournisseur observé n'expose pas dans ce dépôt les APIs de gestion des services, boîtes e-mail et factures. Les parcours doivent être raccordés à un fournisseur choisi et à ses identifiants de test avant d'être déclarés fonctionnels.
- Les origines `panel`/`ops`, DNS et publication opérateur restent un blocage de recette (#10664).
- Les véritables notifications et la distribution signée demandent comptes/identifiants externes (#10667, #10669).
- Les anciennes routes ne doivent être basculées qu'après présence et vérification de leurs destinations (#10677).

## Définition de « prêt à remplacer l'ancien panel »

1. Toutes les tâches P0 et P1 de ce plan sont clôturées ou documentées avec un blocage externe nommé et daté.
2. Les parcours web et mobile de connexion, service, e-mail, facture/paiement, support et notifications passent en recette isolée avec des comptes de test.
3. Chaque action sensible est autorisée par le backend, auditée et idempotente; aucun état de paiement ou de provisionnement n'est simulé.
4. Les origines client et opérateur sont accessibles et vérifiées; la stratégie de liens profonds est testée.
5. Une décision de bascule distincte autorise le déploiement. La préparation de code/CI ne vaut pas autorisation de production.
