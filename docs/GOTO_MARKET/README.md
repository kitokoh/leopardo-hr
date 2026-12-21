# 🚀 Leopardo — Suite métier pour entreprises de terrain

> ⚠️ **Rappel obligatoire** : tout contenu GTM (pitchs, fiches, assets, posts) doit respecter
> `docs/REFERENTIEL_PRODUIT/MESSAGE.md` (pitch canonique, promesses interdites) et
> `docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md` (aucun chiffre sans date de mesure).
> Catégorie : **suite métier / business suite** (décision #7428, 2026-09-16 —
> `docs/REFERENTIEL_PRODUIT/POSITIONNEMENT_SUITE_METIER.md`). Jamais « logiciel RH »,
> « HR SaaS » ni « Mobile-First Company OS » comme catégorie.

## Système de Pilotage de Lancement Produit

**Version :** 1.2
**Dernière mise à jour :** 2026-12-01
**Statut :** dossier de travail GTM — aucun statut « prêt pour lancement commercial » n'est sourcé à ce jour (voir `docs/archive/PILOTAGE.md` pour les priorités actives)

> **Une seule stratégie active.** `REPOSITIONNEMENT_2026.md` v2 (2026-11-28) est la
> stratégie de référence : groupe multi-entités 500-5 000 salariés, pilote payant
> 12 semaines, entrée par le DAF. `STRATEGIE_ACQUISITION_2026.md` est **superseded**
> (voir `ADR_GTM_001_STRATEGIE_UNIQUE.md`). Le plan d'exécution est
> `docs/DISTRIBUTION/PLAN_DISTRIBUTION.md` ; la qualification des leads est
> `QUALIFICATION_LEADS.md`.
>
> **Positionnement vidéo.** `docs/marketing/POSITIONNEMENT_VIDEO.md` v10 est rangé sous
> cette décision : la cible commerciale est le groupe multi-entités, le catalogue couvre
> trois publics, et le CTA d'un film `entreprise` est le pilote de 12 semaines — jamais
> l'essai 14 jours. Arbitrage : `ADR_GTM_002_POSITIONNEMENT_VIDEO.md` (2026-12-05).
>
> **Offre des marques verticales.** Les consommateurs découvrent gratuitement les vitrines;
> l'abonnement professionnel est distinct. La politique cible est une première année offerte
> pour les tenants verticaux, puis un renouvellement annuel hébergé ou une licence à vie
> auto-hébergée. Elle ne remplace pas le pilote entreprise. La facturation correspondante
> n'est pas encore implémentée : `ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md`.

---

## 📖 Comment utiliser ce dossier

Ce dossier est la **source de vérité business** de Leopardo. Il est conçu pour être utilisé par :

| Rôle | Section prioritaire | Temps de lecture |
|------|---------------------|------------------|
| Commercial | 04_SALES, 03_CUSTOMERS | 30 min |
| Marketing | 05_MARKETING, 02_MARKET | 30 min |
| Investisseur | 99_EXECUTIVE, 11_INVESTORS | 15 min |
| Développeur | 08_TECHNOLOGY, 13_OPEN_SOURCE | 45 min |
| Partenaire | 06_OPERATIONS, 07_PRICING | 20 min |
| Client | 01_PRODUCT, 03_CUSTOMERS | 15 min |

---

## 🗂️ Structure du dossier

```
docs/GOTO_MARKET/
├── 01_PRODUCT          # Vision, positionnement, fonctionnalités cœur
├── ASSETS_PRODUCTION/   # Specs et scripts pour assets marketing (landing, brochure, pitch deck, vidéos)
├── PACK_LANCEMENT/      # Contenu du pack de lancement (concept, blogs, comparatif, page de vente)
├── kits/                # Kits d'exécution prêts-à-coller (listings, social, cabinet comptable)
├── rapports-mensuels/   # Rapports de suivi mensuels
├── platform-submissions/ # Soumissions aux plateformes (annuaires, marketplaces)
├── REGISTRE_CANAUX.md   # Registre des canaux de distribution et de leur état
├── CONVENTION_UTM.md    # Convention de nommage des UTM
├── REPOSITIONNEMENT_2026.md # Décision de périmètre et de lancement (2026-11-28) — stratégie de référence
├── ADR_GTM_001_STRATEGIE_UNIQUE.md # cycle entreprise et canal self-serve secondaire
├── ADR_GTM_002_POSITIONNEMENT_VIDEO.md # CTA vidéo selon le segment
├── ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md # offre verticale: année offerte, annuel cloud, à vie auto-hébergé
└── STRATEGIE_ACQUISITION_2026.md # Stratégie self-serve antérieure — SUPERSEDED, voir REPOSITIONNEMENT_2026.md
```

