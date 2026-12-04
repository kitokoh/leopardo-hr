# Strategie de distribution

> **Source de verite :** `strategie-distribution.json` — ce Markdown en est l'export genere par `build_marketing.py`. Ne pas editer a la main.
> **Mis a jour :** 2026-12-03 · **Arbitrage :** ADR-GTM-001 (2026-12-01) : le cycle entreprise est la strategie de reference ; le self-serve est un canal secondaire delimite.

## Le cycle entreprise, avec un canal self-serve delimite

La strategie de reference est le cycle entreprise : un groupe multi-entites de 500 a 5 000 salaries, entree par le DAF, produit d'appel = pilote payant de 12 semaines. Le self-serve (annuaires, essai 14 jours, Product Hunt) est un canal secondaire, qui sert les leads cold et warm arrives par recherche organique.

### Contraintes

- Aucun canal self-serve ne produit un rendez-vous avec un DAF, encore moins un dossier de securite valide par un RSSI.
- La prospection ne demarre pas avant que SAML, multi-entites et audit immuable soient livres : un pilote brule sur une revue DSI ferme le segment.
- Une surface destinee a la cible entreprise ne promet jamais l'essai 14 jours : elle promet le pilote payant.

### Interdits

- Promettre l'essai 14 jours a une cible entreprise (le pilote payant est le produit d'appel).
- Prospecter avant que les prerequis bloquants P0 soient verts.
- Prospecter la DRH avant le DAF : la DRH est l'utilisateur, pas le declencheur d'achat.
- Promesse de conformite legale validee (les referentiels de paie sont en statut pilote).
- Chiffre d'adoption publie sans date de mesure.

## Pilier A — Cycle entreprise (strategie de reference)

**Signer un pilote payant sur une entite, puis en faire une reference chiffree.**

Un groupe multi-entites de 500 a 5 000 salaries, entree par le DAF, pilote payant de 12 semaines sur une seule entite. C'est la seule sequence qui produit un contrat, et elle exige des prerequis livres avant le premier appel.

| Element | Mecanisme | Preuve / etat |
|---|---|---|
| **Prerequis P0** | SAML 2.0, multi-entites, audit immuable, dossier de securite | build demontrable a un DSI (PLAN_DISTRIBUTION.md §2) |
| **Ciblage P1** | 10 groupes nommes, cartographie DAF/DSI, these par compte | liste qualifiee, pas une liste d'e-mails |
| **Outbound DAF P2** | sequence nominative : le DAF d'abord, jamais la DRH | 3-5 conversations qualifiees |
| **Demonstration P3** | demo sur LEURS donnees, pas sur une base de demo | revue technique avec le DSI |
| **Pilote payant P4** | 12 semaines, une entite, un site, 150-400 salaries, 8-15 k EUR | contrat de pilote, criteres de succes ecrits |
| **Reference P5** | resultats chiffres, etude de cas, ouverture du groupe | 1 reference nommable |

## Pilier B — Self-serve (canal secondaire delimite)

**Capter les leads cold et warm arrives par recherche organique.**

Le self-serve n'est pas la strategie : c'est un canal secondaire. Il conserve le SEO d'interception, les annuaires open source et l'essai 14 jours pour une PME qui arrive par recherche organique. Il ne porte jamais la promesse destinee a un groupe.

| Element | Mecanisme | Preuve / etat |
|---|---|---|
| **Decouverte** | page publique par verticale + CTA adapte au segment | a mesurer |
| **Inscription** | POST /api/v1/trial/signup sans carte bancaire (leads cold/warm uniquement) | verifie 2026-12-02 |
| **Verification** | POST /api/v1/trial/verify provisionne le tenant | verifie 2026-12-02 |
| **Premier usage** | tableau de bord accessible avec le jeton | verifie 2026-12-02 |
| **Passage au payant** | paiement en ligne (Stripe / Chargily) | a mesurer |

## Pilier C — International par construction

**Servir plusieurs pays sans dupliquer l'effort.**

Quatre locales produit, un moteur de paie multi-pays, un paiement local et un hebergement au choix : la distribution n'a pas de frontiere technique.

