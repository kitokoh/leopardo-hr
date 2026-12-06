# Vente à l'international dès le début — plusieurs angles

> **Statut :** actif depuis la mission du 2026-12-06 (issue #10361).
> **Objet :** rendre le projet vendable **hors du marché d'origine dès le
> premier jour**, et **sous plusieurs angles** — pas seulement « traduire le
> site ».
>
> **Ce que l'international n'est pas :** une phase 2. C'est une propriété du
> produit (4 locales, moteur de paie multi-pays, paiement local, auto-hébergement)
> et une propriété de la distribution (8 marques, 8 parcours d'achat).

## 0. Le principe : plusieurs angles, pas un seul

Un produit qui n'a qu'un angle d'entrée — « la suite RH » — ne se vend à
l'étranger qu'à un acheteur qui cherche déjà une suite RH. C'est un marché
étroit. Leopardo a **cinq angles d'entrée distincts**, et chacun a son propre
acheteur :

| # | Angle | Qui entre par là | Pourquoi ça marche |
|---|---|---|---|
| 1 | **Par verticale** | restaurateur, pharmacien, hôtelier | il cherche son métier, pas « une suite » |
| 2 | **Par langue** | francophone, anglophone, turcophone, arabophone | il cherche dans sa langue |
| 3 | **Par partenaire** | client d'un cabinet comptable, d'une ESN | il fait confiance à son partenaire |
| 4 | **Par auto-hébergement** | DSI, entreprise souveraine | il veut ses données chez lui |
| 5 | **Par conformité** | groupe multi-pays | il veut une paie par pays |

**Règle :** on ne mélange pas deux angles dans un même message. Un message
« suite RH multi-pays auto-hébergée pour restaurants » ne parle à personne.

## 1. Ce que le produit rend déjà possible

| Capacité | État | Preuve |
|---|---|---|
| 4 locales produit (fr, en, tr, ar) | `livré` | `shared/i18n/locales/` |
| Arabe en RTL | `livré` | locales `ar` |
| Moteur de paie multi-pays | `livré` (26 pays résolus) | `CountryRulesResolver::defaultRulesMap()` ; **1 pays en `production` (SN), 25 en `pilot`** |
| Paiement international | `livré` | Stripe |
| Paiement Maghreb | `livré` | Chargily |
| Auto-hébergement | `livré` | MIT, Docker, Render |
| Fuseau et devise par tenant | `livré` | modèle tenant |
| 8 marques par verticale | `implémenté` | `MARQUES_ET_IDENTITES.md` |

`[sourcé]` `docs/marketing/strategie-distribution.md` Pilier C et
`docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md`.

**La nuance qui compte :** le **moteur** de paie est livré et résout **26 codes
pays** ; les **règles** de 25 d'entre eux sont en statut `pilot`, une seule
(le Sénégal) est en `production`. On peut donc vendre « un moteur qui gère
26 pays », jamais « une paie conforme dans 26 pays ». La différence est la même
qu'entre « un moteur de calcul » et « un calcul validé par un expert ».

Le tableau ci-dessous est **dérivé du code** par
`dev-hub/tools/check-payroll-coverage.py` (garde CI) : il ne peut plus
diverger de `CountryRulesResolver::defaultRulesMap()` ni des
`confidenceLevel()` des classes de règles.

## 2. Les marchés, et comment on les choisit

### 2.1 Critères de sélection

Un marché entre dans le plan si **quatre** conditions sont réunies :

| # | Critère | Pourquoi |
|---|---|---|
| 1 | Une locale produit existe (fr, en, tr, ar) | sans langue, pas d'acquisition organique |
| 2 | Un moyen de paiement local existe | sans paiement, pas d'encaissement |
| 3 | Le moteur de paie couvre le pays | sans paie, ce n'est pas le même produit |
| 4 | Un canal d'acquisition accessible sans budget média | sans canal, pas de leads |

### 2.2 Les marchés, par ordre de maturité

| Marché | Locale | Paiement | Paie | Canal | Statut |
|---|---|---|---|---|---|
| **Algérie (DZ)** | fr, ar | Chargily | `pilot` | communautés, outbound | **marché d'origine** |
| **Maroc (MA)** | fr, ar | Chargily | `pilot` | communautés, outbound | proche |
| **Tunisie (TN)** | fr, ar | Chargily | `pilot` | communautés | proche |
| **Sénégal (SN)** | fr | Stripe | `production` | communautés | à ouvrir |
| **Côte d'Ivoire (CI)** | fr | Stripe | `pilot` | communautés | à ouvrir |
| **Turquie (TR)** | tr | Stripe | `pilot` | SEO, social | à ouvrir |
| **Golfe (AE, SA)** | en, ar | Stripe | `pilot` | partenaires | à ouvrir |
| **Afrique anglophone (NG, KE, GH)** | en | Stripe | `pilot` | SEO, social | à ouvrir |
| **Europe francophone (FR, BE)** | fr | Stripe | `pilot` (FR) | SEO, partenaires | à ouvrir |

`[sourcé]` pour les locales et les paiements ; la colonne **Paie** est
**dérivée du code** (`confidenceLevel()` de chaque classe de règles) et
verrouillée par la garde `check-payroll-coverage.py`.

**Règle applicable pays par pays :** un marché dont la paie n'est pas en
`production` se vend **sans la paie** — le moteur calcule, mais aucune
conformité n'est promise. Aujourd'hui seul le Sénégal est en `production` ;
tous les autres marchés se vendent donc sans engagement de conformité paie.

#### Couverture paie complète (26 codes, dérivée du code)

<!-- payroll-coverage:start -->
| Code | Classe de règles | Confiance |
|---|---|---|
| `AE` | `UnitedArabEmiratesPayrollRules` | `pilot` |
| `BF` | `CedeaoPayrollRules` | `pilot` |
| `BJ` | `CedeaoPayrollRules` | `pilot` |
| `CA` | `CanadaPayrollRules` | `pilot` |
| `CF` | `CemacPayrollRules` | `pilot` |
| `CG` | `CemacPayrollRules` | `pilot` |
| `CI` | `CedeaoPayrollRules` | `pilot` |
| `CM` | `CemacPayrollRules` | `pilot` |
| `DZ` | `AlgeriaPayrollRules` | `pilot` |
| `FR` | `FrancePayrollRules` | `pilot` |
| `GA` | `CemacPayrollRules` | `pilot` |
| `GB` | `UnitedKingdomPayrollRules` | `pilot` |
| `GH` | `GhanaPayrollRules` | `pilot` |
| `GQ` | `CemacPayrollRules` | `pilot` |
| `KE` | `KenyaPayrollRules` | `pilot` |
| `MA` | `MoroccoPayrollRules` | `pilot` |
| `ML` | `CedeaoPayrollRules` | `pilot` |
| `NE` | `CedeaoPayrollRules` | `pilot` |
| `NG` | `NigeriaPayrollRules` | `pilot` |
| `SA` | `SaudiArabiaPayrollRules` | `pilot` |
| `SN` | `SenegalPayrollRules` | `production` |
| `TD` | `CemacPayrollRules` | `pilot` |
| `TG` | `CedeaoPayrollRules` | `pilot` |
| `TN` | `TunisiaPayrollRules` | `pilot` |
| `TR` | `TurkeyPayrollRules` | `pilot` |
| `US` | `UnitedStatesPayrollRules` | `pilot` |
<!-- payroll-coverage:end -->

**Règle :** un marché dont la paie n'est pas vérifiée se vend **sans** la paie
(pointage, absences, CRM), jamais avec. Vendre la paie sur un pays non vérifié
est le moyen le plus rapide de perdre une référence.

## 3. Les cinq angles, en détail

### 3.1 Angle 1 — Par verticale

C'est l'angle le plus fort, parce qu'il parle du métier du client.

| Marque | Marché naturel | Message d'entrée |
|---|---|---|
| Leopardo Restaurants | DZ, MA, TN, FR | « le planning de votre restaurant, sans tableur » |
| Leopardo Pharmacies | DZ, MA, TN | « les gardes et le planning de votre officine » |
| Leopardo Séjours | MA, TN, TR | « la saison, les extras, la paie » |
| Leopardo Marché | DZ, MA, SN, CI | « votre caisse et votre équipe » |
| Leopardo Entreprises | tous | « vos chantiers, vos devis, votre paie » |
| Leopardo Billets | DZ, MA, TN | « vos réservations et vos commissions » |
| Leopardo Mobilité | DZ, MA, SN, CI | « vos courses et vos chauffeurs » |
| Leopardo Emploi | tous | « vos offres et vos candidatures » |

**Pourquoi ça marche à l'international :** un restaurateur à Casablanca et un
restaurateur à Lyon ont le même problème. La marque et le message sont
identiques ; seule la langue change. C'est le seul angle dont le coût marginal
d'ouverture d'un marché est proche de zéro.

### 3.2 Angle 2 — Par langue

| Locale | Marchés | Ce que ça change |
|---|---|---|
| `fr` | DZ, MA, TN, SN, CI, FR, BE | marché d'origine |
| `en` | NG, KE, AE, SA, international | le plus large |
| `ar` | DZ, MA, TN, AE, SA | **RTL** — un test de qualité, pas une traduction |
| `tr` | TR | marché isolé, à traiter seul |

**Règle RTL :** l'arabe n'est pas une traduction de plus. Une interface qui
casse en RTL dit au client arabophone que le produit n'a pas été pensé pour
lui. C'est un test de qualité avant d'être un argument de vente.

### 3.3 Angle 3 — Par partenaire

| Partenaire | Ce qu'il apporte | Modèle |
|---|---|---|
| Cabinet comptable | des dizaines de PME qui lui font confiance | commission |
| ESN / intégrateur | déploiement, confiance locale | marge projet |
| Éditeur complémentaire | co-vente | lead partagé |

**Pourquoi c'est l'angle le plus rapide à l'international :** on n'a pas de
réseau dans un pays étranger, un partenaire en a un. Le coût d'acquisition est
payé en marge, pas en trésorerie.

`[hypothèse]` — aucun partenariat signé au 2026-12-06.

### 3.4 Angle 4 — Par auto-hébergement

| Ce que le client veut | Ce que Leopardo offre |
|---|---|
| ses données chez lui | Docker, Render, MIT |
| pas de dépendance à un éditeur | code source ouvert |
| conformité locale | hébergement au choix |

**Pourquoi c'est un angle et pas une option technique :** dans plusieurs
marchés, la souveraineté des données de paie est un critère d'achat, pas une
préférence. Un DSI qui refuse le cloud accepte l'auto-hébergement — et c'est un
acheteur qui n'aurait jamais été atteint autrement.

**La contrepartie :** l'auto-hébergement ne produit pas de revenu récurrent
naturel. Il faut un contrat de support, sinon c'est un client gratuit qui coûte
du support.

### 3.5 Angle 5 — Par conformité

| Niveau | Ce qu'on peut dire | Ce qu'on ne peut pas dire |
|---|---|---|
| Aujourd'hui | « audit immuable », « RBAC », « SSO OIDC » | « conforme RGPD validée » |
| Après P0 | « SAML », « SCIM », « multi-entités » | « SOC 2 » |
| Après audit | « SOC 2 Type II » | — |

**Règle :** on ne vend jamais un niveau de conformité qu'on n'a pas. Un groupe
qui achète sur une promesse de conformité et découvre l'écart en revue DSI ne
revient pas — et parle.

## 4. Séquençage

### 4.1 Ce qui est vendable aujourd'hui

| Offre | Marchés | Condition |
|---|---|---|
| Pointage + absences + CRM (sans paie) | tous | locale + paiement |
| Paie DZ / MA | DZ, MA | référentiel en `pilot` — vendable avec réserve écrite |
| Auto-hébergement | tous | support à contractualiser |
| Pilote entreprise | DZ, MA, TN | P0 vert |

### 4.2 Ce qui exige un prérequis

| Offre | Prérequis | Bloqué par |
|---|---|---|
| Paie multi-pays groupe | multi-entités + règles validées | P0 |
| Contrat groupe international | SAML + SCIM + dossier sécurité | P0 |
| Revendication de conformité | audit externe | après 2 références |

### 4.3 L'ordre — deux ordres, deux questions

⚠️ **Arbitrage #10367.** Deux documents actifs donnaient des ordres
incompatibles : ce document-ci (§4.3) et
[`docs/payroll/INTERNATIONAL_EXPANSION.md`](../payroll/INTERNATIONAL_EXPANSION.md)
§0. Un commercial qui lisait les deux ne pouvait pas savoir par où commencer.

Les deux ordres ne répondent **pas à la même question**. Les nommer retire la
contradiction ; ne pas les nommer la laisse revenir.

| Question | Ordre | Pourquoi |
|---|---|---|
| **Où investir l'ingénierie** (valider des référentiels de paie) | **Golfe d'abord** (AE, SA) → Afrique anglophone (NG, KE, GH) → Europe → Maghreb | le ticket y est le plus élevé (72 k€/an) et l'urgence réglementaire (WPS, Mudad) est réelle |
| **Où vendre** (signer la première référence) | **Maghreb d'abord** (DZ → MA/TN) → FR/BE → SN/CI → TR → Golfe + Afrique anglophone | la locale, le paiement et les référentiels y sont déjà payés : coût marginal quasi nul |

**Ordre de vente (celui qui pilote le plan commercial) :**

```
1. DZ (marché d'origine)      — paie pilot, canal communautaire
2. MA, TN                     — même locale, même paiement, même paie
3. FR/BE (francophone)        — même locale, Stripe, SEO
4. SN, CI (francophone)       — même locale, Stripe, communautés
5. TR (turc)                  — locale dédiée, marché isolé
6. Golfe + Afrique anglophone — anglais, partenaires
```

**Pourquoi cet ordre de vente :** chaque étape réutilise la locale et le
paiement de la précédente. On n'ouvre un marché que quand le coût marginal est
proche de zéro. Ouvrir la Turquie en premier coûterait une locale, un canal et
un support pour un seul marché.

**Règle de priorité quand les deux ordres se contredisent :** l'**ordre de
vente** décide de l'allocation commerciale (où l'on prospecte, où l'on signe) ;
l'**ordre d'investissement** décide de l'allocation d'ingénierie (quel
référentiel de paie on valide en premier). Un désaccord entre les deux ne se
tranche pas en choisissant un camp : il se tranche en vérifiant **laquelle des
deux ressources est le goulot** — si l'ingénierie est le goulot, on suit l'ordre
d'investissement ; si c'est le commercial, on suit l'ordre de vente. Aucun
document ne peut donc plus contredire l'autre sans nommer la ressource qu'il
privilégie.

## 5. Ce que l'international change dans l'offre

| Élément | Marché d'origine | International |
|---|---|---|
| Devise | DZD | EUR, USD, TRY, AED… |
| Prix | 29 / 79 € | **à arbitrer par marché** — un prix unique mondial ignore le pouvoir d'achat |
| Contrat | droit local | droit du pays du client, ou droit neutre |
| Support | français | langue du marché |
| Facturation | Chargily | Stripe + facture conforme |
| Paie | DZ | pays par pays, règles validées localement |

**Le point le plus délicat est le prix.** `[hypothèse]` : un prix unique en
euros sur l'Afrique de l'Ouest exclut la majorité des PME ; un prix local trop
bas détruit la marge. La décision n'est pas prise — elle est nommée ici pour
être tranchée avant la première vente hors Maghreb.

## 6. Risques par marché

| Risque | Marché | Mitigation |
|---|---|---|
| Règles de paie non validées | tous hors DZ/MA | vendre sans la paie, ou avec réserve écrite |
| Paiement local absent | SN, CI, TR, Golfe | Stripe d'abord, paiement local ensuite |
| Barrière linguistique du support | TR, Golfe | support en anglais, puis local |
| Concurrence locale moins chère | tous | ne pas se battre sur le prix, se battre sur la paie + le terrain |
| Conformité locale (données) | Golfe, Europe | auto-hébergement comme réponse |
| Prix unique inadapté | Afrique de l'Ouest | arbitrage par marché avant lancement |

## 7. Indicateurs de l'international

| Indicateur | Source | Fréquence |
|---|---|---|
| Marchés avec au moins 1 client payant | facturation | mensuel |
| Répartition du revenu par marché | facturation | mensuel |
| Leads par locale | UTM + CRM | mensuel |
| Taux de conversion par marché | CRM | mensuel |
| Partenaires actifs par marché | CRM | trimestriel |

**Seuil d'alerte :** un marché ouvert depuis 6 mois sans client payant est
refermé, et son effort est réalloué. Un marché ouvert n'est pas un marché
conquis.

## 8. Ce que ce document ne prétend pas

- Il ne prétend pas que la paie est validée dans 21 pays : le **moteur** l'est,
  les **règles** sont en `pilot`.
- Il ne prétend pas que les 9 marchés sont ouverts : un seul est le marché
  d'origine.
- Il ne fixe pas de prix par marché : c'est une décision ouverte, nommée au §5.
