# Plan de distribution

> **Statut :** actif depuis #10067 (2026-12-01).
> **Stratégie de référence :** [`docs/GOTO_MARKET/REPOSITIONNEMENT_2026.md`](../GOTO_MARKET/REPOSITIONNEMENT_2026.md) v2.
> **Arbitrage :** [`docs/GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md`](../GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md).
> **Qualification des leads :** [`docs/GOTO_MARKET/QUALIFICATION_LEADS.md`](../GOTO_MARKET/QUALIFICATION_LEADS.md).
>
> Ce plan **décide** la séquence. Les canaux eux-mêmes (UTM, cadence, owner) sont dans
> `docs/GOTO_MARKET/REGISTRE_CANAUX.md` — on n'en recopie rien ici, on y renvoie.

## 0. Ce qui a changé, et pourquoi

Ce plan était construit sur la stratégie PME : vagues V1-V5 faites d'annuaires
open source, de Product Hunt, de Show HN et de groupes Facebook. **Aucun de ces
canaux ne produit un rendez-vous avec un DAF**, encore moins un dossier de
sécurité validé par un RSSI. Le plan et la stratégie ne parlaient pas du même
client.

Il est réécrit pour le cycle entreprise. Les canaux self-serve ne disparaissent
pas : ils deviennent le **canal secondaire** (§5), pour les leads `cold` et
`warm` qui arrivent par recherche organique.

## 1. Objectif

Signer **un pilote payant** sur une entité d'un groupe multi-entités de 500 à
5 000 salariés, puis en faire une référence chiffrée qui ouvre le segment.

**Ce que l'on ne fait pas** : prospecter avant que les prérequis bloquants
soient livrés. Le repositionnement déclare SAML, multi-entités et audit
immuable **bloquants avant prospection**. Un pilote brûlé sur une revue DSI
ferme le segment.

## 2. Prérequis bloquants (avant le premier appel)

**La liste de référence est `SUIVI.md` §1.1 — sept lignes, pas quatre.** Ce
plan en résume les quatre qui se voient en revue technique ; les trois autres
(dossier de sécurité, référentiel de paie DZ validé, test de charge) bloquent
autant et sont suivis au même endroit. Un compteur qui annoncerait « quatre »
ici et « sept » dans le tableau de bord rendrait la règle « pas de prospection
avant P0 » invérifiable : chacun pourrait considérer que « les quatre du plan »
sont verts et lancer l'outbound.

