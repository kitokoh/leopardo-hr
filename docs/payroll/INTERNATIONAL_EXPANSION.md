# Expansion internationale de la paie — Golfe, Afrique anglophone, monde francophone

> **Statut** : document de travail, révision 1 (2026-12-06).
> **Portée** : référentiels de paie livrés par l'issue #10296 (AE, SA, NG, KE, GH) et
> feuille de route des pays suivants. **Ce document ne remplace pas une validation
> par un expert local** : les cinq référentiels livrés sont en statut `pilot` et le
> resteront jusqu'à ce que la validation décrite au §5 soit faite et tracée.
>
> **Ce que ce document tranche** : les trois points laissés ouverts par le business
> plan (§1 financements non dilutifs, §2 comportement des acheteurs du Golfe,
> §3 coût de validation NG/KE/GH), et la couverture francophone (§4).

---

## 0. Pourquoi l'international, et pourquoi pas l'Algérie en premier

L'étude de marché du projet a établi que le SAM maghrébin du segment « groupe
multi-entités » vaut **1 à 12 M€/an** — quelques centaines de comptes, dont une
part significative de donneurs d'ordre publics. Ce n'est pas un bassin qui porte
2 M€ d'ARR sans en prendre la quasi-totalité.

Le Maghreb reste donc **la base d'ingénierie et le marché de référence** (premiers
pilotes, premières références vérifiables, coût de développement le plus bas), pas
le moteur de croissance. L'ordre d'attaque retenu par le business plan est :

| Rang | Marché | Ticket moyen | Cycle | Justification |
|---|---|---:|---:|---|
| 1 | **Golfe** (AE, SA) | 72 k€/an | 7 mois | Urgence réglementaire (WPS, Mudad), capacité à payer, marché MEA HCM 2,83 Md$ |
| 2 | **Afrique anglophone** (NG, KE, GH) | 34 k€/an | 5 mois | CAGR 14,6 %, concurrence pointage+paie plus faible, CAC divisé par deux |
| 3 | **Europe / France** | — | 9 mois | Crédibilité seulement : 110+ éditeurs SIRH, 4 clients visés en 2029 |
| 4 | **Maghreb** | — | — | Base d'ingénierie et marché de référence, 5,4 % de l'ARR 2029 |

⚠️ **Arbitrage #10367 — deux ordres, deux questions.** L'ordre ci-dessus est
l'**ordre d'investissement d'ingénierie** (où valider des référentiels de paie :
le ticket du Golfe justifie l'effort). Il ne contredit pas l'**ordre de vente**
de [`docs/DISTRIBUTION/INTERNATIONAL.md`](../DISTRIBUTION/INTERNATIONAL.md) §4.3
(Maghreb d'abord : locale, paiement et référentiels déjà payés, coût marginal
nul). Quand les deux se contredisent, la règle de priorité est celle du §4.3 :
on suit l'ordre correspondant à la ressource qui est le goulot — ingénierie ou
commercial. Aucun des deux documents ne pilote l'autre.

**Le monde francophone n'est pas oublié** : il est traité au §4 comme un
**quatrième cercle à coût marginal quasi nul**, parce que le moteur possède déjà
les référentiels DZ, MA, TN, SN, CI, BF, ML, CM, GA, CG, TG. C'est un actif
déjà payé qu'il serait absurde de ne pas exploiter — mais il ne justifie pas
d'effort commercial dédié avant 2028.

---

## 1. Financements non dilutifs — éligibilité

**Question posée par le business plan** : le plan repose sur 740 k€ en trois
tranches. Une partie peut-elle être non dilutive ?

**Réponse : oui, mais le montant mobilisable est modeste au regard du besoin, et
il dépend d'un choix de structure qui n'est pas encore fait.** C'est le point
bloquant : l'éligibilité n'est pas une propriété du produit, c'est une propriété
de la **personne morale**. Tant que la société n'est pas constituée, la question
n'a pas de réponse — seulement des scénarios.

### 1.1 Les trois structures possibles et ce qu'elles ouvrent

