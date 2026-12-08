# Plan de distribution — Vitrines Grand Public (8 Verticales Web + Mobiles)

> **Périmètre** : acquisition, découvrabilité et adoption des **8 vitrines grand public** (`tablo.app`, `soko.app`, `sejora.com`, `prosource.africa`, `tikeo.app`, `officina.app`, `korsa.app`, `postul.jobs`) et des **9 applications mobiles grand public** (`leopardo_public` + 8 apps dédiées `leopardo_*_app`), en complément du plan B2B SaaS (`PLAN_DISTRIBUTION.md` et `docs/marketing/strategie-distribution.md`).
>
> **Règle de vérité** : aucune métrique d'adoption ni de conversion n'est affichée sans mesure datée (`docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md`). Tout exemple d'établissement reste fictif (`check-public-docs-no-pii.sh`).

---

## 1. Architecture de distribution double-face

Le réseau grand public fonctionne sur une boucle **offre activée → trafic organique/local → transaction → rétention fournisseur** :

```
   1. ACTIVATION OFFRE (Tenant SaaS — opt-in fail-closed)
      Un établissement publie son profil / catalogue / trajets / offres.
            ↓
   2. ANCRAGE D'IDENTITÉ INDÉPENDANTE (Web + Mobile)
      Domaine dédié (*.leopardo.app) + Sitemap isolé + Schema.org + PWA + App dédiée (com.leopardo.*)
            ↓
   3. CAPTATION GRAND PUBLIC (SEO local, QR terrain, vidéos courtes, liens directs)
      Le consommateur découvre et agit sans jamais voir le back-office B2B (cloisonnement 404).
            ↓
   4. TRANSACTION & PREUVE D'USAGE (commande, réservation, devis, candidature, suivi)
      Le commerçant / prestataire reçoit de vrais clients → rétention et recommandation.
```

---

## 2. Identité canonique et surface par verticale

| # | Verticale | Marque | Domaine web dédié | App Flutter dédiée | Application ID | Schema.org cible | Point d'entrée transactionnel |
|---|---|---|---|---|---|---|---|
| 1 | **Restaurants** | **Tablo** | `tablo.app` | `leopardo_restaurant_app` | `com.leopardo.restaurant` | `FoodEstablishment` | Annuaire, fiches, `/shop`, `/order` |
| 2 | **Marché (Retail)** | **Soko** | `soko.app` | `leopardo_retail_app` | `com.leopardo.retail` | `Store` | Catalogue, `/produits`, `/panier`, `/commande`, `/paiement`, `/suivi` |
| 3 | **Séjours (Hôtellerie)** | **Sejora** | `sejora.com` | `leopardo_hospitality_app` | `com.leopardo.hospitality` | `LodgingBusiness` | Hébergements, chambres, demande de séjour |
| 4 | **Entreprises (Trade)** | **ProSource** | `prosource.africa` | `leopardo_trade_app` | `com.leopardo.trade` | `Organization` | Annuaire B2B, demandes de devis |
| 5 | **Billets (Voyage)** | **Tikeo** | `tikeo.app` | `leopardo_travel_app` | `com.leopardo.travel` | `TravelAgency` | Trajets datés, `/travel/contact`, `/confirmation` |
| 6 | **Pharmacies** | **Officina** | `officina.app` | `leopardo_pharmacy_app` | `com.leopardo.pharmacy` | `Pharmacy` | Officines de garde, horaires et localisation |
| 7 | **Mobilité (VTC)** | **Korsa** | `korsa.app` | `leopardo_mobility_app` | `com.leopardo.mobility` | `LocalBusiness` | Opérateurs VTC et mise en relation |
| 8 | **Emploi (Carrières)** | **Postul** | `postul.jobs` | `leopardo_careers_app` | `com.leopardo.careers` | `EmploymentAgency` | Entreprises qui recrutent, offres, candidature, `/emploi/suivi` |
| — | **Portail unifié** | **Leopardo Découvrir** | `decouvrir.leopardo.app` (`/decouvrir`) | `leopardo_public` | `com.leopardo.publicapp` | Hub multi-verticales | Point d'entrée transversal des 8 verticales |

---

## 3. Les 5 canaux de distribution des vitrines