| Element | Mecanisme | Preuve / etat |
|---|---|---|
| **Langue** | 4 locales produit (fr, en, tr, ar), arabe en RTL | shared/i18n/locales/ |
| **Paie** | moteur multi-pays (21 pays resolus) | moteur ; regles en pilote |
| **Paiement** | Stripe (international) + Chargily (Maghreb) | webhooks presents |
| **Hebergement** | auto-hebergement MIT (Docker, Render) ou SaaS | documente |
| **Fuseau / devise** | par tenant | present |

## La boucle

1. **Cibler** — 10 groupes nommes, DAF identifie, these en 2 phrases
2. **Approcher** — observation precise sur LEUR situation, pas un pitch
3. **Qualifier** — appel 15 min : entites, consolidation, echeance
4. **Demontrer** — demo sur leurs donnees + revue technique DSI
5. **Piloter** — 12 semaines, une entite, criteres de succes ecrits
6. **Referencer** — resultats chiffres -> ouverture du groupe

## Indicateurs (mesures, jamais saisis)

| Indicateur | Source | Frequence |
|---|---|---|
| Comptes cibles nommes | CRM, owner_id renseigne | mensuelle |
| Conversations DAF qualifiees | CRM | mensuelle |
| Revues techniques DSI | CRM | mensuelle |
| Pilotes payants signes | contrat | mensuelle |
| Prerequis P0 verts | SUIVI.md (distribution-status.py) | hebdomadaire |
| Essais crees (canal secondaire) | table trial_provisionings (statut provisioned) | hebdomadaire |
| Portee par canal | UTM (CONVENTION_UTM.md) | mensuelle |

## Canaux — Cycle entreprise (strategie de reference)

| Canal | Cible | Statut | Owner |
|---|---|---|---|
| Outbound DAF nominatif | DAF | bloque | Humain |
| Dossier de securite (60 questions) | RSSI | a faire | Humain |
| Revue technique DSI | DSI | bloque | Humain |
| Pilote payant 12 semaines | DAF | bloque | Humain |
| Etude de cas chiffree | Groupe | a faire | Humain |

## Canaux — Referencement organique (canal secondaire)

| Canal | Cible | Statut | Owner |
|---|---|---|---|
| Pages produit par verticale | Vitrine | a faire | Oui |
| Comparatifs 'vs' | Vitrine | a faire | Oui |
| Pages alternatives | Vitrine | a faire | Oui |
| Blog vitrine | Vitrine | a faire | Oui |

## Canaux — Annuaires open source (canal secondaire)

| Canal | Cible | Statut | Owner |
|---|---|---|---|
| GitHub (topics, social preview) | GitHub | a faire | Oui |
| AlternativeTo | AlternativeTo | a faire | Oui |
| OpenAlternative | OpenAlternative | a faire | Oui |
| LibHunt | LibHunt | a faire | Oui |
| awesome-selfhosted | GitHub | a faire | Oui |
| selfh.st | selfh.st | a faire | Oui |
| StackShare | StackShare | a faire | Oui |
| SaaSHub | SaaSHub | a faire | Oui |

## Canaux — Places de marche & avis B2B (canal secondaire)

| Canal | Cible | Statut | Owner |
|---|---|---|---|
| Product Hunt | Product Hunt | a faire | Humain |
| Capterra | Capterra | a faire | Humain |
| GetApp | GetApp | a faire | Humain |
| G2 | G2 | a faire | Humain |
| Crunchbase | Crunchbase | a faire | Humain |

## Canaux — Video & social (canal secondaire)

| Canal | Cible | Statut | Owner |
|---|---|---|---|
| YouTube (films piliers + verticales) | YouTube | a faire | Oui |
| LinkedIn (publications + films) | LinkedIn | a faire | Oui |
| TikTok / Reels / Shorts (9:16) | TikTok | a faire | Oui |
| X / Twitter (threads) | X | a faire | Oui |

## Automations

| Automation | Declencheur | Sortie | Etat |
|---|---|---|---|
| Publication des pages produit | merge sur main (docs/marketing/**) | pages publiees sous /marketing/ | actif |
| Generation des prompts video | build_marketing.py | prompts IA en bas de chaque page de script | actif |
| Suivi de production video | statuts-tournage.json | calendrier + CSV de tournage | actif |
| Capture des essais (canal secondaire) | POST /api/v1/trial/signup | tenant + essai 14 jours | verifie 2026-12-02 |