| Structure | Dispositifs accessibles | Plafond réaliste | Délai | Contrainte |
|---|---|---:|---:|---|
| **SAS française** | Bourse French Tech, Prêt d'amorçage Bpifrance, Prêt Innovation, CIR/CII, JEI | 30–100 k€ subvention + 50–300 k€ prêt | 2–4 mois | 3 ans d'existence pour le Prêt Innovation ; CIR exige un « verrou technique », pas de l'automatisation de tâches |
| **SARL algérienne** | ANADE, FNI, dispositifs startup label « Startup » | Faible en devise | Long | Contrôle des changes : sortie de capitaux difficile, incompatible avec un actionnariat international |
| **Holding Delaware / UK Ltd** | Peu de subventions ; accès aux grants africains et au VC | 0 subvention | — | Aucun dispositif européen ; les grants africains exigent une incorporation locale |

**Recommandation** : **SAS française** comme véhicule de tête, avec filiales
locales là où la vente l'exige (Arabie saoudite : entité ou partenaire local
obligatoire pour le secteur public ; Nigeria : entité locale pour facturer en NGN).
C'est le seul montage qui combine subvention européenne, crédit d'impôt recherche
et crédibilité auprès d'acheteurs du Golfe.

### 1.2 Ce qui est réellement mobilisable

| Dispositif | Montant | Dilution | Ce qu'il finance | Verdict |
|---|---:|---|---|---|
| **Bourse French Tech** | jusqu'à 30 k€ (jusqu'à 70 % des dépenses) | 0 % | Amorçage, études de marché, design | **Accessible** — dossier simple, mais ticket faible |
| **Prêt d'amorçage Bpifrance** | 50–100 k€ (plafonné aux fonds propres) | 0 % | Amorçage | **Accessible** si capital social ≥ 50 k€ |
| **Prêt Innovation Bpifrance** | 50 k€–5 M€ | 0 % | Dépenses immatérielles d'innovation | **Non accessible avant 3 ans d'existence** — donc 2029 au plus tôt |
| **CIR / CII** | 30 % des dépenses R&D | 0 % | R&D | **Conditionnel** : le moteur de paie multi-pays peut qualifier (complexité algorithmique, pas simple CRUD) ; à faire qualifier par un cabinet spécialisé |
| **JEI** | Exonérations de charges | 0 % | Ingénierie | **Accessible** si < 8 ans et dépenses R&D > 15 % |
| **Grants africains** (Google Black Founders Fund, Mastercard Foundation, Tony Elumelu) | 5–100 k€ | 0 % | Pilotes, traction | **Accessible** mais exige une entité africaine et une traction mesurable |

**Total réaliste non dilutif sur 2027–2028 : 80 à 180 k€**, soit **11 à 24 % du
besoin de 740 k€**. Ce n'est pas un financement, c'est un **amortisseur** : il
repousse d'environ un trimestre le point où la trésorerie impose la levée.

### 1.3 Ce qu'il ne faut pas faire

Ne pas construire le plan sur l'hypothèse d'un CIR de 30 % sur l'ensemble de la
R&D. Le CIR est **contrôlé a posteriori** et se reprend en cas de requalification.
Un plan qui compte 200 k€ de CIR en trésorerie 2028 et se les voit refuser en
2029 est un plan qui meurt. **Le CIR doit être traité comme un bonus, jamais
comme une ligne de financement.**

---

## 2. Comportement réel des acheteurs du Golfe face à un éditeur sans référence locale

**Question posée** : un éditeur sans référence locale peut-il vendre au Golfe ?

**Réponse courte : oui pour le secteur privé mid-market, non pour le secteur
public et les grands groupes — et le facteur décisif n'est pas la référence, c'est
l'hébergement des données et la responsabilité en cas d'erreur de conformité.**

### 2.1 Ce que la recherche documentaire établit

Les guides d'achat du Golfe convergent sur un point : **la localisation est le
critère premier, pas la fonctionnalité**. Les critères cités par les cabinets de
sélection sont, dans l'ordre : fichiers WPS, GOSI, Mudad, Muqeem, indemnité de fin
de service, suivi de saudisation/émiratisation. Les suites globales (SAP, Oracle,
Workday) traitent ces éléments comme des modules additionnels ; les acteurs locaux
(Bayzat, ZenHR, palm.hr, Jisr, gulfHR, Ojoor) les ont nativement.

Deux exigences structurantes ressortent :

1. **Résidence des données.** La loi saoudienne de protection des données
   personnelles impose que les données des salariés saoudiens soient traitées et
   stockées **dans le Royaume**, sauf exemption. Un éditeur qui n'a pas
   d'hébergement en Arabie saoudite est éliminé d'office sur les appels d'offres
   qui posent cette exigence — et ils sont nombreux.
