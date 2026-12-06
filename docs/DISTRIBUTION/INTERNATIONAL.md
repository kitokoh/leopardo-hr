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

## 0.1 Deux ordres, deux questions — l'arbitrage

Le dépôt contient **deux ordres de marché**, et ils se contredisent si on ne
regarde pas la question à laquelle chacun répond :

| Document | Ordre proposé | Question à laquelle il répond |
|---|---|---|
| ce document, §4.3 | DZ → MA/TN → FR/BE → SN/CI → TR → Golfe | **où signer la première référence ?** |
| [`docs/payroll/INTERNATIONAL_EXPANSION.md`](../payroll/INTERNATIONAL_EXPANSION.md) §0 | Golfe → Afrique anglophone → Europe → Maghreb | **où investir l'ingénierie de paie ?** |

Ce ne sont pas deux avis sur la même décision : ce sont **deux décisions
différentes**. Les traiter comme une seule produit un commercial qui ne sait pas
par où commencer, ou un ingénieur qui valide des référentiels pour un marché
qu'on ne vendra pas cette année.

### La règle de priorité

| Si la question est… | L'ordre qui s'applique | Pourquoi |
|---|---|---|
| « quel marché ouvre la prospection cette semaine ? » | **ordre de vente** (§4.3) | le coût marginal y est déjà payé : locale, paiement et référentiels existent |
| « quel référentiel de paie valide-t-on ce trimestre ? » | **ordre d'ingénierie** (`INTERNATIONAL_EXPANSION.md`) | le ticket y est le plus élevé et l'urgence réglementaire est réelle |
| « quel marché reçoit le budget de conformité ? » | **ordre d'ingénierie** | on ne paie une validation que pour un marché où l'on vendra |

**Pourquoi les deux peuvent coexister sans se nuire :** l'ordre de vente
commence par le Maghreb parce que la locale `fr`, Chargily et les référentiels
DZ/MA/TN sont **déjà livrés** — le coût d'ouverture y est proche de zéro. L'ordre
d'ingénierie commence par le Golfe parce que c'est là que le ticket justifie
l'investissement de validation. Un marché peut donc être **servi sans effort
d'ingénierie** (Maghreb) pendant qu'un autre **reçoit l'effort d'ingénierie**
(Golfe) — et le premier finance le second.

**Ce que l'arbitrage interdit :**

- ouvrir un marché du Golfe **en prospection à froid** avant d'avoir une
  référence maghrébine — `INTERNATIONAL_EXPANSION.md` §2.2 établit que la porte
  d'entrée réaliste y est la filiale d'un groupe déjà client, pas un appel froid ;
- valider un référentiel de paie pour un marché où l'on n'a **aucun** client
  payant — la validation est un coût de vente, pas un coût de développement ;
- annoncer un ordre unique sans dire à quelle question il répond. C'est
  exactement ce qui a produit la contradiction que cette section ferme.

**La garde :** `dev-hub/tools/check-gtm-consistency.sh` vérifie désormais que
tout document de `docs/DISTRIBUTION/` qui affirme un ordre de marché le
**qualifie** (vente ou ingénierie). Un ordre non qualifié est signalé.


## 1. Ce que le produit rend déjà possible

| Capacité | État | Preuve |
|---|---|---|
| 4 locales produit (fr, en, tr, ar) | `livré` | `shared/i18n/locales/` |
| Arabe en RTL | `livré` | locales `ar` |
| Moteur de paie multi-pays | `livré` — **26 codes pays résolus** | `CountryRulesResolver::defaultRulesMap()` |
| Paiement international | `livré` | Stripe |
| Paiement Maghreb | `livré` | Chargily |
| Auto-hébergement | `livré` | MIT, Docker, Render |
| Fuseau et devise par tenant | `livré` | modèle tenant |
| 8 marques par verticale | `implémenté` | `MARQUES_ET_IDENTITES.md` |

`[sourcé]` `docs/marketing/strategie-distribution.md` Pilier C,
`docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md` et
`api/app/Modules/Payroll/Infrastructure/Services/CountryRulesResolver.php`.