| Canal | Mécanisme concret | Verticales prioritaires | Preuve attendue |
|---|---|---|---|
| **A. SEO vertical cloisonné** | Un `sitemap.xml` dédié par hôte, balises `hreflang` (`fr`/`en`/`tr`/`ar`), données structurées Schema.org, zéro mélange avec `/business/*`. | Toutes (8) | URL indexées dans Search Console par domaine |
| **B. Terrain & QR en point de vente** | QR code posé en caisse, sur table, sur ticket ou en vitrine physique pointant directement vers `tablo.app/<slug>` ou `soko.app/<slug>` + bannière d'installation PWA. | Tablo, Soko, Sejora, Officina | Scans + installations PWA / sessions |
| **C. App Stores (ASO dédié)** | 8 fiches séparées sur Google Play et App Store + app compagnon `leopardo_public`, utilisant des noms courts distincts, icônes propres et Deep Links dédiés. | Toutes (8 + hub) | Pages Store publiées et liens vérifiés |
| **D. Vidéos courtes & démos consommateurs** | 9 scripts dédiés (`SURF-00` à `SURF-08`, annexe de ce document) diffusés en Reels / TikTok / Shorts / YouTube avec CTA vers le domaine dédié. | Toutes (8 + hub) | URL de publication dans `SUIVI.md` |
| **E. Rétention par suivi & compte public** | Suivi de commande (`/suivi`, `/order`), suivi de candidature (`/emploi/suivi`) et espace public favoris/historique incitant au retour direct sur le domaine ou l'app. | Marché, Restaurants, Emploi, Billets | Taux de retour et réachat mesuré |

---

## 4. Vagues de déploiement (ordre strict)

1. **Vague 0 — Socle technique et sécurité (préalable non négociable)** :
   - Cloisonnement strict côté `proxy.ts` (`404` sur `(dashboard)`, `/auth/*`, `/business/*` et les 7 autres verticales depuis chaque domaine dédié).
   - Identités complètes (icônes SVG, images OG 1200×630, manifestes PWA, métadonnées 4 locales).
   - **Infrastructure active** : API Render active (sortir des suspensions free tier `#10062` / `#10063`), domaines DNS dédiés (`tablo.app`, `soko.app`, etc.) configurés, secrets Vercel complets (y compris `trade` `#9384`).
2. **Vague 1 — Verticales transactionnelles immédiates (`Tablo`, `Soko`, `Postul`)** :
   - Parcours complet bout-en-bout disponible ; activation du kit QR terrain + fiches SEO locales + vidéos `SURF-01`, `SURF-02`, `SURF-08`.
3. **Vague 2 — Verticales mobilité & hébergement (`Tikeo`, `Sejora`, `Officina`, `Korsa`)** :
   - Publication continue des trajets, chambres et officines de garde ; diffusion des vidéos `SURF-03`, `SURF-05`, `SURF-06`, `SURF-07`.
4. **Vague 3 — Hub B2B & Portail unifié (`ProSource`, `/decouvrir`, `leopardo_public`)** :
   - Dès provisionnement du projet Vercel `trade` (`prosource.africa`), diffusion de `SURF-04` et campagne d'ensemble `SURF-00`.

---

## 5. Prérequis Go / No-Go avant lancement public

| Contrôle | État technique (code) | Prérequis exploitation (hors git) |
|---|---|---|
| Cloisonnement hôtes web + 404 | ✅ Implémenté et testé (`proxy.ts`) | DNS + projets Vercel par verticale routés |
| Identités 8 vitrines (SVG, OG, PWA, i18n) | ✅ Implémenté (4 locales) | Tests réels de partage OpenGraph sur domaines en ligne |
| Séparation apps mobiles Pro / Public Flutter | ✅ 8 apps dédiées + `leopardo_public` isolées | Certificats de signature iOS/Android et fiches Stores |
| Disponibilité API publique | ⚠️ Dépend du tier d'hébergement | Quotas Render/Neon/Vercel provisionnés (hors free tier 503) |
| Verticale `trade` (`prosource.africa`) | ✅ Code livré | Provisionnement secrets Vercel (`#9384`) |

---

## 6. Plan d'action — issues ouvertes restantes avant lancement (état 2026-12-08)

Ce plan classe les issues ouvertes recensées sur `kitokoh/leopardo-hr` par ordre d'impact sur la mise en distribution réelle (certaines sont déjà portées par les PRs ouvertes `#10440`, `#10446`, `#10459`–`#10463`) :

