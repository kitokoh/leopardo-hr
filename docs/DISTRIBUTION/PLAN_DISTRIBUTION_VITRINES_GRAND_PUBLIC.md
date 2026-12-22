# Plan de distribution — Vitrines Grand Public (8 Verticales Web + Mobiles)

> **Périmètre** : acquisition, découvrabilité et adoption des **8 vitrines grand public** (`*.leopardo.app`) et des **9 applications mobiles grand public** (`leopardo_public` + 8 apps dédiées `leopardo_*_app`), en complément du plan B2B SaaS (`PLAN_DISTRIBUTION.md` et `docs/marketing/strategie-distribution.md`). Les noms ci-dessous sont des propositions de marque appliquées au code; leur validation juridique, DNS et stores précède toute publication.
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

| # | Verticale | Marque publique de travail | Domaine web dédié | App Flutter dédiée | Application ID | Schema.org cible | Parcours public |
|---|---|---|---|---|---|---|---|
| 1 | Restaurants | **Zeat** | `restaurants.leopardo.app` | `leopardo_restaurant_app` | `com.leopardo.restaurant` | `FoodEstablishment` | Annuaire, fiches, `/shop`, `/order` |
| 2 | Marché (Retail) | **Tijaroq** | `marche.leopardo.app` | `leopardo_retail_app` | `com.leopardo.retail` | `Store` | Catalogue, `/produits`, `/panier`, `/commande`, `/suivi` |
| 3 | Séjours (Hôtellerie) | **Rouvana** | `sejours.leopardo.app` | `leopardo_hospitality_app` | `com.leopardo.hospitality` | `LodgingBusiness` | Hébergements, chambres, demande de séjour |
| 4 | Commerce B2B (Trade) | **Daryli** | `entreprises.leopardo.app` | `leopardo_trade_app` | `com.leopardo.trade` | `Organization` | Annuaire B2B, demandes de devis |
| 5 | Voyages | **Gvoyage** | `voyages.leopardo.app` | `leopardo_travel_app` | `com.leopardo.travel` | `TravelAgency` | Trajets datés, `/billets` |
| 6 | Pharmacie | **Pharmax** | `pharmax.leopardo.app` | `leopardo_pharmacy_app` | `com.leopardo.pharmacy` | `Pharmacy` | Officines, horaires et localisation |
| 7 | Mobilité (VTC) | **Rimaya** | `mobilite.leopardo.app` | `leopardo_mobility_app` | `com.leopardo.mobility` | `LocalBusiness` | Opérateurs VTC et mise en relation |
| 8 | Emploi | **Khedma** | `carrieres.leopardo.app` | `leopardo_careers_app` | `com.leopardo.careers` | `EmploymentAgency` | Offres, candidatures, `/emploi/suivi` |
| — | Portail unifié | **Leopardo Découvrir** | `/decouvrir` | `leopardo_public` | `com.leopardo.publicapp` | Hub multi-verticales | Point d'entrée transversal |

Les noms et identités publics ne changent pas le nom de la suite métier vendue
aux professionnels : les campagnes SaaS restent **Leopardo**; les vidéos
destinées aux consommateurs affichent le nom de la vitrine concernée. Les
domaines, identifiants et liens de l'ancienne configuration restent des cibles
techniques provisoires tant que le DNS n'est pas validé.

La vitrine et l'application grand public restent gratuites côté consommateur.
L’abonnement du professionnel est une offre séparée : année 1 offerte, puis
renouvellement annuel pour le cloud; une option à vie ne peut concerner qu’une
licence auto-hébergée ([ADR-GTM-003](../GOTO_MARKET/ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md)).
Le checkout actuel ne sait pas encore gérer cette offre; les films et pages
publics ne doivent donc pas annoncer de tarifs, d’année gratuite ou de formule
à vie comme disponibles.

---

## 3. Les 5 canaux de distribution des vitrines

