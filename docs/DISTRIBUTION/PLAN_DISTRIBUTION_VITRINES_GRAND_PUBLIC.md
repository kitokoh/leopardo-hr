# Plan de distribution — Vitrines Grand Public (8 Verticales Web + Mobiles)

> **Périmètre** : acquisition, découvrabilité et adoption des **8 vitrines grand public** (`*.leopardo.app`) et des **9 applications mobiles grand public** (`leopardo_public` + 8 apps dédiées `leopardo_*_app`), en complément du plan B2B SaaS (`PLAN_DISTRIBUTION.md` et `docs/marketing/strategie-distribution.md`).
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

| # | Verticale | Domaine web dédié | App Flutter dédiée | Application ID | Schema.org cible | Point d'entrée transactionnel |
|---|---|---|---|---|---|---|
| 1 | **Restaurants** | `restaurants.leopardo.app` | `leopardo_restaurant_app` | `com.leopardo.restaurant` | `FoodEstablishment` | Annuaire, fiches, `/shop`, `/order` |
| 2 | **Marché (Retail)** | `marche.leopardo.app` | `leopardo_retail_app` | `com.leopardo.retail` | `Store` | Catalogue, `/produits`, `/panier`, `/commande`, `/paiement`, `/suivi` |
| 3 | **Séjours (Hôtellerie)** | `sejours.leopardo.app` | `leopardo_hospitality_app` | `com.leopardo.hospitality` | `LodgingBusiness` | Hébergements, chambres, demande de séjour |
| 4 | **Entreprises (Trade)** | `entreprises.leopardo.app` | `leopardo_trade_app` | `com.leopardo.trade` | `Organization` | Annuaire B2B, demandes de devis |
| 5 | **Billets (Voyage)** | `billets.leopardo.app` | `leopardo_travel_app` | `com.leopardo.travel` | `TravelAgency` | Trajets datés, `/travel/contact`, `/confirmation` |
| 6 | **Pharmacies** | `pharmacies.leopardo.app` | `leopardo_pharmacy_app` | `com.leopardo.pharmacy` | `Pharmacy` | Officines de garde, horaires et localisation |
| 7 | **Mobilité (VTC)** | `mobilite.leopardo.app` | `leopardo_mobility_app` | `com.leopardo.mobility` | `LocalBusiness` | Opérateurs VTC et mise en relation |
| 8 | **Emploi (Carrières)** | `emploi.leopardo.app` | `leopardo_careers_app` | `com.leopardo.careers` | `EmploymentAgency` | Entreprises qui recrutent, offres, candidature, `/emploi/suivi` |
| — | **Portail unifié** | `/decouvrir` | `leopardo_public` | `com.leopardo.publicapp` | Hub multi-verticales | Point d'entrée transversal des 8 verticales |

---

## 3. Les 5 canaux de distribution des vitrines

| Canal | Mécanisme concret | Verticales prioritaires | Preuve attendue |
|---|---|---|---|
| **A. SEO vertical cloisonné** | Un `sitemap.xml` dédié par hôte, balises `hreflang` (`fr`/`en`/`tr`/`ar`), données structurées Schema.org, zéro mélange avec `/business/*`. | Toutes (8) | URL indexées dans Search Console par domaine |
| **B. Terrain & QR en point de vente** | QR code posé en caisse, sur table, sur ticket ou en vitrine physique pointant directement vers `restaurants.leopardo.app/<slug>` ou `marche.leopardo.app/<slug>` + bannière d'installation PWA. | Restaurants, Marché, Séjours, Pharmacies | Scans + installations PWA / sessions |
| **C. App Stores (ASO dédié)** | 8 fiches séparées sur Google Play et App Store + app compagnon `leopardo_public`, utilisant des noms courts distincts, icônes propres et Deep Links `*.leopardo.app`. | Toutes (8 + hub) | Pages Store publiées et liens vérifiés |
| **D. Vidéos courtes & démos consommateurs** | 9 scripts dédiés (`SURF-00` à `SURF-08` dans `VIDEOS/SCRIPTS_VITRINES_GRAND_PUBLIC.md`) diffusés en Reels / TikTok / Shorts / YouTube avec CTA vers le domaine dédié. | Toutes (8 + hub) | URL de publication dans `SUIVI.md` |
| **E. Rétention par suivi & compte public** | Suivi de commande (`/suivi`, `/order`), suivi de candidature (`/emploi/suivi`) et espace public favoris/historique incitant au retour direct sur le domaine ou l'app. | Marché, Restaurants, Emploi, Billets | Taux de retour et réachat mesuré |

---

## 4. Vagues de déploiement (ordre strict)

1. **Vague 0 — Socle technique et sécurité (préalable non négociable)** :
   - Cloisonnement strict côté `proxy.ts` (`404` sur `(dashboard)`, `/auth/*`, `/business/*` et les 7 autres verticales depuis chaque domaine dédié).
   - Identités complètes (icônes SVG, images OG 1200×630, manifestes PWA, métadonnées 4 locales).
   - **Infrastructure active** : API Render active (sortir des suspensions free tier `#10062` / `#10063`), domaine DNS `*.leopardo.app` configuré, secrets Vercel complets (y compris `trade` `#9384`).
2. **Vague 1 — Verticales transactionnelles immédiates (`Restaurants`, `Marché`, `Emploi`)** :
   - Parcours complet bout-en-bout disponible ; activation du kit QR terrain + fiches SEO locales + vidéos `SURF-01`, `SURF-02`, `SURF-08`.
3. **Vague 2 — Verticales mobilité & hébergement (`Billets`, `Séjours`, `Pharmacies`, `Mobilité`)** :
   - Publication continue des trajets, chambres et officines de garde ; diffusion des vidéos `SURF-03`, `SURF-05`, `SURF-06`, `SURF-07`.
4. **Vague 3 — Hub B2B & Portail unifié (`Entreprises`, `/decouvrir`, `leopardo_public`)** :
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