2. **Références locales exigées explicitement.** Les guides de sélection
   recommandent aux acheteurs de demander « des références d'entreprises
   émiriennes de taille et complexité comparables, pas des références régionales
   ou globales ». C'est un critère d'exclusion rédigé contre les éditeurs
   étrangers.

### 2.2 Ce que cela implique concrètement

| Segment d'acheteur | Référence locale exigée ? | Hébergement local exigé ? | Accessible sans référence ? |
|---|---|---|---|
| Grand groupe / secteur public SA | Oui, systématiquement | Oui | **Non** |
| ETI privée SA (200–2 000) | Souvent | Souvent | **Difficile** |
| PME/ETI privée AE (50–500) | Rarement | Rarement | **Oui** |
| Filiale régionale d'un groupe européen | Non (référence groupe suffit) | Parfois | **Oui — meilleure porte d'entrée** |

**La porte d'entrée réaliste n'est donc pas l'acheteur du Golfe, c'est la
filiale du Golfe d'un client européen ou maghrébin déjà convaincu.** C'est un
enchaînement de vente interne, pas une prospection à froid : le donneur d'ordre
est déjà acquis, la filiale suit. Cela change le modèle d'acquisition — le CAC
du Golfe n'est pas un CAC de prospection, c'est un CAC d'expansion.

### 2.3 Conséquences pour le plan

- **Ne pas budgéter de commercial terrain à Riyad ou Dubaï en 2027.** Le cycle de
  7 mois du business plan suppose un acheteur déjà qualifié ; en prospection
  froide il faut compter 12 à 18 mois et une référence locale préalable.
- **Investir d'abord dans l'hébergement régional**, pas dans la force de vente.
  Sans hébergement en Arabie saoudite, le segment SA est fermé quel que soit le
  nombre de commerciaux.
- **Cibler en priorité les filiales de groupes européens et maghrébins** : c'est
  le seul segment où l'absence de référence locale n'est pas disqualifiante.
- **Le premier client du Golfe doit être un pilote payant, pas une référence
  gratuite.** Une référence non payante ne convainc aucun acheteur du Golfe et
  coûte le même effort d'implémentation.

---

## 3. Coût effectif de validation des référentiels NG / KE / GH par un fiscaliste

**Question posée** : combien coûte la validation qui ferait passer ces trois
référentiels de `pilot` à `production` ?

**Réponse : 12 000 à 30 000 € pour les trois pays, sur 6 à 10 semaines — et ce
n'est pas le coût le plus lourd. Le coût réel est la maintenance annuelle, qui
n'est pas un one-shot.**

### 3.1 Décomposition par pays

| Poste | Nigeria | Kenya | Ghana |
|---|---:|---:|---:|
| Revue du barème et des déductions | 3–6 k€ | 2–4 k€ | 2–4 k€ |
| Revue des cotisations sociales | 1–2 k€ | 1–2 k€ | 1–2 k€ |
| Revue des obligations déclaratives (formats, échéances) | 1–2 k€ | 1–2 k€ | 1–2 k€ |
| Test sur 3 bulletins réels anonymisés | 1–2 k€ | 1–2 k€ | 1–2 k€ |
| **Total par pays** | **6–12 k€** | **5–10 k€** | **5–10 k€** |
| **Total trois pays** | | **16–32 k€** | |