### 1.1 Les 26 codes pays, mesurés dans le code

Le résolveur enregistre **26 codes ISO** répartis en quatre familles. Ce tableau
est **dérivé du code**, pas d'une intention : chaque ligne est vérifiable dans
`CountryRulesResolver::defaultRulesMap()` et dans la classe citée.

| Famille | Codes | Classe | Niveau |
|---|---|---|---|
| Dédiées | DZ, MA, TN, FR, TR | `*PayrollRules` par pays | `pilot` |
| Dédiée | **SN** | `SenegalPayrollRules` | **`production`** |
| CEMAC | CM, CF, TD, CG, GA, GQ | `CemacPayrollRules` (par membre) | `pilot` |
| CEDEAO/UEMOA | CI, ML, BF, BJ, TG, NE | `CedeaoPayrollRules` (par membre) | `pilot` |
| Packs EN | CA, GB, US | `Canada` / `UnitedKingdom` / `UnitedStates` | `pilot` |
| Expansion #10296 | AE, SA, NG, KE, GH | `*PayrollRules` par pays | `pilot` |

**Total : 26 codes, dont 1 en `production` (SN) et 25 en `pilot`.**

**Ce que cette mesure corrige.** Une version antérieure de ce document annonçait
« 21 pays résolus » et marquait `[à vérifier]` la couverture de SN, CI, TR, du
Golfe et de l'Afrique anglophone. C'était **faux dans les deux sens** : le
moteur couvre 5 codes de plus que ce qui était annoncé, et le Sénégal est en
`production` — le seul pays dans ce cas. Un commercial qui lisait ce document
vendait **moins** que ce que le produit sait faire, et ne savait pas qu'il
pouvait vendre la paie sénégalaise sans réserve.

**La nuance qui compte, et qui reste vraie :** le **moteur** est livré pour les
26 codes ; les **règles** ne sont validées par un expert local que pour le
Sénégal. On peut donc vendre « un moteur qui gère 26 pays », et « une paie
sénégalaise validée ». Pour les 25 autres, on vend le moteur, jamais la
conformité — la différence est la même qu'entre « un moteur de calcul » et « un
calcul validé par un expert ».

**La garde :** `dev-hub/tools/check-distribution-brands.py` vérifie que ce
tableau ne peut plus diverger du résolveur (issue #10369).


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

| Marché | Locale | Paiement | Paie (niveau réel) | Canal | Statut |
|---|---|---|---|---|---|
| **Algérie (DZ)** | fr, ar | Chargily | `pilot` | communautés, outbound | **marché d'origine** |
| **Maroc (MA)** | fr, ar | Chargily | `pilot` | communautés, outbound | proche |
| **Tunisie (TN)** | fr, ar | Chargily | `pilot` | communautés | proche |
| **Sénégal (SN)** | fr | Stripe | **`production`** | communautés | **vendre la paie sans réserve** |
| **Côte d'Ivoire (CI)** | fr | Stripe | `pilot` (CEDEAO) | communautés | à ouvrir |
| **Mali, Burkina, Bénin, Togo, Niger** | fr | Stripe | `pilot` (CEDEAO) | communautés | à ouvrir |
| **Cameroun, Gabon, Congo, Tchad, RCA, Guinée éq.** | fr | Stripe | `pilot` (CEMAC) | communautés | à ouvrir |
| **Turquie (TR)** | tr | Stripe | `pilot` | SEO, social | à ouvrir |
| **Golfe (AE, SA)** | en, ar | Stripe | `pilot` | partenaires | à ouvrir |
| **Afrique anglophone (NG, KE, GH)** | en | Stripe | `pilot` | SEO, social | à ouvrir |
| **Europe francophone (FR, BE)** | fr | Stripe | `pilot` (FR) | SEO, partenaires | à ouvrir |
| **Canada, Royaume-Uni, États-Unis** | en | Stripe | `pilot` | SEO, partenaires | à ouvrir |

`[sourcé]` pour les locales, les paiements et les niveaux de paie : le tableau
§1.1, dérivé de `CountryRulesResolver`. **Aucune ligne n'est plus `[à vérifier]`** :
la couverture est mesurée dans le code, pas supposée.

**Règle :** un marché dont la paie est en `pilot` se vend **sans** la paie
(pointage, absences, CRM), ou avec la réserve écrite du §3.5. Vendre la paie sur
un pays `pilot` comme si elle était validée est le moyen le plus rapide de perdre
une référence. **Le Sénégal est la seule exception** : sa paie est en
`production`, donc vendable sans réserve.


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

### 4.3 L'ordre — **ordre de vente**

C'est l'ordre dans lequel on **ouvre la prospection**, pas celui dans lequel on
investit l'ingénierie (voir §0.1 pour l'arbitrage entre les deux).