| Canal | Mécanisme concret | Verticales prioritaires | Preuve attendue |
|---|---|---|---|
| **A. SEO vertical cloisonné** | Un `sitemap.xml` dédié par hôte, balises `hreflang` (`fr`/`en`/`tr`/`ar`), données structurées Schema.org, zéro mélange avec `/business/*`. | Toutes (8) | URL indexées dans Search Console par domaine |
| **B. Terrain & QR en point de vente** | QR code posé en caisse, sur table, sur ticket ou en vitrine physique pointant directement vers `restaurants.leopardo.app/<slug>` ou `marche.leopardo.app/<slug>` + bannière d'installation PWA. | Restaurants, Marché, Séjours, Pharmacies | Scans + installations PWA / sessions |
| **C. App Stores (ASO dédié)** | 8 fiches séparées sur Google Play et App Store + app compagnon `leopardo_public`, utilisant des noms courts distincts, icônes propres et Deep Links `*.leopardo.app`. | Toutes (8 + hub) | Pages Store publiées et liens vérifiés |
| **D. Vidéos courtes & démos consommateurs** | 9 scripts et animatiques HTML (`SURF-00` à `SURF-08`, voir annexe) diffusés en Reels / TikTok / Shorts / YouTube avec CTA vers le domaine dédié. | Toutes (8 + hub) | URL de publication dans `SUIVI.md` |
| **E. Rétention par suivi & compte public** | Suivi de commande (`/suivi`, `/order`), suivi de candidature (`/emploi/suivi`) et espace public favoris/historique incitant au retour direct sur le domaine ou l'app. | Marché, Restaurants, Emploi, Billets | Taux de retour et réachat mesuré |

---

## 4. Vagues de déploiement (ordre strict)

1. **Vague 0 — Socle technique et sécurité (préalable non négociable)** :
   - Cloisonnement strict côté `proxy.ts` (`404` sur `(dashboard)`, `/auth/*`, `/business/*` et les 7 autres verticales depuis chaque domaine dédié).
   - Identités complètes (icônes SVG, images OG 1200×630, manifestes PWA, métadonnées 4 locales).
   - **Infrastructure active** : API Render active (sortir des suspensions free tier `#10062` / `#10063`), domaine DNS `*.leopardo.app` configuré, secrets Vercel complets (y compris `trade` `#9384`).
2. **Vague 1 — Verticales transactionnelles immédiates (Zeat, Tijaroq, Khedma)** :
   - Après validation des parcours filmés et des adresses, activation du kit QR terrain + fiches SEO locales + vidéos `SURF-01`, `SURF-02`, `SURF-08`.
3. **Vague 2 — Verticales transport & hébergement (Gvoyage, Rouvana, Pharmax, Rimaya)** :
   - Publication continue des trajets, chambres et officines de garde ; diffusion des vidéos `SURF-03`, `SURF-05`, `SURF-06`, `SURF-07`.
4. **Vague 3 — Vitrine B2B et portail unifié (Daryli, `/decouvrir`, `leopardo_public`)** :
   - Dès provisionnement du projet Vercel `trade` (`entreprises.leopardo.app`), diffusion de `SURF-04` et campagne d'ensemble `SURF-00`.

---

## 5. Prérequis Go / No-Go avant lancement public

| Contrôle | État technique (code) | Prérequis exploitation (hors git) |
|---|---|---|
| Cloisonnement hôtes web + 404 | ✅ Implémenté et testé (`proxy.ts`) | DNS + projets Vercel par verticale routés |
| Identités 8 vitrines (SVG, OG, PWA, i18n) | ✅ Implémenté (4 locales) | Tests réels de partage OpenGraph sur domaines en ligne |
| Séparation apps mobiles Pro / Public Flutter | ✅ 8 apps dédiées + `leopardo_public` isolées | Certificats de signature iOS/Android et fiches Stores |
| Disponibilité API publique | ⚠️ Dépend du tier d'hébergement | Quotas Render/Neon/Vercel provisionnés (hors free tier 503) |
| Verticale `trade` (`entreprises.leopardo.app`) | ✅ Code livré | Provisionnement secrets Vercel (`#9384`) |

---

# Annexe — scripts de tournage des 9 surfaces (SURF-00 à SURF-08)

[Ouvrir le fichier HTML des animatiques](ANIMATIQUES_VITRINES_GRAND_PUBLIC.html). Depuis le dépôt GitHub, récupérer le fichier puis l’ouvrir dans un navigateur. Le lecteur fonctionne localement et permet de lire chaque film, d’accéder à un plan et de relire la voix off. Les repères illustrés servent au montage. Le master vidéo utilisera des captures réelles avec des données fictives.

Chaque film présente une intention, un parcours web et un appel à l’action. Les cartons sont lisibles sans son. Les adresses ci-dessous sont des cibles éditoriales à valider avant leur incrustation et la diffusion.

### Prompt maître à copier pour produire ou refaire les films

