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

## Noms des vitrines : décision de prudence

Objectif retenu : chaque verticale aura un nom autonome, sans préfixe « Leopardo », et gardera sa propre icône, palette, domaine, fiche store et pied de page légal. Le nom de la société opératrice peut rester dans les mentions légales, sans apparaître comme marque produit.

Je ne verrouille pas de nouveaux noms de production sur la seule base d’une recherche web générale. Plusieurs pistes déjà évoquées sont occupées dans les secteurs voisins ou exacts : Pharmax/pharma, Stayvora/hébergement, Servora et Zestia/restauration, Talentry/Talora/emploi, Kivora/Souqly/commerce, Kargora/transport et Masari/Routiva/mobilité. L’interface web peut donc être autonome, mais les noms candidats doivent passer par une vérification ciblée des marques, sociétés, domaines et stores dans les marchés de lancement.

Avant de remplacer les noms dans le code, préparer un registre validé pour les huit verticales, les apps mobile et les domaines. La migration doit ensuite changer ensemble les textes localisés, métadonnées SEO/OG, manifests PWA, noms et icônes Flutter, domaines autorisés/CORS, liens marketing et éventuels identifiants de stores. Les icônes actuelles sont distinctes par verticale, mais leur cohérence avec les futurs noms doit être revue par une personne design.

## Organisation marketing et production vidéo

Le dossier `docs/marketing/` du dépôt est la source éditoriale maintenue : 38 scripts vidéo (`scripts-video.json`), traductions, storyboards, calendrier et générateur de portail (`build_marketing.py`). L’export Markdown/HTML est dérivé des JSON; les JSON doivent être modifiés avant de régénérer les pages. Dans les dépôts GitHub consultés, `smmp` est un backend de planification sociale et `vitrineleopardo` un ancien site Firebase; aucun ne paraît être le référentiel maître du plan vidéo actuel. Je n’ai pas trouvé d’organisation GitHub séparée dans le compte consulté. Le référentiel interne ci-dessus est donc celui à mettre à jour pour ce contenu.

## Brief et prompts vidéo à utiliser après validation des noms

### Prompt maître

> Tu es réalisateur et monteur pour une suite de produits métiers destinée aux entreprises de terrain. Produis une vidéo à partir du script et des captures réelles fournis. Respecte la marque autonome de la verticale indiquée, son logo officiel et sa palette extraite du dépôt; ne réutilise pas le nom Leopardo comme nom produit. N’invente aucune fonction, intégration, donnée, client, paiement ou notification. Toute interface doit être une capture du produit présent dans le dépôt ou une capture de démonstration explicitement marquée. Affiche un CTA vérifiable et l’URL/domain name après validation. Le master doit rester compréhensible sans son, avoir des sous-titres relus et garder les textes dans les zones sûres de chaque réseau. Livrer 16:9, 9:16 et 1:1, SRT/VTT, miniature, shot-list avec source de chaque capture et liste des promesses vérifiées. Si une fonction n’est pas activée dans le parcours filmé, la retirer du script.

### Prompts par verticale

1. **Voyage** — Montre une agence qui publie une offre réelle, reçoit une demande et suit son dossier. Ne montre pas un paiement en ligne si le scénario de paiement voyage n’a pas été validé en bout en bout. CTA : découvrir les offres de l’agence.
2. **Pharmacie** — Montre la recherche d’une pharmacie, la fiche et les informations réellement disponibles. Ne suggère ni diagnostic, ni prescription, ni vente en ligne de médicaments sans validation réglementaire et produit.
3. **Emploi** — Montre la recherche d’une offre, le détail, la candidature et le suivi seulement si ces étapes sont raccordées sur la surface filmée. Flouter les CV et données personnelles.
4. **Hôtellerie / séjours** — Montre la fiche établissement, les hébergements, disponibilités et demande de réservation. Ne qualifie pas une demande de réservation de réservation confirmée ou payée.
5. **Restaurant** — Montrer le menu public et le parcours commande, puis la prise en charge en salle/cuisine uniquement depuis les écrans réels. Payer seulement dans l’environnement de démonstration si le PSP tenant est activé.
6. **Retail / marché** — Montrer catalogue, produit et panier. Pour le checkout, préciser le moyen réellement activé sur la boutique filmée et montrer son état de paiement réel.
7. **Commerce B2B / trade** — Montrer la découverte de sociétés et la prise de contact ou le parcours de demande existant. Ne simuler ni transaction internationale ni logistique automatisée non disponibles.
8. **Mobilité / VTC** — Montrer la découverte d’opérateurs et la demande de trajet disponible. Ne promettre ni géolocalisation live, ni paiement intégré, ni assignation de chauffeur sans capture du flux fonctionnel.

### Reprise des scripts existants

Ne pas faire de remplacement global des mots « Leopardo » dans les 38 scripts : certains parlent de la plateforme opératrice ou d’une offre B2B et non d’une marque de verticale. Quand le registre de noms est approuvé, revoir chaque script VID par VID : marque affichée, app filmée, scénario prouvé, CTA, lien, sous-titres et déclinaisons FR/EN/TR/AR. Régénérer ensuite les sorties avec `build_marketing.py`.

## Séquence de fermeture recommandée

1. Valider la matrice produit/parcours et la liste de huit marques après contrôle de disponibilité dans les pays visés.
2. Terminer les parcours mobiles manquants Super Admin (connecteurs et passerelles) ou décider explicitement qu’ils restent web-only.
3. Tester un paiement par type de surface, avec compte tenant, webhook, remboursement/annulation et confirmation au client; afficher seulement les moyens réellement opérationnels.
4. Relier les secrets de connecteurs tenant au transport d’envoi, ou retirer du catalogue les connecteurs qui ne sont pas consommés. Ajouter l’envoi transactionnel aux clients finaux avec préférences/consentement adaptés.
5. Implémenter seulement après accord de l’offre la promotion pilote d’un an, le prix de renouvellement et l’échéancier visible au checkout. Garder l’option lifetime hors service hébergé.
6. Réviser les 38 vidéos, puis produire les exports marketing depuis les sources JSON.