### Lot 1 — Chaîne de distribution mobile & Play Store (bloquant publication apps)
- `#10456` — Définir la variable de dépôt `DEV_API_BASE_URL` dont dépend la chaîne mobile.
- `#10450` — Ajouter `google-services.json` + plugin `google-services` sur les 18 apps sans canal Firebase.
- `#10457` — Remplacer le skip silencieux de `mobile-distribute-main` par un statut explicite pour les apps hors Firebase.
- `#10455` — Automatiser la publication de l'AAB de production vers Google Play Store au lieu de le jeter.

### Lot 2 — Qualité CI & UI Flutter mobile
- `#10448` — Supprimer l'import inutilisé dans `design_system_ux_test.dart` (`Analyze leopardo_core` rouge sur `main`).
- `#10312` — Annuler le timer `AuthNotifier.checkAuth` à la destruction (`leopardo_employee`).
- `#10449`, `#10451`, `#10452`, `#10453`, `#10454`, `#10458` — Nettoyer les 7 dépendances inutilisées dans `leopardo_hr`, localiser l'erreur de démarrage et les montants (`toStringAsFixed`), supporter le thème clair/tenant et ajouter des tests widgets (`ContractScreen`, `OrganigrammeScreen`).

### Lot 3 — Hygiène CI, gardes et budget documentaire
- `#10324` — Finaliser le retrait LFS des 40 PNG restants (`og/surfaces/*.png` + `screenshots/**/*.png`) pour ne laisser aucun pointeur LFS sous `front/web/public/`.
- `#10313` — Consolider/supprimer les fichiers `.md` obsolètes pour repasser sous le plafond `1922` (`1927` mesuré localement).
- `#10400`, `#10406`, `#10443`, `#10444`, `#10445`, `#10447` — Résoudre les tests backend/gardes rouges (`ControllerCoverageRatchetTest`, 4 bypass `withoutGlobalScope`, `Company::KNOWN_MODULES`, divergence `ModuleRegistry`, 4 assertions périmées, 4 tests d'isolation 403/404).

### Lot 4 — API, sécurité & consolidation B2B / B2C
- `#10388`, `#10389`, `#10398`, `#10441`, `#10442` — Durcir Farm OS (auth/tenant/RBAC), pagination bornée, contrainte UUID `{channel}`, sonde `/health/ready` SMTP, codes et localisation cohérente des erreurs API (401/404/405).
- `#10375`, `#10376`, `#10387` — Consolider les volets B2B (`leopardo-suite`) et B2C (`boutique`) restés hors de `main`.

### Lot 5 — Architecture Web (ADR-0039 étape 1) & 9e verticale Événements
- `#10347`, `#10346`, `#10311` — Extraire `i18n.ts` puis scinder physiquement `(dashboard)` vers `front/dashboard` sur `app.leopardo-rh.com`.
- `#10283` (`#10285`–`#10289`, `#10291`, `#10292`) — Achever la plateforme Événements et sa vitrine `/evenements` (l'intégrer ensuite au registre `public-surfaces` avec sa propre marque).

### Lot 6 — Exploitation & mise en ligne (actions propriétaire hors dépôt)
- `#10322` — Rétablir une stack `dev` saine (Render) et suivre `#10411` (quotas Render / Vercel / Neon / Pages).
- Débloquer le compte Vercel (`Account is blocked`), provisionner les secrets de `trade` (`#9384`), acheter et raccorder les DNS des 8 domaines dédiés (`tablo.app`, `soko.app`, `sejora.com`, `prosource.africa`, `tikeo.app`, `officina.app`, `korsa.app`, `postul.jobs`) + `decouvrir.leopardo.app`.

---

# Annexe — scripts vidéo des 9 surfaces (SURF-00 à SURF-08)

> **Usage** : scripts prêts à produire pour présenter chacune des **8 vitrines grand public**
> (`tablo.app`, `soko.app`, `sejora.com`, `prosource.africa`, `tikeo.app`, `officina.app`, `korsa.app`, `postul.jobs` + applications mobiles dédiées `leopardo_*_app`) côté consommateur final.
> Complète les scripts suite métier B2B de `docs/marketing/scripts-video.json`.
>
> **Règles communes** :
> - Compréhensible **sans le son** (chaque plan porte son texte incrusté à l'écran).
> - Captations réelles des écrans web et mobiles Flutter correspondants.
> - Établissements et personnes d'exemple strictement fictifs.
> - Aucun chiffre de performance non mesuré ni promesse non vérifiée.

## SURF-00 — Portail unifié (`/decouvrir` & `leopardo_public`) — *« Tout votre quotidien local, sans compte imposé »*

- **Formats** : `9:16` (TikTok / Reels / Shorts, `35 s`) et `16:9` (YouTube)
- **Public** : Grand public urbain (clients restaurants, acheteurs retail, voyageurs, candidats)
- **Accroche (0–3 s)** : *« Huit applis à télécharger juste pour réserver une table, un billet et trouver une pharmacie ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Pouce qui défile sur 8 dossiers encombrés d'un téléphone. | **Texte écran** : `Trop d'applis pour votre quotidien ?` | **Voix off** : *« Entre manger, acheter, se déplacer et postuler, votre téléphone déborde d'applis. »*
  - `0:05–0:14` | **Plan** : Ouverture du portail `/decouvrir` et de `leopardo_public`, les 8 cartes verticales colorées apparaissent. | **Texte écran** : `8 services locaux. 1 portail clair.` | **Voix off** : *« Sur le portail public, chaque besoin ouvre son univers dédié : Tablo, Soko, Sejora, Tikeo, Officina, Korsa, ProSource et Postul. »*
  - `0:14–0:26` | **Plan** : Tap sur Tablo → fiche menu, retour → tap sur Officina (pharmacies de garde), puis Postul. | **Texte écran** : `Directement en web ou app dédiée.` | **Voix off** : *« Chaque vitrine a son adresse dédiée, son thème, sa PWA installable ou son app mobile si vous n'utilisez qu'un seul service. »*
  - `0:26–0:35` | **Plan** : Logo + mosaïque des 8 domaines dédiés (`tablo.app`, `soko.app`, etc.). | **Texte écran** : `Essayez sans friction.` | **Voix off** : *« Choisissez votre service, agissez en deux gestes. »*
- **Musique** : Électro-acoustique lumineuse, 108 BPM.
- **CTA** : *« Explorer le portail grand public ou choisir votre vitrine verticale dédiée. »*
- **Prompt IA** : Réalise un film dynamique 9:16 de 35 s montrant la mosaïque des 8 vitrines `public-surfaces`, transition fluide vers des captures réelles web/mobile en palette contrastée, sous-titres synchronisés FR/EN, zéro fausse métrique.

---

## SURF-01 — Tablo (`tablo.app` · `leopardo_restaurant_app`) — *« Voir la vraie carte, commander ou réserver en deux gestes »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Terre cuite `#C2410C` / Ambre `#F59E0B`
- **Accroche (0–3 s)** : *« Scanner un PDF flou pour choisir son plat, c'est fini. »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Gros plan sur un client qui zoome laborieusement un PDF illisible au restaurant. | **Texte écran** : `Un PDF flou en guise de menu ?` | **Voix off** : *« Encore un menu en PDF impossible à lire sur mobile ? »*
  - `0:05–0:15` | **Plan** : Accès à `tablo.app`, recherche par ville/cuisine, ouverture d'une fiche fictive (*Chez Marcel*). | **Texte écran** : `tablo.app` | **Voix off** : *« Sur Tablo, parcourez les cartes vivantes près de chez vous, filtres clairs et plats disponibles en direct. »*
  - `0:15–0:24` | **Plan** : Sélection d'un plat, passage au panier `/shop`, validation de commande `/order`. | **Texte écran** : `Carte directe · Commande en ligne` | **Voix off** : *« Commandez sur place, à emporter ou en livraison, avec suivi immédiat de votre commande. »*
  - `0:24–0:30` | **Plan** : Écran de confirmation + icône SVG Tablo et lien vers l'app dédiée. | **Texte écran** : `tablo.app` | **Voix off** : *« Vos meilleures tables, à portée de main. »*
- **Musique** : Guitare acoustique chaleureuse, 112 BPM.
- **CTA** : *« Trouvez votre table sur tablo.app ou téléchargez Tablo. »*
- **Prompt IA** : Vidéo 9:16 30 s, tonalité chaleureuse éditoriale (`#FFFBF5` / `#C2410C`), enchaînement scan QR → annuaire `/restaurants` → commande `/shop` → suivi `/order`.

---

## SURF-02 — Soko (`soko.app` · `leopardo_retail_app`) — *« Achetez local en ligne avec un vrai suivi de commande »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Bleu commerce `#1D4ED8` / Cyan `#06B6D4`
- **Accroche (0–3 s)** : *« Commander sur un message DM et croiser les doigts pour la livraison ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Messagerie confuse avec captures d'écran de virements sans confirmation. | **Texte écran** : `« C'est disponible ? C'est envoyé ? »` | **Voix off** : *« Plus besoin d'envoyer dix messages pour savoir si un article est en stock. »*
  - `0:05–0:15` | **Plan** : Ouverture de `soko.app`, filtre boutiques et fiches produits. | **Texte écran** : `Stock affiché. Prix clair.` | **Voix off** : *« Sur Soko, chaque commerçant publie son catalogue vérifié avec ses disponibilités. »*
  - `0:15–0:24` | **Plan** : Ajout au `/panier`, tunnel `/commande` + `/paiement`, puis page `/suivi`. | **Texte écran** : `Panier · Paiement · Suivi en direct` | **Voix off** : *« Validez votre panier et suivez votre colis étape par étape jusqu'à la livraison. »*
  - `0:24–0:30` | **Plan** : Écran `/suivi` validé + badge domaine `soko.app`. | **Texte écran** : `soko.app` | **Voix off** : *« Le commerce de proximité, simple et traçable. »*
- **Musique** : Beat pop clair, 118 BPM.
- **CTA** : *« Découvrez les boutiques sur soko.app ou l'app Soko. »*
- **Prompt IA** : Vidéo 9:16 30 s propre et géométrique (`#F8FAFC` / `#1D4ED8`), captures réelles `/boutiques` → `/panier` → `/commande` → `/suivi`.

---

## SURF-03 — Sejora (`sejora.com` · `leopardo_hospitality_app`) — *« Réservez directement auprès de l'établissement »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Émeraude profond `#0F766E` / Or `#D97706`
- **Accroche (0–3 s)** : *« Et si vous réserviez votre séjour directement, sans intermédiaire opaque ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Voyageur comparant plusieurs onglets avec frais cachés en fin de tunnel. | **Texte écran** : `Des frais surprises au dernier clic ?` | **Voix off** : *« Sur les plateformes classiques, la facture change toujours à la dernière page. »*
  - `0:06–0:17` | **Plan** : Navigation sur `sejora.com`, fiche hôtel / résidence fictive (*Riad Atlas*), choix de chambre. | **Texte écran** : `sejora.com` | **Voix off** : *« Sur Sejora, découvrez hôtels et résidences en direct, avec leurs vrais tarifs et disponibilités. »*
  - `0:17–0:25` | **Plan** : Formulaire de demande de séjour simple et confirmation. | **Texte écran** : `Lien direct établissement` | **Voix off** : *« Votre demande arrive directement à la réception, sans détour. »*
  - `0:25–0:30` | **Plan** : Icône Sejora + domaine canonique `sejora.com`. | **Texte écran** : `sejora.com` | **Voix off** : *« Préparez votre prochain départ sereinement. »*
- **Musique** : Piano ambient posé, 92 BPM.
- **CTA** : *« Explorez les établissements sur sejora.com ou Sejora. »*
- **Prompt IA** : Film court éditorial apaisant (`#F6FAF9` / `#0F766E`), transition claire de la fiche hébergement à la confirmation de séjour.

---

## SURF-04 — ProSource (`prosource.africa` · `leopardo_trade_app`) — *« Trouvez vos fournisseurs vérifiés et demandez un devis structuré »*

- **Formats** : `16:9` (`45 s`) & `9:16` (`30 s`) · **Palette** : Indigo `#3730A3` / Slate `#0F172A`
- **Accroche (0–3 s)** : *« Trouver un fournisseur fiable prend encore trois coups de fil et quatre fichiers Excel ? »*
- **Découpage** :
  - `0:00–0:07` | **Plan** : Acheteur B2B jonglant entre cartes de visite et PDF sans réponse. | **Texte écran** : `Des demandes de devis sans suivi ?` | **Voix off** : *« En B2B, qualifier un fournisseur et suivre un devis reste souvent artisanal. »*
  - `0:07–0:22` | **Plan** : Ouverture de `prosource.africa`, recherche par secteur/ville, consultation d'une fiche entreprise publique. | **Texte écran** : `Profils publiés & vérifiables` | **Voix off** : *« ProSource réunit les catalogues professionnels publiés par les fournisseurs actifs : spécialités, contacts et zones couvertes. »*
  - `0:22–0:36` | **Plan** : Envoi d'une demande commerciale structurée depuis la fiche publique. | **Texte écran** : `Devis clair. Réponse suivie.` | **Voix off** : *« Envoyez votre besoin structuré en quelques clics et recevez une réponse suivie. »*
  - `0:36–0:45` | **Plan** : Écran récapitulatif + domaine `prosource.africa`. | **Texte écran** : `prosource.africa` | **Voix off** : *« Sourcer vos partenaires pro devient aussi simple qu'une recherche. »*
- **Musique** : Synthé corporate sobre, 100 BPM.
- **CTA** : *« Consultez l'annuaire pro sur prosource.africa. »*
- **Prompt IA** : Vidéo B2B sobre (`#F8FAFC` / `#3730A3`), captations de l'annuaire `/entreprises` et d'une fiche fournisseur + formulaire de devis.

---

## SURF-05 — Tikeo (`tikeo.app` · `leopardo_travel_app`) — *« Horaires datés, places disponibles, confirmation immédiate »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Bleu ciel `#0369A1` / Ambre `#F59E0B`
- **Accroche (0–3 s)** : *« Faire la queue au guichet juste pour savoir s'il reste une place demain ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Voyageur devant un guichet fermé avec sa valise. | **Texte écran** : `Encore une place sur le départ de 8 h ?` | **Voix off** : *« Se déplacer ne devrait pas commencer par l'incertitude sur les horaires. »*
  - `0:05–0:15` | **Plan** : Recherche sur `tikeo.app` par ville de départ, arrivée et date. | **Texte écran** : `Départs datés en temps réel` | **Voix off** : *« Sur Tikeo, comparez les départs publiés par les agences et transporteurs à la date voulue. »*
  - `0:15–0:24` | **Plan** : Choix du trajet, sélection du siège / passage à `/travel/contact` et `/confirmation`. | **Texte écran** : `Places · Réservation · Billet prêt` | **Voix off** : *« Choisissez votre départ, confirmez vos coordonnées et retrouvez votre référence de billet. »*
  - `0:24–0:30` | **Plan** : Écran `/confirmation` + logo `tikeo.app`. | **Texte écran** : `tikeo.app` | **Voix off** : *« Votre trajet, réservé avant même d'arriver en gare. »*
- **Musique** : Rythme dynamique voyage, 116 BPM.
- **CTA** : *« Réservez votre trajet sur tikeo.app ou Tikeo. »*
- **Prompt IA** : Spot 9:16 30 s ultra lisible (`#F0F9FF` / `#0369A1`), mettant en avant le sélecteur de trajets, le plan de sièges et la confirmation.

---

## SURF-06 — Officina (`officina.app` · `leopardo_pharmacy_app`) — *« L'officine ouverte ou de garde la plus proche, tout de suite »*

- **Formats** : `9:16` (`25 s`) · **Palette** : Vert médical `#15803D` / Menthe `#10B981`
- **Accroche (0–3 s)** : *« 22 heures. Une ordonnance urgente. Quelle pharmacie est vraiment de garde ce soir ? »*
- **Découpage** :
  - `0:00–0:05` | **Plan** : Voiture garée la nuit devant un rideau baissé, personne cherchant sur son téléphone. | **Texte écran** : `Quelle pharmacie est ouverte maintenant ?` | **Voix off** : *« La nuit ou le week-end, trouver une pharmacie ouverte devient vite une course. »*
  - `0:05–0:15` | **Plan** : Ouverture de `officina.app`, filtre **De garde / Ouverte**, fiche fictive (*Pharmacie Ennour*). | **Texte écran** : `De garde · Horaires vérifiés` | **Voix off** : *« Sur Officina, consultez les officines publiées avec leurs horaires et leur statut de garde. »*
  - `0:15–0:25` | **Plan** : Vue adresse + itinéraire/contact direct + marque `officina.app`. | **Texte écran** : `officina.app` | **Voix off** : *« Adresse exacte, contact direct : allez directement au bon endroit. »*
- **Musique** : Calme et rassurante, 90 BPM.
- **CTA** : *« Gardez officina.app en raccourci ou installez Officina. »*
- **Prompt IA** : Spot court utilitaire 25 s en 9:16 (`#F4FBF7` / `#15803D`), badge « De garde » mis en valeur sans aucune promesse médicale exagérée.

---

## SURF-07 — Korsa (`korsa.app` · `leopardo_mobility_app`) — *« Vos opérateurs locaux de mobilité en contact direct »*

- **Formats** : `9:16` (`30 s`) · **Palette** : Graphite `#0F172A` / Violet `#6D28D9`
- **Accroche (0–3 s)** : *« Besoin d'un transfert aéroport ou d'un chauffeur local fiable à l'heure prévue ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Voyageur attendant devant le terminal d'arrivée avec ses bagages. | **Texte écran** : `Un chauffeur confirmé à l'arrivée ?` | **Voix off** : *« Pour un transfert ou un trajet urbain, le plus dur est de trouver un opérateur fiable à l'avance. »*
  - `0:06–0:17` | **Plan** : Accès à `korsa.app`, affichage des flottes/opérateurs publiés et zones couvertes. | **Texte écran** : `Flottes locales publiées` | **Voix off** : *« Sur Korsa, retrouvez les opérateurs et flottes locales publiés sur la plateforme. »*
  - `0:17–0:25` | **Plan** : Consultation fiche opérateur et prise de contact directe. | **Texte écran** : `Contact direct opérateur` | **Voix off** : *« Contactez directement l'opérateur adapté à votre besoin de trajet. »*
  - `0:25–0:30` | **Plan** : Icône Korsa + `korsa.app`. | **Texte écran** : `korsa.app` | **Voix off** : *« Votre mobilité, directement avec les pros locaux. »*
- **Musique** : Urbain fluide minimal, 114 BPM.
- **CTA** : *« Trouvez un opérateur sur korsa.app ou Korsa. »*
- **Prompt IA** : Film moderne 9:16 30 s (`#F8FAFC` / `#6D28D9`), typographie moderne contrastée, captation des fiches `/operateurs`.

---

## SURF-08 — Postul (`postul.jobs` · `leopardo_careers_app`) — *« Les vraies offres des entreprises qui recrutent, avec suivi transparent »*

- **Formats** : `9:16` (`35 s`) & `16:9` (`45 s`) · **Palette** : Marine `#1E3A8A` / Émeraude `#059669`
- **Accroche (0–3 s)** : *« Envoyer son CV dans un trou noir sans jamais savoir si quelqu'un l'a lu ? »*
- **Découpage** :
  - `0:00–0:06` | **Plan** : Candidat actualisant sa boîte mail vide après plusieurs candidatures envoyées. | **Texte écran** : `Aucune nouvelle après votre CV ?` | **Voix off** : *« Postuler sans jamais connaître le statut de sa candidature décourage les meilleurs profils. »*
  - `0:06–0:16` | **Plan** : Navigation sur `postul.jobs`, découverte de l'annuaire des entreprises qui recrutent. | **Texte écran** : `postul.jobs` | **Voix off** : *« Sur Postul, explorez directement les entreprises actives qui publient leurs postes ouverts. »*
  - `0:16–0:26` | **Plan** : Dépôt de candidature avec code de suivi généré, puis ouverture de `/emploi/suivi`. | **Texte écran** : `Code de suivi unique · Statut réel` | **Voix off** : *« Chaque candidature génère votre code de suivi pour consulter son avancement réel. »*
  - `0:26–0:35` | **Plan** : Écran `/emploi/suivi` + icône Postul `postul.jobs`. | **Texte écran** : `Votre candidature, enfin visible.` | **Voix off** : *« Postulez directement auprès des employeurs, avec visibilité du premier jour. »*
- **Musique** : Percussions claires et motivantes, 110 BPM.
- **CTA** : *« Consultez les offres sur postul.jobs ou l'app Postul. »*
- **Prompt IA** : Vidéo 9:16 35 s (`#F8FAFC` / `#1E3A8A` + `#059669`), démontrant `/emploi`, le dépôt de candidature et la saisie du jeton sur `/emploi/suivi`.