> Produis le film SURF indiqué en français, en 9:16, avec sous-titres incrustés
> relus et une durée conforme au script. Pour SURF-00, utilise l'identité
> Leopardo Découvrir. Pour SURF-01 à SURF-08, utilise exclusivement le nom, le
> logo, les icônes et la palette de la marque de travail indiquée dans le
> registre ci-dessus. Filme l'application réelle avec des données fictives;
> n'invente ni écran, ni disponibilité, ni transaction, ni paiement, ni
> confirmation. Termine par le nom de la vitrine. N'affiche son domaine qu'après
> validation DNS et juridique. Ne présente pas la marque verticale comme la
> société qui facture l'abonnement professionnel : celui-ci reste Leopardo.

| Film | Marque finale à afficher | Couleur primaire issue du code | Garde de promesse |
|---|---|---|---|
| SURF-00 | Leopardo Découvrir | `#3444A3` | Montrer uniquement les destinations réellement affichées. |
| SURF-01 | Zeat | `#C2410C` | Annuaire et fiche; commande/réservation seulement si le parcours filmé les confirme. |
| SURF-02 | Tijaroq | `#4338CA` | Catalogue et panier; paiement seulement si le PSP du tenant est activé. |
| SURF-03 | Rouvana | `#0F766E` | Distinguer une demande de séjour d'une réservation confirmée ou payée. |
| SURF-04 | Daryli | `#1E3A8A` | Annuaire et prise de contact; ne pas simuler de transaction B2B. |
| SURF-05 | Gvoyage | `#6D28D9` | Trajets publiés; billet, paiement et confirmation seulement si le flux réel les fournit. |
| SURF-06 | Pharmax | `#047857` | Adresses et horaires publiés; pas de conseil médical ni de promesse de garde non vérifiée. |
| SURF-07 | Rimaya | `#1F2937` | Profils d'opérateurs; ne pas inventer géolocalisation live, assignation ou paiement. |
| SURF-08 | Khedma | `#166534` | Offres et candidatures seulement selon les étapes réelles; flouter les données personnelles. |

## SURF-00 — Leopardo Découvrir

**Trouvez le bon service** · 35 s · 9:16 · `decouvrir.leopardo.app/decouvrir`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:06 | Animer trois cartes illustrant un repas, un achat et un séjour. | Une sortie à organiser ? · Un besoin, plusieurs pistes | Pour organiser votre journée, commencez par choisir ce que vous cherchez. |
| 0:06–0:15 | Capter l’entrée du portail et les cartes effectivement affichées. | Explorez les univers · Restaurants · Marché · Séjours | Repérez les univers qui vous intéressent depuis le portail. |
| 0:15–0:27 | Capter le passage du portail vers une vitrine et conserver son identité à l’image. | Ouvrez la bonne vitrine · Une adresse pour chaque service | Choisissez un service et retrouvez-le dans son univers. |
| 0:27–0:35 | Carton Découvrir. Ajouter l’adresse après validation. | Explorer les services · Choisissez un univers | Commencez sur Leopardo Découvrir. |

## SURF-01 — Zeat

**Où manger ce soir ?** · 30 s · 9:16 · `restaurants.leopardo.app/restaurants`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur une table et un choix de cuisine, avec un geste simple. | Où manger ce soir ? · Une envie, un quartier | Vous cherchez une table pour ce soir ? |
| 0:05–0:13 | Capter l’annuaire puis ouvrir une fiche publiée avec des données fictives. | Explorez les restaurants · Choisissez une adresse | Parcourez les restaurants et choisissez une adresse qui vous tente. |
| 0:13–0:24 | Capter les informations présentes sur la fiche. Montrer la carte si elle est publiée. | Consultez la fiche · Les informations de l’établissement | Ouvrez la fiche et consultez les informations publiées par l’établissement. |
| 0:24–0:30 | Carton Zeat. Ajouter l’adresse après validation. | Trouver un restaurant · Explorez les adresses | Retrouvez les adresses sur Zeat. |

## SURF-02 — Tijaroq

**Explorez les boutiques** · 30 s · 9:16 · `marche.leopardo.app/boutiques`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur un sac de courses et un produit fictif. | Qu’y a-t-il en boutique ? · Une idée d’achat | Envie de découvrir ce que proposent les boutiques ? |
| 0:05–0:13 | Capter la liste des boutiques puis le catalogue d’une boutique fictive publiée. | Choisissez une boutique · Explorez son catalogue | Choisissez une boutique et parcourez son catalogue. |
| 0:13–0:24 | Capter le prix affiché sur une fiche et l’ajout de l’article au panier. | Préparez votre panier · Produit · Prix · Panier | Ouvrez la fiche pour voir le prix et ajoutez l’article au panier. |
| 0:24–0:30 | Carton Tijaroq. Ajouter l’adresse après validation. | Explorer les boutiques · Parcourez les produits | Retrouvez les boutiques sur Tijaroq. |

