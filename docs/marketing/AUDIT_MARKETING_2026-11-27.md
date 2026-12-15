# Audit de l'espace marketing — état réel, écarts, corrections

> **Date** : 2026-11-27 · **Périmètre** : `docs/marketing/` (espace scripts vidéo) + `docs/GOTO_MARKET/ASSETS_PRODUCTION/` (supports) + `front/web/src/modules/vitrine/data/videos.ts` (page publique).
> **Méthode** : lecture des sources de vérité, comptage sur les fichiers, rendu réel de la page générée (Chromium, desktop 1440 px et mobile 390 px), et exécution du générateur.
> **Issue liée** : #10002.

> **Mise à jour du 2026-12-15 :** cet audit est un instantané historique. Pour
> les identités aujourd’hui affichées dans le web et le mobile, suivre le
> registre [`docs/DISTRIBUTION/MARQUES_ET_IDENTITES.md`](../DISTRIBUTION/MARQUES_ET_IDENTITES.md)
> et les scripts de production actualisés dans
> [`IDENTITES_MARQUES_VIDEOS.md`](IDENTITES_MARQUES_VIDEOS.md). Les anciens
> noms indiqués plus bas ne sont plus les références de production.

---

## 1. Ce qui est déjà fait — et c'est solide

| Élément | État mesuré |
|---|---|
| Scripts vidéo écrits | **32** scripts, tous complets (hook, découpage, voix off, plans, CTA) |
| Séquences détaillées | **150** beats au total |
| Scripts avec CTA | **32 / 32** (100 %) |
| Catégories | **5** (présentation, verticales, profils, fonctionnalités, formats courts) |
| Locales | **4** (fr, en, tr, ar), arabe en RTL |
| Traduction du contenu | **32 / 32** scripts traduits en en, tr et ar |
| Pages générées | **168** pages HTML (4 locales × 42) |
| Calendrier de tournage | 6 vagues ordonnées, export CSV avec BOM UTF-8 |
| Supports écrits | 10 documents (landing spec, brochure, one-pager, pitch deck, storyboard B1, prompts visuels) |

**Ce n'est pas un chantier à refaire.** L'architecture de l'espace est bonne : source de vérité JSON, générateur Python, i18n séparé, sortie statique publiable. C'est exactement ce qu'il faut.

---

## 2. Les écarts réels — ce qu'il y a à améliorer

### 2.1 🔴 Bloquant — 32 scripts écrits étaient marqués « à écrire » (corrigé)

**Constat** : les 32 entrées de `statuts-tournage.json` portaient le statut `a_ecrire`, alors que **les 32 observations disaient** « Script rédigé et validé (hook, découpage, CTA, notes de production) ». Le tableau de bord affichait donc **0 % d'avancement** sur un travail fait à 100 % sur la partie écriture.

**Cause** : le vocabulaire de statut n'avait pas d'état intermédiaire entre « à écrire » et « tourné ». Un script écrit n'avait nulle part où se ranger.

**Correction appliquée** : ajout du statut `redige` (« Rédigé ») entre `a_ecrire` et `tourne`, dans les 4 locales, et reclassement des 32 scripts. Le récapitulatif affiche désormais **32 « Rédigé »** au lieu de 32 « À écrire ».

**Effet** : la production réelle devient visible. C'est la différence entre « rien n'est fait » et « tout est écrit, rien n'est tourné » — deux situations qui n'appellent pas du tout la même décision.

### 2.2 🟠 Incohérence de périmètre — 40 vidéos annoncées, 32 scripts

`docs/GOTO_MARKET/ASSETS_PRODUCTION/VIDEOS/README.md` annonce **« Total : 40 vidéos »** (étages A à H). `docs/marketing/scripts-video.json` en contient **32**.

Les 8 manquantes ne sont pas un oubli de rédaction : ce sont les étages **G (activation : 3 vidéos)** et **H (partenaires : 2 vidéos)**, plus 3 formats sociaux. Elles ne figurent pas dans le calendrier de tournage.

**À trancher** : soit on aligne le README sur 32, soit on ajoute les 8 scripts manquants. Recommandation : **aligner sur 32** et sortir G/H du programme de lancement — elles supposent des clients et des partenaires qui n'existent pas encore.

### 2.3 🟠 La page publique `/videos` ne reflète pas le travail

`front/web/src/modules/vitrine/data/videos.ts` liste **4 vidéos « à venir »** par locale, dont « Paie multi-pays : Algérie, Maroc, France » — alors que le moteur couvre **21 pays** (vérifié en exécution, §4). La vitrine sous-vend le produit et ne pointe vers aucun des 32 scripts.