Fourchette retenue au business plan : **12–30 k€**, en supposant une négociation
groupée avec un cabinet panafricain (Deloitte, PwC, KPMG ont des bureaux dans les
trois pays et facturent moins cher en lot qu'en mission séparée).

### 3.2 Le coût qui n'est pas dans le business plan

**La maintenance.** Un référentiel validé en 2027 est faux en 2029 : le Nigeria
vient d'en faire la démonstration (Nigeria Tax Act 2025, en vigueur au
1er janvier 2026, qui abroge la CRA — voir #10303). Il faut donc budgéter une
**revue annuelle par pays : 2 à 4 k€/an/pays**, soit **6 à 12 k€/an** pour les
trois. Sur trois ans, le coût total de possession d'un référentiel validé est de
**30 à 65 k€**, pas 12–30 k€.

### 3.3 Ce que la validation achète réellement

Elle n'achète pas la conformité — elle achète le **droit de dire qu'on l'a
vérifiée**, et elle transfère une part de responsabilité. Un éditeur qui vend un
bulletin faux à un client nigérian s'expose à un contentieux ; un éditeur qui a
fait valider son barème par un cabinet local a une défense documentée.

**Recommandation** : valider **le Nigeria en premier** (marché le plus grand,
législation la plus récemment bouleversée, donc le plus grand risque d'erreur),
puis le Kenya, puis le Ghana. Ne pas valider un pays avant d'avoir un client
payant qui l'exige : la validation est un coût de vente, pas un coût de
développement.

---

## 4. Le monde francophone — quatrième cercle, coût marginal quasi nul

Le moteur possède déjà les référentiels de onze pays francophones. C'est un actif
**déjà financé** qu'il serait absurde de laisser dormir, mais qui ne justifie pas
d'effort commercial dédié avant 2028.

### 4.1 Ce qui est déjà là

| Zone | Pays couverts | Statut |
|---|---|---|
| Maghreb | DZ, MA, TN | Référentiels existants, DZ le plus mature |
| Afrique de l'Ouest (UEMOA) | SN, CI, BF, ML | `CedeaoPayrollRules`, pilot |
| Afrique centrale (CEMAC) | CM, GA, CG, TG | `CemacPayrollRules`, CM le plus avancé |
| Océan Indien | — | Non couvert |

### 4.2 Pourquoi c'est un cercle et pas un marché prioritaire

Le ticket moyen francophone hors Maghreb est faible (PME de 20 à 200 salariés,
budget paie de 2 à 8 k€/an), le cycle est long (décision souvent portée par un
groupe familial), et le taux de change FCFA est arrimé à l'euro — ce qui protège
la marge mais plafonne les prix. **Le coût d'acquisition dépasse le ticket.**

C'est donc un marché **d'opportunité, pas de conquête** : on le sert quand un
client arrive par recommandation, on ne lui consacre pas de commercial.

### 4.3 Le seul cas où le francophone devient prioritaire

**La filiale francophone d'un groupe du Golfe ou d'un groupe européen.** Un
groupe saoudien qui a des filiales au Sénégal et en Côte d'Ivoire achète un
éditeur capable de couvrir les deux — et c'est précisément ce que le moteur sait
faire. C'est le même enchaînement qu'au §2.2 : la vente se fait sur le siège, la
couverture francophone est un argument, pas un marché.

---

## 5. Feuille de route des référentiels

| Pays | Référentiel | Statut | Validation | Blocage connu |
|---|---|---|---|---|
| AE | `UnitedArabEmiratesPayrollRules` | `pilot` | À planifier | WPS non modélisé (fichier de salaire à produire) |
| SA | `SaudiArabiaPayrollRules` | `pilot` | À planifier | Mudad non modélisé ; hébergement local requis |
| NG | `NigeriaPayrollRules` | `pilot` | **Priorité 1** | NTA 2025 corrigé (#10303) ; administration PAYE par État non modélisée |
| KE | `KenyaPayrollRules` | `pilot` | Priorité 2 | SHIF en transition (remplace NHIF) |
| GH | `GhanaPayrollRules` | `pilot` | Priorité 3 | Tier 2/Tier 3 des pensions non modélisés |

**Règle de gouvernance** : aucun pays ne passe en `production` sans
`verificationDate()` renseignée et `ExpertValidationRegistry` satisfait. La garde
est fail-closed : c'est volontaire. Un référentiel faux est plus dangereux qu'un
référentiel absent, parce qu'il produit un bulletin qui *paraît* juste.

---

## 6. Ce qui reste ouvert

1. **Structure juridique non tranchée.** Tout le §1 en dépend. Décision à prendre
   avant tout dépôt de dossier de subvention.
2. **Hébergement régional en Arabie saoudite non chiffré.** C'est pourtant le
   prérequis du segment SA (§2.3). À chiffrer avant d'engager un commercial.
3. **WPS et Mudad non modélisés.** Les référentiels AE et SA calculent la paie
   mais ne produisent pas les fichiers de conformité. Sans eux, le produit ne
   remplace pas le concurrent local — il le complète.
4. **Aucune validation experte obtenue.** Les cinq référentiels restent `pilot`.
5. **Le CIR n'est pas qualifié.** À faire expertiser avant de l'inscrire au plan
   de trésorerie.

---

*Ce document est un document de travail interne. Il ne constitue ni un conseil en
investissement, ni un avis juridique ou fiscal. Les fourchettes de coût sont des
estimations de cadrage à confirmer par devis ; les éléments réglementaires
(WPS, Mudad, NTA 2025, SHIF, résidence des données) doivent être vérifiés auprès
d'un conseil local compétent avant tout engagement contractuel.*