> Les sections numérotées 02 à 14 et 99 décrites dans les versions antérieures de ce
> README (marché, ventes, pricing, technologie, concurrence, croissance, investisseurs,
> sécurité, executive summary, etc.) ne sont pas encore créées. Voir
> `docs/archive/PILOTAGE.md` pour les priorités actives avant d'investir du temps à
> les rédiger.

---

## 🎯 Objectif de ce dossier

Permettre à **n'importe quelle partie prenante** de comprendre en moins de 30 minutes :

1. **Ce qu'est Leopardo** — la suite métier des entreprises de terrain (RH & paie, pointage, absences, CRM, comptabilité et opérations, sur web, mobile et bornes)
2. **Pourquoi il existe** — Résoudre la fracture numérique des PME et équipes terrain
3. **À qui il s'adresse** — PME de 5-250 employés, industries terrain
4. **Comment il gagne de l'argent** — SaaS B2B avec modèle freemium + enterprise
5. **Pourquoi il peut gagner** — Différenciation mobile-first, architecture scalable, go-to-market discipliné (hypothèses à valider terrain)

---

## 🔑 Points d'entrée rapides

| Besoin | Fichier à lire |
|--------|----------------|
| Vision produit | [`01_PRODUCT/PRODUCT_VISION.md`](01_PRODUCT/PRODUCT_VISION.md) |
| Positionnement | [`01_PRODUCT/POSITIONING.md`](01_PRODUCT/POSITIONING.md) |
| Fonctionnalités cœur | [`01_PRODUCT/CORE_FEATURES.md`](01_PRODUCT/CORE_FEATURES.md) |
| Thèse de catégorie (historique « Company OS » → suite métier) | [`01_PRODUCT/COMPANY_OS_THESIS.md`](01_PRODUCT/COMPANY_OS_THESIS.md) |
| **Étude de marché grands comptes 2026** | [`ETUDE_MARCHE_GRAND_COMPTE_2026.md`](ETUDE_MARCHE_GRAND_COMPTE_2026.md) |
| Repositionnement et périmètre de lancement (cible grands comptes) | [`REPOSITIONNEMENT_2026.md`](REPOSITIONNEMENT_2026.md) |
| **Tarification des marques verticales indépendantes** | [`ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md`](ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md) |
| **Page de vente de l'offre grands comptes** | [`PACK_LANCEMENT/04_PAGE_VENTE_PAIE_POINTAGE_DZ.md`](PACK_LANCEMENT/04_PAGE_VENTE_PAIE_POINTAGE_DZ.md) |
| **Kit de vente grands comptes** | [`kits/cabinet-comptable.md`](kits/cabinet-comptable.md) |
| Specs assets marketing (landing, brochure, pitch deck, vidéos) | [`ASSETS_PRODUCTION/`](ASSETS_PRODUCTION/) |

---

## 🧹 Principe de ce dossier

**Règle simple :** Chaque document doit répondre à une question :

> Est-ce que cela aide une PME à comprendre, tester ou acheter Leopardo plus vite ?

Si la réponse est **non**, ce document n'a pas sa place ici.

### Ce qui est inclus

- Stratégie produit et positionnement
- Analyse marché et concurrence
- Connaissance clients (ICP, personas)
- Outils commerciaux (playbook, démos, objections)
- Stratégie marketing et lancement
- Modèle économique et pricing
- Architecture technique et scaling
- Stratégie de croissance et open source
- Documentation investisseurs

### Ce qui est exclu

- Templates opérationnels de vente détaillés (scripts de relance, modèles CRM) — voir `docs/business/vente/`
- Calendriers éditoriaux spécifiques
- Contenus publicitaires (ads copy, landing pages)
- Automatisation marketing produit

L'exécution **vente** vit dans `docs/business/vente/` (consolidation #7844 phase 1) ; ce
dossier-ci reste la **stratégie** GTM et accueille aussi les outils de prospection issus
de l'ancien `docs/GTM/` (`TEMPLATES_PROSPECTION.md`, `CAS_CLIENTS.md`, `GOOD_FIRST_ISSUES.md`).

---

## 🔄 Maintenance

Ce dossier est **vivant**. Toute modification doit :

1. Être validée par le responsable de section
2. Mettre à jour la date de dernière modification
3. Notifier l'équipe via le canal dédié

**Responsable :** CEO / Head of Product
**Fréquence de revue :** Mensuelle

---

> **Leopardo** — *la suite métier des entreprises de terrain, pour les PME et équipes multi-sites*
>
> 🌍 Afrique • Europe • Turquie • Moyen-Orient