**À faire** : brancher la page publique sur `scripts-video.json` (ou au minimum corriger le libellé « Algérie, Maroc, France » → « 21 pays »).

### 2.4 🟡 Le suivi de production n'a pas d'historique exploitable

`statuts-tournage.json` prévoit un historique horodaté par script, mais les 32 entrées n'ont qu'une seule ligne, toutes datées du même jour, avec le même auteur. Ce n'est pas un historique, c'est un instantané.

**À faire** : à chaque changement de statut, ajouter une ligne (statut, date, auteur, note). Sinon on ne saura pas, dans trois mois, qui a validé quoi.

### 2.5 🟡 Aucun lien entre un script et son asset produit

Les scripts décrivent des plans (« écran dossier employé », « bulletin qui se génère ») mais rien ne relie un script à une capture d'écran réelle, un rush ou un fichier monté. Le jour du tournage, il faut tout retrouver à la main.

**À faire** : ajouter un champ `assets` par script (chemins des captures, rushes, exports).

### 2.6 🟡 Le message de lancement n'est pas encore aligné sur le repositionnement

Les 32 scripts vendent la **suite complète** (« RH & paie, pointage, CRM, comptabilité, opérations »). Le repositionnement (§`REPOSITIONNEMENT_2026.md`) recommande de vendre **Paie + Pointage, en Algérie, d'abord**.

Ce n'est pas une erreur — c'est un décalage de phase. Mais **VID-01 (le film pilier) est le premier tournage de la vague V1** : s'il part avec le message « suite complète », tous les dérivés (30 s, 15 s, explainer) partiront avec. C'est le seul point où l'ordre de tournage et la stratégie se contredisent.

**Recommandation** : tourner VID-01 avec le message « paie + pointage » en ouverture, et garder la suite complète pour la deuxième moitié du film. Le film reste vrai, mais l'accroche est celle du lancement.

---

## 3. Ce qui manquait et qui est maintenant là

L'onglet **« Profils & modules »** (`profils-modules.html`, 4 locales) répond à la question qui n'avait pas de réponse dans le dépôt : *qui peut faire quoi, et qu'est-ce que chaque module sait réellement faire ?*

- **31 profils** — une à deux phrases concrètes par profil, à la deuxième personne, avec un verbe d'action et un résultat.
- **55 modules** — une à deux phrases par module, décrivant ce qu'il fait réellement, pas ce qu'il promet.
- Filtre texte + filtre type (profil / module), navigation dans les 4 locales, RTL arabe.

**Vérifié au rendu** : 86 cartes visibles, recherche « paie » → 13 résultats, filtre « modules » → 55, aucun débordement horizontal à 390 px.

---

## 4. Preuve d'exécution — ce que le produit fait vraiment

Pour que l'onglet ne raconte pas d'histoires, chaque affirmation a été confrontée au code exécuté :

| Affirmation de l'onglet | Vérification |
|---|---|
| « Paie multi-pays (DZ, MA, TN, FR, TR, SN) » | **21 pays** réellement résolus : DZ, MA, TN, FR, TR, SN, CM, CF, TD, CG, GA, GQ, CI, ML, BF, BJ, TG, NE, CA, GB, US |
| « Produit les bulletins en PDF » | PDF de **879 730 octets** généré via `/api/v1/pay-slips/1/pdf` |
| « Détecte les anomalies » | `/payroll-runs/1/anomalies` → 0 anomalie sur le run de test |
| « Verrouille un run une fois validé » | `validated` → `locked` confirmés |
| « Fonctionne hors connexion » | Mode hors-ligne présent (kiosque + EdgeSync), non testé en coupure réseau réelle |
| « 4 locales, arabe RTL » | 168 pages générées, `dir="rtl"` confirmé sur `ar/` |

**Ce qui n'est pas prouvé** : la conformité légale des référentiels (niveau `pilot`, à valider par un conseil local) et la tenue en charge.

---

## 5. Plan d'action, par ordre de rentabilité

