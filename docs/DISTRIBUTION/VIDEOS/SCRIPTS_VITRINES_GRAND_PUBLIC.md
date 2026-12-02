# Scripts vidéo — Vitrines Grand Public (Hub + 8 Verticales)

> **Usage** : scripts prêts à produire pour présenter chacune des **8 vitrines grand public** (`*.leopardo.app` + applications mobiles dédiées `leopardo_*_app`) côté consommateur final. Complète les scripts suite métier B2B de `docs/marketing/scripts-video.json`.
>
> **Règles communes** :
> - Compréhensible **sans le son** (chaque plan porte son texte incrusté à l'écran).
> - Captations réelles des écrans web (`*.leopardo.app`) et mobiles Flutter correspondants.
> - Établissements et personnes d'exemple strictement fictifs.
> - Aucun chiffre de performance non mesuré ni promesse non vérifiée.

---

## SURF-00 — Portail unifié (`/decouvrir` & `leopardo_public`) — *« Tout votre quotidien local, sans compte imposé »*

- **Formats** : `9:16` (TikTok / Reels / Shorts, `35 s`) et `16:9` (YouTube)
- **Public** : Grand public urbain (clients restaurants, acheteurs retail, voyageurs, candidats)
- **Accroche (0–3 s)** : *« Huit applis à télécharger juste pour réserver une table, un billet et trouver une pharmacie ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Pouce qui défile sur 8 dossiers encombrés d'un téléphone. | **Texte écran** : `Trop d'applis pour votre quotidien ?` | **Voix off** : *« Entre manger, acheter, se déplacer et postuler, votre téléphone déborde d'applis. »*
  - `0:05–0:14` | **Plan** : Ouverture du portail `/decouvrir` et de `leopardo_public`, les 8 cartes verticales colorées apparaissent. | **Texte écran** : `8 services locaux. 1 portail clair.` | **Voix off** : *« Sur le portail public, chaque besoin ouvre son univers dédié : restaurants, marché, séjours, billets, pharmacies, mobilité, entreprises et emploi. »*
  - `0:14–0:26` | **Plan** : Tap sur Restaurants → fiche menu, retour → tap sur Pharmacies de garde, puis Emploi. | **Texte écran** : `Directement en web ou app dédiée.` | **Voix off** : *« Chaque vitrine a son adresse dédiée, son thème, sa PWA installable ou son app mobile si vous n'utilisez qu'un seul service. »*
  - `0:26–0:35` | **Plan** : Logo + mosaïque des 8 domaines `*.leopardo.app`. | **Texte écran** : `Essayez sans friction.` | **Voix off** : *« Choisissez votre service, agissez en deux gestes. »*
- **Musique** : Électro-acoustique lumineuse, 108 BPM.
- **CTA** : *« Explorer le portail grand public ou choisir votre vitrine verticale dédiée. »*
- **Prompt IA** : Réalise un film dynamique 9:16 de 35 s montrant la mosaïque des 8 vitrines `public-surfaces`, transition fluide vers des captures réelles web/mobile en palette contrastée, sous-titres synchronisés FR/EN, zéro fausse métrique.

---

## SURF-01 — Restaurants (`restaurants.leopardo.app` · `leopardo_restaurant_app`) — *« Voir la vraie carte, commander ou réserver en deux gestes »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Terre cuite `#C2410C` / Ambre `#F59E0B`
- **Accroche (0–3 s)** : *« Scanner un PDF flou pour choisir son plat, c'est fini. »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Gros plan sur un client qui zoome laborieusement un PDF illisible au restaurant. | **Texte écran** : `Un PDF flou en guise de menu ?` | **Voix off** : *« Encore un menu en PDF impossible à lire sur mobile ? »*
  - `0:05–0:15` | **Plan** : Accès à `restaurants.leopardo.app`, recherche par ville/cuisine, ouverture d'une fiche fictive (*Chez Marcel*). | **Texte écran** : `restaurants.leopardo.app` | **Voix off** : *« Sur Restaurants, parcourez les cartes vivantes près de chez vous, filtres clairs et plats disponibles en direct. »*
  - `0:15–0:24` | **Plan** : Sélection d'un plat, passage au panier `/shop`, validation de commande `/order`. | **Texte écran** : `Carte directe · Commande en ligne` | **Voix off** : *« Commandez sur place, à emporter ou en livraison, avec suivi immédiat de votre commande. »*
  - `0:24–0:30` | **Plan** : Écran de confirmation + icône SVG Restaurants et lien vers l'app dédiée. | **Texte écran** : `restaurants.leopardo.app` | **Voix off** : *« Vos meilleures tables, à portée de main. »*
- **Musique** : Guitare acoustique chaleureuse, 112 BPM.
- **CTA** : *« Trouvez votre table sur restaurants.leopardo.app ou téléchargez Leopardo Restaurants. »*
- **Prompt IA** : Vidéo 9:16 30 s, tonalité chaleureuse éditoriale (`#FFFBF5` / `#C2410C`), enchaînement scan QR → annuaire `/restaurants` → commande `/shop` → suivi `/order`.

---

## SURF-02 — Marché (`marche.leopardo.app` · `leopardo_retail_app`) — *« Achetez local en ligne avec un vrai suivi de commande »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Bleu commerce `#1D4ED8` / Cyan `#06B6D4`
- **Accroche (0–3 s)** : *« Commander sur un message DM et croiser les doigts pour la livraison ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Messagerie confuse avec captures d'écran de virements sans confirmation. | **Texte écran** : `« C'est disponible ? C'est envoyé ? »` | **Voix off** : *« Plus besoin d'envoyer dix messages pour savoir si un article est en stock. »*
  - `0:05–0:15` | **Plan** : Ouverture de `marche.leopardo.app`, filtre boutiques et fiches produits. | **Texte écran** : `Stock affiché. Prix clair.` | **Voix off** : *« Sur Marché, chaque commerçant publie son catalogue vérifié avec ses disponibilités. »*
  - `0:15–0:24` | **Plan** : Ajout au `/panier`, tunnel `/commande` + `/paiement`, puis page `/suivi`. | **Texte écran** : `Panier · Paiement · Suivi en direct` | **Voix off** : *« Validez votre panier et suivez votre colis étape par étape jusqu'à la livraison. »*
  - `0:24–0:30` | **Plan** : Écran `/suivi` validé + badge domaine `marche.leopardo.app`. | **Texte écran** : `marche.leopardo.app` | **Voix off** : *« Le commerce de proximité, simple et traçable. »*
- **Musique** : Beat pop clair, 118 BPM.
- **CTA** : *« Découvrez les boutiques sur marche.leopardo.app ou l'app Leopardo Marché. »*
- **Prompt IA** : Vidéo 9:16 30 s propre et géométrique (`#F8FAFC` / `#1D4ED8`), captures réelles `/boutiques` → `/panier` → `/commande` → `/suivi`.

---

## SURF-03 — Séjours (`sejours.leopardo.app` · `leopardo_hospitality_app`) — *« Réservez directement auprès de l'établissement »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Émeraude profond `#0F766E` / Or `#D97706`
- **Accroche (0–3 s)** : *« Et si vous réserviez votre séjour directement, sans intermédiaire opaque ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Voyageur comparant plusieurs onglets avec frais cachés en fin de tunnel. | **Texte écran** : `Des frais surprises au dernier clic ?` | **Voix off** : *« Sur les plateformes classiques, la facture change toujours à la dernière page. »*
  - `0:06–0:17` | **Plan** : Navigation sur `sejours.leopardo.app`, fiche hôtel / résidence fictive (*Riad Atlas*), choix de chambre. | **Texte écran** : `sejours.leopardo.app` | **Voix off** : *« Sur Séjours, découvrez hôtels et résidences en direct, avec leurs vrais tarifs et disponibilités. »*
  - `0:17–0:25` | **Plan** : Formulaire de demande de séjour simple et confirmation. | **Texte écran** : `Lien direct établissement` | **Voix off** : *« Votre demande arrive directement à la réception, sans détour. »*
  - `0:25–0:30` | **Plan** : Icône Séjours + domaine canonique `sejours.leopardo.app`. | **Texte écran** : `sejours.leopardo.app` | **Voix off** : *« Préparez votre prochain départ sereinement. »*
- **Musique** : Piano ambient posé, 92 BPM.
- **CTA** : *« Explorez les établissements sur sejours.leopardo.app ou Leopardo Séjours. »*
- **Prompt IA** : Film court éditorial apaisant (`#F6FAF9` / `#0F766E`), transition claire de la fiche hébergement à la confirmation de séjour.

---

## SURF-04 — Entreprises / B2B (`entreprises.leopardo.app` · `leopardo_trade_app`) — *« Trouvez vos fournisseurs vérifiés et demandez un devis structuré »*

- **Formats** : `16:9` (`45 s`) & `9:16` (`30 s`) · **Palette** : Indigo `#3730A3` / Slate `#0F172A`
- **Accroche (0–3 s)** : *« Trouver un fournisseur fiable prend encore trois coups de fil et quatre fichiers Excel ? »*
- **Découpage** :
  - `0:00–0:07` | **Plan** : Acheteur B2B jonglant entre cartes de visite et PDF sans réponse. | **Texte écran** : `Des demandes de devis sans suivi ?` | **Voix off** : *« En B2B, qualifier un fournisseur et suivre un devis reste souvent artisanal. »*
  - `0:07–0:22` | **Plan** : Ouverture de `entreprises.leopardo.app`, recherche par secteur/ville, consultation d'une fiche entreprise publique. | **Texte écran** : `Profils publiés & vérifiables` | **Voix off** : *« Entreprises réunit les catalogues professionnels publiés par les fournisseurs actifs : spécialités, contacts et zones couvertes. »*
  - `0:22–0:36` | **Plan** : Envoi d'une demande commerciale structurée depuis la fiche publique. | **Texte écran** : `Devis clair. Réponse suivie.` | **Voix off** : *« Envoyez votre besoin structuré en quelques clics et recevez une réponse suivie. »*
  - `0:36–0:45` | **Plan** : Écran récapitulatif + domaine `entreprises.leopardo.app`. | **Texte écran** : `entreprises.leopardo.app` | **Voix off** : *« Sourcer vos partenaires pro devient aussi simple qu'une recherche. »*
- **Musique** : Synthé corporate sobre, 100 BPM.
- **CTA** : *« Consultez l'annuaire pro sur entreprises.leopardo.app. »*
- **Prompt IA** : Vidéo B2B sobre (`#F8FAFC` / `#3730A3`), captations de l'annuaire `/entreprises` et d'une fiche fournisseur + formulaire de devis.

---

## SURF-05 — Billets (`billets.leopardo.app` · `leopardo_travel_app`) — *« Horaires datés, places disponibles, confirmation immédiate »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Bleu ciel `#0369A1` / Ambre `#F59E0B`
- **Accroche (0–3 s)** : *« Faire la queue au guichet juste pour savoir s'il reste une place demain ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Voyageur devant un guichet fermé avec sa valise. | **Texte écran** : `Encore une place sur le départ de 8 h ?` | **Voix off** : *« Se déplacer ne devrait pas commencer par l'incertitude sur les horaires. »*
  - `0:05–0:15` | **Plan** : Recherche sur `billets.leopardo.app` par ville de départ, arrivée et date. | **Texte écran** : `Départs datés en temps réel` | **Voix off** : *« Sur Billets, comparez les départs publiés par les agences et transporteurs à la date voulue. »*
  - `0:15–0:24` | **Plan** : Choix du trajet, sélection du siège / passage à `/travel/contact` et `/confirmation`. | **Texte écran** : `Places · Réservation · Billet prêt` | **Voix off** : *« Choisissez votre départ, confirmez vos coordonnées et retrouvez votre référence de billet. »*
  - `0:24–0:30` | **Plan** : Écran `/confirmation` + logo `billets.leopardo.app`. | **Texte écran** : `billets.leopardo.app` | **Voix off** : *« Votre trajet, réservé avant même d'arriver en gare. »*
- **Musique** : Rythme dynamique voyage, 116 BPM.
- **CTA** : *« Réservez votre trajet sur billets.leopardo.app ou Leopardo Billets. »*
- **Prompt IA** : Spot 9:16 30 s ultra lisible (`#F0F9FF` / `#0369A1`), mettant en avant le sélecteur de trajets, le plan de sièges et la confirmation.

---

## SURF-06 — Pharmacies (`pharmacies.leopardo.app` · `leopardo_pharmacy_app`) — *« L'officine ouverte ou de garde la plus proche, tout de suite »*

- **Formats** : `9:16` (`25 s`) · **Palette** : Vert médical `#15803D` / Menthe `#10B981`
- **Accroche (0–3 s)** : *« 22 heures. Une ordonnance urgente. Quelle pharmacie est vraiment de garde ce soir ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Voiture garée la nuit devant un rideau baissé, personne cherchant sur son téléphone. | **Texte écran** : `Quelle pharmacie est ouverte maintenant ?` | **Voix off** : *« La nuit ou le week-end, trouver une pharmacie ouverte devient vite une course. »*
  - `0:05–0:15` | **Plan** : Ouverture de `pharmacies.leopardo.app`, filtre **De garde / Ouverte**, fiche fictive (*Pharmacie Ennour*). | **Texte écran** : `De garde · Horaires vérifiés` | **Voix off** : *« Sur Pharmacies, consultez les officines publiées avec leurs horaires et leur statut de garde. »*
  - `0:15–0:25` | **Plan** : Vue adresse + itinéraire/contact direct + marque `pharmacies.leopardo.app`. | **Texte écran** : `pharmacies.leopardo.app` | **Voix off** : *« Adresse exacte, contact direct : allez directement au bon endroit. »*
- **Musique** : Calme et rassurante, 90 BPM.
- **CTA** : *« Gardez pharmacies.leopardo.app en raccourci ou installez Leopardo Pharmacies. »*
- **Prompt IA** : Spot court utilitaire 25 s en 9:16 (`#F4FBF7` / `#15803D`), badge « De garde » mis en valeur sans aucune promesse médicale exagérée.

---

## SURF-07 — Mobilité / VTC (`mobilite.leopardo.app` · `leopardo_mobility_app`) — *« Vos opérateurs locaux de mobilité en contact direct »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Graphite `#0F172A` / Violet `#6D28D9`
- **Accroche (0–3 s)** : *« Besoin d'un transfert aéroport ou d'un chauffeur local fiable à l'heure prévue ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Voyageur attendant devant le terminal d'arrivée avec ses bagages. | **Texte écran** : `Un chauffeur confirmé à l'arrivée ?` | **Voix off** : *« Pour un transfert ou un trajet urbain, le plus dur est de trouver un opérateur fiable à l'avance. »*
  - `0:06–0:17` | **Plan** : Accès à `mobilite.leopardo.app`, affichage des flottes/opérateurs publiés et zones couvertes. | **Texte écran** : `Flottes locales publiées` | **Voix off** : *« Sur Mobilité, retrouvez les opérateurs et flottes locales publiés sur la plateforme. »*
  - `0:17–0:25` | **Plan** : Consultation fiche opérateur et prise de contact directe. | **Texte écran** : `Contact direct opérateur` | **Voix off** : *« Contactez directement l'opérateur adapté à votre besoin de trajet. »*
  - `0:25–0:30` | **Plan** : Icône Mobilité + `mobilite.leopardo.app`. | **Texte écran** : `mobilite.leopardo.app` | **Voix off** : *« Votre mobilité, directement avec les pros locaux. »*
- **Musique** : Urbain fluide minimal, 114 BPM.
- **CTA** : *« Trouvez un opérateur sur mobilite.leopardo.app ou Leopardo Mobilité. »*
- **Prompt IA** : Film moderne 9:16 30 s (`#F8FAFC` / `#6D28D9`), typographie moderne contrastée, captation des fiches `/operateurs`.

---

## SURF-08 — Emploi (`emploi.leopardo.app` · `leopardo_careers_app`) — *« Les vraies offres des entreprises qui recrutent, avec suivi transparent »*

- **Formats** : `9:16` (`35 s`) & `16:9` (`45 s`) · **Palette** : Marine `#1E3A8A` / Émeraude `#059669`
- **Accroche (0–3 s)** : *« Envoyer son CV dans un trou noir sans jamais savoir si quelqu'un l'a lu ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Candidat actualisant sa boîte mail vide après plusieurs candidatures envoyées. | **Texte écran** : `Aucune nouvelle après votre CV ?` | **Voix off** : *« Postuler sans jamais connaître le statut de sa candidature décourage les meilleurs profils. »*
  - `0:06–0:16` | **Plan** : Navigation sur `emploi.leopardo.app`, découverte de l'annuaire des entreprises qui recrutent. | **Texte écran** : `emploi.leopardo.app` | **Voix off** : *« Sur Emploi, explorez directement les entreprises actives qui publient leurs postes ouverts. »*
  - `0:16–0:26` | **Plan** : Dépôt de candidature avec code de suivi généré, puis ouverture de `/emploi/suivi`. | **Texte écran** : `Code de suivi unique · Statut réel` | **Voix off** : *« Chaque candidature génère votre code de suivi pour consulter son avancement réel. »*
  - `0:26–0:35` | **Plan** : Écran `/emploi/suivi` + icône Emploi `emploi.leopardo.app`. | **Texte écran** : `Votre candidature, enfin visible.` | **Voix off** : *« Postulez directement auprès des employeurs, avec visibilité du premier jour. »*
- **Musique** : Percussions claires et motivantes, 110 BPM.
- **CTA** : *« Consultez les offres sur emploi.leopardo.app ou l'app Leopardo Emploi. »*
- **Prompt IA** : Vidéo 9:16 35 s (`#F8FAFC` / `#1E3A8A` + `#059669`), démontrant `/emploi`, le dépôt de candidature et la saisie du jeton sur `/emploi/suivi`.