## SURF-03 — Rouvana

**Où passer la nuit ?** · 30 s · 9:16 · `sejours.leopardo.app/stay`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur une valise et un calendrier. | Où passer la nuit ? · Un séjour à préparer | Une escapade se prépare ? |
| 0:05–0:13 | Capter la liste des hébergements puis une fiche fictive. | Explorez les hébergements · Choisissez un lieu | Explorez les hébergements et ouvrez celui qui vous plaît. |
| 0:13–0:24 | Montrer le formulaire de demande et les champs réellement proposés. | Préparez votre demande · Dates · Voyageurs | Indiquez vos dates et le nombre de voyageurs pour préparer votre demande. |
| 0:24–0:30 | Carton Rouvana. Ajouter l’adresse après validation. | Trouver un hébergement · Choisissez votre séjour | Explorez les hébergements sur Rouvana. |

## SURF-04 — Daryli

**Trouvez un prestataire** · 30 s · 9:16 · `entreprises.leopardo.app/entreprises`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur une liste de besoins pour un projet fictif. | Qui peut réaliser votre projet ? · Un prestataire à trouver | Votre projet avance. Il vous faut le bon prestataire. |
| 0:05–0:13 | Capter l’annuaire et ses filtres disponibles. | Explorez l’annuaire · Repérez une entreprise | Parcourez l’annuaire pour repérer une entreprise adaptée à votre besoin. |
| 0:13–0:24 | Capter la fiche fictive et les informations effectivement publiées. | Consultez son profil · Activité · Coordonnées publiées | Ouvrez son profil pour découvrir son activité et les coordonnées qu’elle publie. |
| 0:24–0:30 | Carton Daryli. Ajouter l’adresse après validation. | Explorer l’annuaire · Trouvez une entreprise | Cherchez votre prochain prestataire sur Daryli. |

## SURF-05 — Gvoyage

**Préparez votre départ** · 30 s · 9:16 · `voyages.leopardo.app/billets`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur un calendrier et une ligne de trajet. | Vous partez quand ? · Une destination en tête | Une destination en tête ? Regardez les départs proposés. |
| 0:05–0:13 | Capter la liste des départs sur un jeu de trajets fictifs. | Explorez les départs · Consultez les trajets publiés | Parcourez les trajets publiés pour trouver un départ qui vous convient. |
| 0:13–0:24 | Capter les informations disponibles sur la fiche du trajet. | Ouvrez un trajet · Date · Horaire · Opérateur | Vérifiez la date, l’horaire et les informations de l’opérateur sur la fiche. |
| 0:24–0:30 | Carton Gvoyage. Ajouter l’adresse après validation. | Voir les départs · Préparez votre trajet | Retrouvez les départs sur Gvoyage. |

## SURF-06 — Pharmax

**Trouvez une pharmacie** · 30 s · 9:16 · `pharmax.leopardo.app/pharmacies`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur un repère de carte et une rue fictive. | Quelle pharmacie chercher ? · Un quartier, une adresse | Vous cherchez une pharmacie dans votre quartier ? |
| 0:05–0:13 | Capter l’annuaire avec une officine fictive. | Explorez les officines · Repérez une adresse | Parcourez les officines référencées et ouvrez celle que vous cherchez. |
| 0:13–0:24 | Capter les horaires et coordonnées effectivement publiés. Afficher la consigne de vérification au montage. | Vérifiez avant de partir · Adresse · Horaires affichés | Consultez l’adresse et vérifiez les horaires auprès de l’officine avant de vous déplacer. |
| 0:24–0:30 | Carton Pharmax. Ajouter l’adresse après validation. | Consulter l’annuaire · Retrouvez les pharmacies | Retrouvez les officines référencées sur Pharmax. |

## SURF-07 — Rimaya