| # | Action | Effort | Effet |
|---|---|---|---|
| 1 | ✅ Statut « Rédigé » + reclassement des 32 scripts | fait | La production réelle devient visible |
| 2 | ✅ Onglet « Profils & modules » (4 locales) | fait | Répond à « qui peut faire quoi » |
| 3 | Aligner le README 40 → 32 vidéos | 15 min | Supprime une promesse non tenue |
| 4 | Corriger « Algérie, Maroc, France » → « 21 pays » sur la vitrine | 15 min | Le produit n'est plus sous-vendu |
| 5 | Tourner VID-01 avec l'accroche « paie + pointage » | 1 tournage | Aligne le film pilier sur le lancement |
| 6 | Ajouter le champ `assets` par script | 1 h | Le tournage devient exécutable sans recherche |
| 7 | Historique de statut par script | 1 h | Traçabilité de la production |

Les actions 1 et 2 sont livrées dans cette mission. Les actions 3 à 7 sont des corrections courtes, listées ici pour ne pas les perdre.


---

# Audit des marques, de l’offre et des parcours de paiement

Date de vérification : 11 décembre 2026
Périmètre : sources présentes dans `leopardo-hr`, vitrines web, clients mobiles, administration, connecteurs, paiements et espace marketing vidéo.

## Décision produit

La vision tient la route comme portefeuille de produits : une vitrine professionnelle pour acquérir les entreprises, huit vitrines publiques verticales, des expériences mobiles dédiées à certains métiers, puis des espaces séparés pour les tenants et l’administration plateforme. Le code web confirme un registre de huit verticales : restaurant, retail, hôtellerie, commerce B2B, voyage, pharmacie, mobilité/VTC et emploi.

Le portefeuille n’est toutefois pas encore uniformément autonome. Les identités web ont des palettes, icônes et images sociales par verticale; plusieurs noms/domaines restent rattachés à Leopardo. Des applications Flutter existent pour plusieurs verticales, mais cela ne prouve ni que chaque surface publique dispose d’une app mobile de même périmètre, ni qu’elles sont publiées dans les stores.

## Capacités confirmées et limites

| Besoin | Ce qui existe dans le dépôt | État réel |
|---|---|---|
| Vitrine professionnelle web | Surface de vente B2B et parcours de demande de pilote dans le front web | Présente |
| Vitrines grand public web | Registre `public-surfaces` avec huit verticales, noms, palettes, icônes et domaines canoniques | Présentes dans le code; DNS et publication restent à vérifier |
| Applications mobiles métier | Applications Flutter distinctes, notamment voyage, pharmacie, carrière, hôtellerie, mobilité, restaurant et retail | Code présent; disponibilité publique non vérifiée |
| Administration plateforme web | Écrans Super Admin pour passerelles de paiement et connecteurs | Présente |
| Administration plateforme mobile | Application Flutter Super Admin avec connexion, tableau de bord, sociétés, demandes, support et nœuds edge | Présente, mais sans écrans mobiles de réglage des passerelles ou connecteurs; parité incomplète |
| Encaissement des abonnements tenant | Super Admin configure Stripe et Chargily, mode test/live, clés chiffrées et IDs de prix Stripe | Configuration présente; les coordonnées bancaires de règlement sont gérées chez le PSP, pas dans ces écrans |
| Moyens d’encaissement tenant | Profil tenant pour clés Stripe, compte bancaire, mobile money ou espèces; secrets masqués/chiffrés | Configuration présente; chaque profil n’est pas un encaissement automatique. Le compte bancaire est une coordonnée, pas une passerelle de paiement |
| Paiement par les clients des tenants | Le routage tenant est relié aux paiements Accounting; un flux mobile money et carte existe aussi côté restaurant. La vitrine retail expose un parcours de paiement | Partiel et dépend du module; ne pas annoncer un checkout universel pour les huit verticales |
| Connecteurs plateforme et tenant | Écrans de gestion des connexions, catalogue comprenant WhatsApp Business et test de connexion | Gestion des connexions présente |
| E-mail et WhatsApp de notification | Service de communication, préférences, consentement WhatsApp, journal d’événements, fournisseur mail et fournisseur Meta Cloud API | Envoi serveur prévu/implémenté si le transport et les secrets serveur sont configurés. Les clés WhatsApp requises par l’envoi sont lues dans la configuration serveur; les connexions WhatsApp du catalogue ne les remplacent pas automatiquement |
| Notifications aux clients finaux | Les préférences de notification inspectées s’adressent aux employés/utilisateurs connectés | Pas de preuve d’un centre de préférences ou d’un dispositif de notifications client final généralisé à toutes les vitrines |

### Réglages à distinguer