```
1. DZ (marché d'origine)      — paie pilot, canal communautaire
2. MA, TN                     — même locale, même paiement, même paie
3. FR/BE (francophone)        — même locale, Stripe, SEO
4. SN, CI (francophone)       — même locale, Stripe, communautés
5. TR (turc)                  — locale dédiée, marché isolé
6. Golfe + Afrique anglophone — anglais, partenaires
```

**Pourquoi cet ordre :** chaque étape réutilise la locale et le paiement de la
précédente. On n'ouvre un marché que quand le coût marginal est proche de zéro.
Ouvrir la Turquie en premier coûterait une locale, un canal et un support pour
un seul marché.

**Ce que cet ordre ne dit pas :** il ne dit pas où valider un référentiel de
paie. Le Golfe et l'Afrique anglophone reçoivent l'effort d'ingénierie **avant**
d'être ouverts à la vente — c'est l'ordre de `INTERNATIONAL_EXPANSION.md`, et
les deux ne se contredisent que si on les confond.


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

### 5.1 La grille de prix par marché — méthode, pas chiffres

Une décision ouverte sans méthode ne se prend jamais. Cette section donne la
**méthode** et le **plancher calculable** ; elle ne fixe **aucun prix** : un prix
inventé ici serait un engagement commercial que personne n'a validé.

**Le plancher, par marché.** Le prix plancher d'un marché n'est pas un
pourcentage du prix d'origine : c'est le coût réel de servir un client de ce
marché, plus la marge minimale acceptée.

```
plancher(marché) = coût_validation(marché) / clients_visés(marché)
                 + coût_support(marché)
                 + marge_minimale
```

| Terme | Ce qu'il contient | Où il se mesure |
|---|---|---|
| `coût_validation(marché)` | heures d'ingénierie pour valider le référentiel de paie et la conformité du marché, valorisées au coût interne | suivi de temps d'ingénierie |
| `clients_visés(marché)` | nombre de clients payants sur lesquels amortir cette validation (hypothèse de plan, pas un engagement) | plan commercial du marché |
| `coût_support(marché)` | coût mensuel du support dans la langue du marché, par client | coût de support constaté |
| `marge_minimale` | marge plancher décidée par la direction, en points de pourcentage | décision de direction |

**La procédure de décision, par marché.** Pour chaque marché, dans l'ordre de
vente du §4.3 :

1. **Calculer le plancher** avec la formule ci-dessus, en documentant chaque
   terme et sa source. Un terme non mesuré est écrit `[à mesurer]` — jamais
   estimé en silence.
2. **Comparer au prix d'origine** (29 / 79 €) et au prix des concurrents locaux
   relevés (§6, « concurrence locale moins chère »).
3. **Proposer un prix** dans l'intervalle `[plancher, prix d'origine]`, avec la
   justification écrite.
4. **Faire trancher le propriétaire** — la direction commerciale — et consigner
   la décision, sa date et son auteur dans le registre du plan de partage
   (`plan-registre.json`, indicateur « prix par marché »).

**Ce que cette section interdit :** publier un prix sur une vitrine avant que
l'étape 4 soit faite. Un prix affiché est un engagement ; le plancher n'est
qu'une contrainte interne.

**Propriétaire de la décision :** direction commerciale. **Échéance :** avant la
première vente hors Maghreb (§5, ci-dessus). Tant que la décision n'est pas
consignée, le marché se vend **au prix d'origine**, jamais en dessous du
plancher calculé.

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