**Explorez vos options** · 30 s · 9:16 · `mobilite.leopardo.app/operateurs`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur des points de départ et d’arrivée fictifs. | Un déplacement à prévoir ? · Choisissez comment partir | Vous préparez un déplacement ? Regardez les opérateurs référencés. |
| 0:05–0:13 | Capter l’annuaire puis une fiche opérateur fictive. | Choisissez un opérateur · Explorez les fiches VTC | Parcourez les opérateurs et ouvrez une fiche pour en savoir plus. |
| 0:13–0:24 | Capter uniquement les informations de service et de zone réellement présentes. | Consultez la fiche · Services · Zone indiquée | Consultez la zone et les services indiqués par l’opérateur. |
| 0:24–0:30 | Carton Rimaya. Ajouter l’adresse après validation. | Voir les opérateurs · Préparez votre déplacement | Retrouvez les opérateurs sur Rimaya. |

## SURF-08 — Khedma

**Cherchez votre prochain poste** · 30 s · 9:16 · `carrieres.leopardo.app/emploi`

| Temps | À l’image | Texte à l’écran | Voix off |
|---|---|---|---|
| 0:00–0:05 | Ouvrir sur un carnet avec un métier et une ville fictifs. | Quel poste vous intéresse ? · Une recherche d’emploi | À la recherche de votre prochain poste ? |
| 0:05–0:13 | Capter la liste des offres et en ouvrir une avec des données fictives. | Explorez les offres · Choisissez une annonce | Parcourez les offres publiées et ouvrez celle qui vous intéresse. |
| 0:13–0:24 | Capter la fiche et les consignes de candidature affichées. | Lisez les conditions · Missions · Profil · Candidature | Lisez les missions, le profil recherché et les consignes pour candidater. |
| 0:24–0:30 | Carton Khedma. Ajouter l’adresse après validation. | Voir les offres · Poursuivez votre recherche | Retrouvez les offres sur Khedma. |

## Revue des identités et des parcours avant tournage

Au 12 décembre 2026, le [registre de gamme](../../front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts) déclare neuf marques et neuf domaines. Les huit vitrines possèdent des applications Next.js dédiées et des ressources de marque propres. Le [portail Découvrir](../../front/web/src/app/decouvrir/page.tsx) reste une entrée commune dans l’application web principale. Les neuf hôtes de cette annexe ont renvoyé une erreur de résolution DNS depuis le poste de vérification. La qualité visuelle et l’exécution des parcours restent à mesurer sur un environnement accessible.

| Film | Intention à vérifier avec un visiteur | Condition pour étendre le film |
|---|---|---|
| SURF-00 | Identifier le bon service et reconnaître sa marque à l’ouverture | Vérifier chaque destination et son contenu avant de montrer la mosaïque complète. |
| SURF-01 | Choisir un restaurant en consultant sa fiche | Vérifier une boutique activée et un accès autorisé avant toute scène de commande ou de suivi. |
| SURF-02 | Reconnaître la boutique, le produit et le panier | Rejouer le paiement configuré et la récupération du suivi avant de les filmer. |
| SURF-03 | Comprendre que le formulaire prépare une demande de séjour | Vérifier le libellé et le résultat retourné avant toute scène de confirmation. |
| SURF-04 | Comprendre l’activité d’un prestataire à partir de son profil | Vérifier l’envoi et la réception d’une demande avant de filmer un devis. |
| SURF-05 | Identifier un départ, sa date et son opérateur | Rejouer billet, paiement et confirmation avant de filmer ces étapes. |
| SURF-06 | Vérifier l’adresse et les horaires d’une officine | Valider la source et la fraîcheur des données avant toute mention de garde. |
| SURF-07 | Identifier un opérateur et les services qu’il propose | Vérifier le traitement réel d’une demande avant de filmer réservation ou suivi. |
| SURF-08 | Comprendre le poste et les consignes pour candidater | Rejouer une candidature et la récupération du suivi avant de filmer ces étapes. |

Pour valider chaque vitrine sur mobile et ordinateur, ouvrir sa page d’entrée, puis rejouer le geste du script avec une donnée fictive. Vérifier que le nom, l’icône, la palette et l’aperçu de partage lui sont propres, que la page se comprend dès le premier écran et que le parcours arrive à l’état montré au montage. Tester aussi l’accès direct à la vitrine depuis son adresse cible. Consigner l’URL, la date et le résultat dans le [suivi de distribution](SUIVI.md).

Pour cadrer un plan avant conversion, ouvrir le fichier HTML avec une fenêtre au format 9:16 et les paramètres `?film=SURF-01&at=13&capture=1`. `at` fixe la position en secondes et `capture=1` affiche uniquement le cadre du film.