- Les clés Stripe/Chargily de la plateforme servent aux paiements dus par les tenants à la plateforme. Le compte marchand doit aussi être configuré chez le PSP pour que les fonds soient versés au bon bénéficiaire.
- Les profils de paiement des tenants servent à recevoir leurs propres paiements. Leur usage public dépend du parcours métier raccordé et de la configuration/validation du PSP.
- Une connexion affichée dans le catalogue des connecteurs ne signifie pas que le moteur d’envoi de notifications la consomme. Aujourd’hui, le transport WhatsApp vérifié attend l’identifiant du numéro et le jeton Meta dans la configuration serveur; l’e-mail passe par le mailer Laravel.
- Le journal et les préférences WhatsApp sont utiles, mais l’activation doit respecter le consentement du destinataire, les modèles et règles Meta, les rebonds e-mail et les conditions locales.

## Offre tarifaire retenue

La source tarifaire actuelle est `PlanSeeder.php` et sa vitrine associée : Free à 0 €, Pilot à 29 €/mois ou 290 €/an, Operations à 79 €/mois ou 790 €/an, Enterprise sur devis. Les plans payants prévoient actuellement un essai court configuré (14 jours par défaut); le plan Free est gratuit en continu et limité à cinq employés.

Je ne recommande pas de rendre tous les tenants gratuits pendant douze mois : cela retarde le signal de valeur et le revenu, augmente les coûts de support/hébergement et risque d’attirer des comptes qui ne migreront pas en année deux. Je recommande de garder Free + essai existants, et de réserver une offre « première année offerte » à une cohorte pilote limitée (nombre de tenants, date de fin, modules et assistance définis), avec prix de renouvellement en année deux clairement affiché avant activation.

Je déconseille une licence « lifetime » pour un service hébergé : le coût d’infrastructure, des PSP, de sécurité et de support continue toute la vie du compte. Une licence perpétuelle peut se discuter uniquement pour une édition auto-hébergée, avec périmètre de version, mises à jour et support explicitement borné. Le code tarifaire actuel n’implémente pas cette option.

Les prix que les tenants facturent à leurs clients sont des prix métier (produit, réservation, prestation, course). Ils restent définis par le tenant et ne doivent pas être rendus gratuits par la promotion de l’abonnement plateforme.

**État d’application :** cette décision est une recommandation d’offre; aucun prix de production ni règle de facturation n’a été changé dans ce document.

## Noms des vitrines : propositions de travail

Objectif : chaque verticale grand public porte une marque autonome, avec une icône, une palette et des parcours propres. La vitrine tout-en-un conserve la marque Leopardo afin de comparer son acquisition à celle des huit vitrines spécialisées. La société opératrice reste indiquée dans les mentions légales.

| Verticale | Nom de travail appliqué |
|---|---|
| Restaurant | Zawqa |
| Retail / marché | Tijaroq |
| Hôtellerie / séjour | Rouvana |
| Commerce B2B | Daryli |
| Voyage | Rihlo |
| Pharmacie | Pharmax (nom proposé par le porteur) |
| Mobilité / VTC | Rimaya |
| Emploi | Khedma |

Ces noms sont des propositions de marque, pas une validation juridique. Une recherche web générale peut révéler des collisions, mais ne remplace pas la vérification des marques, sociétés, domaines et stores dans les marchés de lancement. Pharmax doit notamment être traité comme provisoire tant qu’une recherche de disponibilité n’a pas été faite. Les noms visibles sont désormais alignés entre les copies web, le registre de gamme, les identités et manifests des huit apps Flutter, ainsi que le thème mobile partagé. Les clés `utm_source` actuelles restent stables pour ne pas fragmenter les mesures déjà définies. Les références internes de packages et les domaines `*.leopardo.app` restent inchangés pour ne pas casser les builds ou le routage avant validation DNS et préparation des redirections.

Les icônes restent distinctes par verticale; leur cohérence avec les nouveaux noms doit être revue par le design avant publication store. Les textes, titres SEO/OG, manifests et libellés natifs ont été renommés. Les noms de packages, identifiants de bundles, domaines et comptes éditeur des stores ne sont pas renommés par cette mise à jour.

## Organisation marketing et production vidéo

Le dossier `docs/marketing/` du dépôt est la source éditoriale maintenue : 38 scripts vidéo (`scripts-video.json`), traductions, storyboards, calendrier et générateur de portail (`build_marketing.py`). L’export Markdown/HTML est dérivé des JSON; les JSON doivent être modifiés avant de régénérer les pages. Dans les dépôts GitHub consultés, `smmp` est un backend de planification sociale et `vitrineleopardo` un ancien site Firebase; aucun ne paraît être le référentiel maître du plan vidéo actuel. Je n’ai pas trouvé d’organisation GitHub séparée dans le compte consulté. Le référentiel interne ci-dessus est donc celui à mettre à jour pour ce contenu.