| Prérequis | État au 2026-12-03 | Pourquoi c'est bloquant |
|---|---|---|
| **SAML 2.0** (Entra ID + ADFS) | ❌ `SSOService.php` déclare `'saml' => false` | Un DSI ne valide pas un outil sans SSO fédéré. |
| **Multi-entités** | ❌ Aucun modèle d'entité juridique | C'est le besoin n°1 du segment : une paie par entité, un total groupe. |
| **Audit immuable** | ✅ Livré le 2026-12-03 (#10156) — triggers append-only sur `audit_logs` | Le besoin n°3 est aussi critique que la paie pour un groupe. |
| **SCIM 2.0** (provisioning) | ❌ 0 occurrence de `scim` dans `api/app` | Arrivées/départs manuels à 500-5 000 salariés : le DSI compte les heures. |
| **Dossier de sécurité** (60 questions type) | ❌ Sections 1-3 rédigées, dossier non complet | Il est demandé avant tout pilote, pas après. |
| **Référentiel de paie DZ validé** | ❌ Référentiels en statut `pilot` | Un DAF ne signe pas sur un référentiel non validé par un conseil local. |
| **Test de charge 1 000+ salariés** | ❌ Charge non mesurée au-delà de quelques centaines | Le pilote échoue sur la charge s'il n'est pas testé avant, pas pendant. |

**Règle :** tant que ces **sept** lignes ne sont pas vertes, ce plan reste en
phase 0. Les actions de §3 sont prêtes, pas lancées. L'avancement est mesuré par
`scripts/distribution-status.py` (aujourd'hui **1/7**).

## 3. Séquence entreprise

| Phase | Contenu | Sortie attendue | Durée |
|---|---|---|---|
| **P0 — Prérequis** | SAML, multi-entités, audit immuable, dossier de sécurité | Build démontrable à un DSI | 4-5 mois |
| **P1 — Ciblage** | 10 groupes nommés, cartographie DAF/DSI, thèse par compte | Liste qualifiée, pas une liste d'e-mails | 2 sem. |
| **P2 — Outbound DAF** | Séquence nominative : le DAF d'abord, jamais la DRH | 3-5 conversations qualifiées | 6 sem. |
| **P3 — Démonstration** | Démo sur **leurs** données, pas sur une base de démo | Revue technique avec le DSI | 3 sem. |
| **P4 — Pilote payant** | 12 semaines, une entité, un site, 150-400 salariés, 8-15 k€ | Contrat de pilote, critères de succès écrits | 12 sem. |
| **P5 — Référence** | Résultats chiffrés, étude de cas, ouverture du groupe | 1 référence nommable | 4 sem. |

### P1 — Les 10 groupes cibles

La liste nominative n'est pas dans ce dépôt : elle contient des noms de
sociétés et de personnes, et `dev-hub/tools/check-public-docs-no-pii.sh`
interdit les lignes nominatives non marquées fictives. Elle vit dans l'outil
CRM, avec `owner_id` renseigné (voir `QUALIFICATION_LEADS.md`).

**Critères de sélection d'un compte** (à appliquer, pas à discuter) :

1. 500 à 5 000 salariés, **au moins 3 entités juridiques** dans au moins 2 pays.
2. Une verticale packagée (voyage, restauration, commerce, hôtellerie, négoce,
   pharmacie, mobilité, éducation, santé) — pas un métier sur mesure.
3. Un DAF identifiable et joignable (LinkedIn, réseau, conférence).
4. Un outil de paie en fin de contrat ou un ERP on-premise vieillissant.
5. Un projet daté (budget voté, échéance connue).

Un compte qui échoue à un seul critère n'entre pas dans la liste. Dix comptes
qui cochent les cinq valent mieux que cent qui en cochent deux.

**Comment on vérifie chaque critère** — un critère qu'on ne peut pas vérifier
n'est pas un critère, c'est une impression :

| # | Critère | Seuil | Où on le vérifie | Si non |
|---|---|---|---|---|
| 1 | Taille et structure | 500-5 000 salariés, ≥ 3 entités, ≥ 2 pays | Registre du commerce, rapport annuel, LinkedIn « Établissements » | Trop petit → self-serve ; trop grand → cycle 12-18 mois, hors capacité |
| 2 | Verticale packagée | Une des 8 verticales §4, statut produit `livré` | `docs/ARCHITECTURE_STATUS.md` §3 | Une verticale sans tests dédiés ne reçoit **ni** campagne **ni** compte cible |
| 3 | Décideur identifiable | Un DAF nommé, joignable | LinkedIn, presse spécialisée | Sans DAF identifié, le compte reste en veille : on ne prospecte pas la DRH |
| 4 | Déclencheur technique | Paie en fin de contrat, ERP vieillissant, consolidation manuelle | Offres d'emploi (« migration paie »), communiqués | Pas de déclencheur = pas d'urgence = pas de budget cette année |
| 5 | Projet daté | Budget voté ou échéance connue | Rapport annuel, presse, conversation | Un projet « un jour » n'est pas un projet |

**Notation** (pour classer les 10, pas pour décider s'ils entrent) :

| Signal | Points |
|---|---|
| Paie en fin de contrat dans les 6 mois | +3 |
| Migration ERP annoncée publiquement | +3 |
| Croissance externe récente (rachat, nouvelle entité) | +2 |
| Offre d'emploi « consolidation paie » ou « SIRH groupe » | +2 |
| DAF présent en conférence sur la paie / la conformité | +1 |
| Aucun signal | 0 |

Trois comptes à 0 point dans une liste de dix : c'est normal, ils servent de
témoins. **Six** comptes à 0 point : la liste est une liste d'e-mails, pas une
liste qualifiée — on recommence le ciblage.

**Fiche de compte** (gabarit à remplir dans le CRM) :

```
Compte            : [nom — dans le CRM uniquement]
Salariés          : [n]        Entités : [n]        Pays : [n]
Verticale         : [une des 8]        Statut produit : [livré / pilot]
DAF               : [nom, fonction, canal]   → CRM owner_id
DSI               : [nom, fonction]          → CRM owner_id
Déclencheur       : [lequel, avec sa date]
Projet daté       : [échéance, source]
Score             : [0-11]
Thèse en 2 phrases: [ce qu'on ferait sur UNE entité, en 12 semaines]
Risque principal  : [ce qui peut faire échouer le pilote chez eux]
```

La **thèse en deux phrases** est le seul champ qui compte vraiment : c'est elle
qui devient le message de l'étape 1 ci-dessous. Si on ne peut pas l'écrire, le
compte n'est pas compris — et un message générique se voit immédiatement.

**Ce qui disqualifie immédiatement** (limites réelles du produit au 2026-12-02,
pas des préférences commerciales) :

- le compte exige une conformité légale « validée » — les référentiels de paie
  sont en statut `pilot` ;
- le compte exige SOC 2 ou ISO 27001 **avant** le pilote — nous ne les avons pas ;
- le compte veut un déploiement groupe d'emblée — le plan commence par **une**
  entité ;
- le compte est une administration publique — cycle d'achat incompatible avec un
  pilote de 12 semaines.

### P2 — La séquence outbound

L'entrée est le **DAF**, jamais la DRH (`REPOSITIONNEMENT_2026.md` l. 124).
La DRH est l'utilisateur, pas le déclencheur d'achat.

| Étape | Canal | Message | Objectif |
|---|---|---|---|
| 1 | LinkedIn / e-mail nominatif | Une observation précise sur **leur** situation (entités, pays, outil) — pas un pitch | Obtenir 15 minutes |
| 2 | Appel de 15 min | Trois questions : combien d'entités, comment la paie est consolidée, quelle échéance | Qualifier ou disqualifier |
| 3 | E-mail de suivi | Une page : ce qu'on ferait sur **une** entité, en 12 semaines, pour quel prix | Proposer le pilote |
| 4 | Revue technique | DSI + DAF, dossier de sécurité en main | Lever le blocage technique |

**Ce qu'on ne fait pas :** envoyer une séquence de masse. Dix comptes, dix
messages différents, écrits à partir de ce qu'on sait d'eux.

#### Étape 1 — Observation nominative (90 mots maximum)

```
Objet : [une observation factuelle sur leur situation — pas un pitch]

Bonjour [Prénom],

[Un fait vérifié sur leur groupe : « vous avez ouvert une troisième entité en
[ville] en [mois] », « votre rapport annuel mentionne [n] pays », « l'offre
pour un responsable consolidation paie que vous avez publiée en [mois] »].

Dans ce genre de configuration, la paie se consolide souvent à la main entre
les entités, et les heures des sites arrivent au siège avec une semaine de
retard.

Est-ce que c'est un sujet chez vous en ce moment ? 15 minutes suffisent pour
le savoir.

[Signature]
```

**Ce qui fait échouer ce message** : une phrase qui pourrait être envoyée à
n'importe quel groupe (« dans un environnement multi-entités, la paie est
complexe »). Si le fait du premier paragraphe n'est pas vérifiable, on ne
l'écrit pas — on cherche un autre fait.

#### Étape 2 — Appel de 15 minutes

**Objectif** : qualifier ou disqualifier. **Ne pas présenter le produit.**

1. **« Combien d'entités juridiques, et dans combien de pays ? »**
   → Si < 3 entités ou 1 seul pays : hors cible, on arrête poliment.
2. **« Comment la paie est-elle consolidée aujourd'hui entre les entités ? »**
   → La réponse révèle le vrai problème : tableur, prestataire par pays, ERP unique.
3. **« Quelle est l'échéance ? Un contrat qui se termine, un budget voté, une migration ? »**
   → Sans échéance, il n'y a pas de projet cette année. On note et on reprend dans 6 mois.

**Ce qu'on écoute** : « ressaisie », « tableur », « on consolide à la main ».
C'est le signal d'achat. « On verra l'année prochaine » est le signal de sortie.

#### Étape 3 — E-mail de suivi (une page)

```
Objet : Une entité, 12 semaines, [n] salariés — ce qu'on ferait chez [Groupe]

Bonjour [Prénom],

Suite à notre échange, voici ce qu'on propose — sur **une** entité, pas sur le
groupe :

- Périmètre : [entité], [site], [n] salariés
- Durée : 12 semaines
- Ce qu'on livre : la paie de l'entité dans notre moteur, le pointage du site
  avec preuve des heures, les exports comptables
- Critères de succès, écrits avant de commencer :
  1. 3 paies consécutives sans erreur imputable à l'outil
  2. 100 % des heures du site prouvées
  3. Revue technique avec votre DSI avant signature
- Prix : [8-15 k€] pour le pilote

Ce qu'on ne promet pas : pas de conformité légale « validée » (nos référentiels
de paie sont en statut pilote), pas de SOC 2 ni ISO 27001 à ce jour, pas de
déploiement groupe avant un pilote réussi.

Si le périmètre vous convient, la prochaine étape est une revue technique avec
votre DSI — nous venons avec le dossier de sécurité.

[Signature]
```

> La section « ce qu'on ne promet pas » n'est pas une précaution : c'est ce qui
> fait qu'un DAF nous croit sur le reste. Un dossier qui cache ses manques se
> fait démonter en revue.

#### Étape 4 — Revue technique (DSI + DAF)

| Point | Ce qu'on apporte | Ce qu'on dit si ce n'est pas prêt |
|---|---|---|
| SSO | Architecture cible, date de livraison | « Pas livré au [date]. Cible : [date]. OIDC et MFA disponibles aujourd'hui. » |
| Multi-entités | Modèle de données cible | « En cours. Le pilote porte sur une entité, ce qui ne dépend pas de la consolidation. » |
| Audit | Journal applicatif actuel | « Piste inaltérable en cours. Cible : [date]. » |
| Isolation | Modèle multi-tenant + tests | Preuve à montrer |
| Hébergement | Régions, sous-traitants | Selon `SECURITE/PLAN_DOSSIER.md` §2 |

**Ne jamais improviser une réponse technique en revue.** « Je reviens vers vous
avec la preuve » vaut mieux qu'une réponse fausse : un DSI vérifie.

#### Cadence

| Jour | Action |
|---|---|
| J0 | Étape 1 envoyée |
| J+3 | Relance courte si pas de réponse (2 lignes, même fil) |
| J+7 | Si toujours rien : le compte passe en veille, on ne relance pas une troisième fois |
| J+10 | Étape 2 (appel) si réponse positive |
| J+14 | Étape 3 (e-mail de suivi) |
| J+21 | Étape 4 (revue technique) |

**Dix comptes en parallèle, pas dix messages le même jour.** Un envoi groupé se
voit et se signale entre DAF d'un même secteur.

## 4. Verticales cibles

| Verticale | Module(s) de référence | Statut produit |
|---|---|---|
| RH & paie | `HR`, `Payroll`, `Absence`, `Attendance` | noyau — priorité 1 |
| Comptabilité & dépenses | `Accounting`, `Expense`, `Billing` | livré |
| Commerce & distribution | `Trade`, `Retail`, `Catalog` | livré |
| Restauration & hôtellerie | `Restaurant`, `RestaurantManager`, `HospitalityManager` | livré (tests partiels) |
| Voyage & transport | `TravelAgency`, `Vtc`, `Fleet`, `FuelStation` | livré |
| Santé & pharmacie | `HealthManager`, `Pharmacy` | livré |
| Éducation | `EduManager` | livré |
| Agriculture | `FarmOs` | livré (sans tests dédiés) |

> **Un seul barème.** Les statuts viennent de la mesure publiée en
> `docs/ARCHITECTURE_STATUS.md` §3, et de nulle part ailleurs. Une verticale
> sans tests dédiés ne reçoit **ni** campagne payante **ni** compte cible
> entreprise avant d'être couverte. Le README ne dit plus « Pilot » là où ce
> plan dit « livré » : c'est le même mot pour le même état.

## 5. Canal secondaire — self-serve

Conservé, délimité, non prioritaire. Il sert les leads `cold` et `warm` qui
arrivent par recherche organique — pas la cible entreprise.

| Canal | Statut | Ce qu'il produit |
|---|---|---|
| SEO d'interception (« Alternative à X », « Leopardo vs X ») | Actif | Découverte organique, leads `cold`/`warm` |
| Annuaires open source, GitHub, awesome-selfhosted | Actif | Crédibilité, trafic qualifié |
| Essai gratuit 14 jours | Actif, **pour `cold`/`warm` seulement** | Conversion self-serve |
| Product Hunt, Show HN, Reddit, groupes Facebook | Occasionnel | Visibilité ponctuelle, pas une séquence |
| Cabinets comptables | Prescripteur possible | Pas un canal outillé |

**Règle d'aiguillage :** un lead `hot` (score ≥ 70, voir
`QUALIFICATION_LEADS.md`) ne reçoit **jamais** l'essai self-serve — il reçoit
le pilote payant. Un lead `cold` ne reçoit jamais un appel de prospection.

## 6. Règles de production

1. **Un brief par (catégorie × objet × cible)** — généré par
   `scripts/generate-video-brief.py`, jamais improvisé.
2. **Un texte par plateforme** — dans `REFERENCEMENT/TEXTES.md`, jamais
   copié-collé d'une plateforme à l'autre.
3. **Une ligne de suivi par action** — dans `SUIVI.md`, avec URL dès
   publication.
4. **Validation fondateur avant toute publication externe.**
5. **Aucune promesse d'essai 14 jours sur une surface destinée à la cible
   entreprise** — la promesse affichée est le pilote payant.

## 7. Ce qui compte comme succès

Pas le nombre de publications, ni le nombre de leads : le nombre de
**conversations qualifiées avec un DAF** puis de **pilotes signés**. Une vague
qui produit 20 posts et 0 conversation est un échec, et le tableau de bord
doit le montrer.

| Métrique | Cible 6 mois | Source |
|---|---|---|
| Comptes ciblés nommés | 10 | CRM (`owner_id` renseigné) |
| Conversations DAF qualifiées | 3-5 | CRM (statut `qualified`) |
| Revues techniques DSI | 1-2 | CRM |
| Pilotes payants signés | 1 | Contrat |
| Leads `hot` non rappelés sous 24 h ouvrées | 0 | `marketing:leads-sla-check` |

## 8. Risques

| Risque | Signal | Réponse |
|---|---|---|
| Les prérequis glissent | SAML non livré à M+2 | Ne pas prospecter ; le plan reste en phase 0 |
| Aucun compte ne coche les 5 critères | Liste < 5 comptes | Redescendre à l'étage C (ETI 200-500), comme le prévoit le repositionnement |
| Le pilote échoue sur la charge | Pointage non tenu à 1 000+ | Tester la charge **avant** le pilote, pas pendant |
| Le self-serve cannibalise l'attention | Leads `hot` traités comme `cold` | L'aiguillage par score est outillé, pas discrétionnaire |