## Brief et prompts vidéo à utiliser avec les noms de travail

### Prompt maître

> Tu es réalisateur et monteur pour une suite de produits métiers destinée aux entreprises de terrain. Produis une vidéo à partir du script et des captures réelles fournis. Respecte le nom de travail et l’identité de la verticale indiquée; ne réutilise pas Leopardo comme nom de produit spécialisé. N’invente aucune fonction, intégration, donnée, client, paiement ou notification. Toute interface doit être une capture du produit présent dans le dépôt ou une capture de démonstration explicitement marquée. N’affiche un domaine qu’après validation DNS et juridique. Le master doit rester compréhensible sans son, avoir des sous-titres relus et garder les textes dans les zones sûres de chaque réseau. Livrer 16:9, 9:16 et 1:1, SRT/VTT, miniature, shot-list avec source de chaque capture et liste des promesses vérifiées. Si une fonction n’est pas activée dans le parcours filmé, la retirer du script.

### Prompts par verticale

1. **Rihlo — Voyage** — Montre une agence qui publie une offre réelle, reçoit une demande et suit son dossier. Ne montre pas un paiement en ligne si le scénario de paiement voyage n’a pas été validé en bout en bout. CTA : découvrir les offres de l’agence.
2. **Pharmax — Pharmacie** — Montre la recherche d’une pharmacie, la fiche et les informations réellement disponibles. Ne suggère ni diagnostic, ni prescription, ni vente en ligne de médicaments sans validation réglementaire et produit.
3. **Khedma — Emploi** — Montre la recherche d’une offre, le détail, la candidature et le suivi seulement si ces étapes sont raccordées sur la surface filmée. Flouter les CV et données personnelles.
4. **Rouvana — Hôtellerie / séjours** — Montre la fiche établissement, les hébergements, disponibilités et demande de réservation. Ne qualifie pas une demande de réservation de réservation confirmée ou payée.
5. **Zawqa — Restaurant** — Montrer le menu public et le parcours commande, puis la prise en charge en salle/cuisine uniquement depuis les écrans réels. Payer seulement dans l’environnement de démonstration si le PSP tenant est activé.
6. **Tijaroq — Retail / marché** — Montrer catalogue, produit et panier. Pour le checkout, préciser le moyen réellement activé sur la boutique filmée et montrer son état de paiement réel.
7. **Daryli — Commerce B2B / trade** — Montrer la découverte de sociétés et la prise de contact ou le parcours de demande existant. Ne simuler ni transaction internationale ni logistique automatisée non disponibles.
8. **Rimaya — Mobilité / VTC** — Montrer la découverte d’opérateurs et la demande de trajet disponible. Ne promettre ni géolocalisation live, ni paiement intégré, ni assignation de chauffeur sans capture du flux fonctionnel.

### Reprise des scripts existants

Ne pas faire de remplacement global des mots « Leopardo » dans les 38 scripts : certains parlent de la plateforme opératrice ou d’une offre B2B et non d’une marque de verticale. Quand le registre de noms est approuvé, revoir chaque script VID par VID : marque affichée, app filmée, scénario prouvé, CTA, lien, sous-titres et déclinaisons FR/EN/TR/AR. Régénérer ensuite les sorties avec `build_marketing.py`.

## Séquence de fermeture recommandée

1. Valider la matrice produit/parcours et la liste de huit marques après contrôle de disponibilité dans les pays visés.
2. Terminer les parcours mobiles manquants Super Admin (connecteurs et passerelles) ou décider explicitement qu’ils restent web-only.
3. Tester un paiement par type de surface, avec compte tenant, webhook, remboursement/annulation et confirmation au client; afficher seulement les moyens réellement opérationnels.
4. Relier les secrets de connecteurs tenant au transport d’envoi, ou retirer du catalogue les connecteurs qui ne sont pas consommés. Ajouter l’envoi transactionnel aux clients finaux avec préférences/consentement adaptés.
5. Implémenter seulement après accord de l’offre la promotion pilote d’un an, le prix de renouvellement et l’échéancier visible au checkout. Garder l’option lifetime hors service hébergé.
6. Réviser les 38 vidéos, puis produire les exports marketing depuis les sources JSON.
