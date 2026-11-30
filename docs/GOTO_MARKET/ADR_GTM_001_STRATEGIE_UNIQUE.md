# ADR-GTM-001 — Une seule stratégie de distribution : le cycle entreprise

> **Statut :** Accepté (2026-12-01, #10067)
> **Remplace :** le statut « stratégie active » de
> `docs/GOTO_MARKET/STRATEGIE_ACQUISITION_2026.md`
> **Décision de référence :** `docs/GOTO_MARKET/REPOSITIONNEMENT_2026.md` v2
> (2026-11-28, #10024)

## Contexte

L'audit de distribution du 2026-12-01 a constaté que **deux stratégies
commerciales incompatibles cohabitaient dans le dépôt, toutes deux marquées
« actives »** :

| | `STRATEGIE_ACQUISITION_2026.md` (2026-09-20) | `REPOSITIONNEMENT_2026.md` v2 (2026-11-28) |
|---|---|---|
| Cible | PME de terrain 5-250 salariés | Groupe multi-entités 500-5 000 salariés |
| Entrée | Self-serve, essai gratuit 14 jours | Pilote payant 12 semaines, entrée par le DAF |
| Ticket | 1,5-6 k€/an | 30-80 k€/an |
| Canaux | SEO d'interception, annuaires OSS, Product Hunt, Show HN, Reddit, groupes Facebook | Outbound nommé, dossier de sécurité, référence DSI |
| Prescripteurs | Cabinets comptables comme canal | Cabinet comptable retiré du rôle de canal |

Les deux documents vivent dans le même dossier, se citent mutuellement comme
cadre, et **aucun ne dit qu'il remplace l'autre**. Un commercial qui lit le
dépôt ne peut pas savoir quelle cible il doit travailler.

Le problème n'est pas théorique : le plan de distribution
(`docs/DISTRIBUTION/PLAN_DISTRIBUTION.md`) était construit sur la stratégie
PME — vagues V1-V5 faites d'annuaires open source, de Product Hunt et de
groupes Facebook. **Aucun de ces canaux ne produit un rendez-vous avec un
DAF**, encore moins un dossier de sécurité validé par un RSSI.

## Décision

**`REPOSITIONNEMENT_2026.md` v2 est la stratégie de référence.** Elle est la
plus récente, elle est la seule à nommer un segment avec une arithmétique de
vente, et elle est la seule à dire ce qu'il faut construire avant de vendre.

`STRATEGIE_ACQUISITION_2026.md` passe en **`superseded`**. Son contenu n'est
pas supprimé — il documente une hypothèse testée et abandonnée, ce qui a de la
valeur — mais il ne porte plus de statut actif et il renvoie explicitement à
la décision qui le remplace.

### Ce qui survit de la stratégie self-serve

Le self-serve n'est pas jeté : il devient un **canal secondaire explicitement
délimité**, pas la stratégie principale.

- **Conservé :** le SEO d'interception (« Alternative à X », « Leopardo vs
  X »), les annuaires open source, la présence GitHub. Ces canaux coûtent peu,
  produisent de la crédibilité et alimentent la découverte organique.
- **Conservé :** l'essai gratuit 14 jours **pour les leads `cold` et `warm`**
  (voir `QUALIFICATION_LEADS.md`). Il reste le bon produit d'appel pour une
  PME qui arrive par recherche organique.
- **Retiré du rôle de canal principal :** Product Hunt, Show HN, Reddit,
  groupes Facebook comme moteur de croissance. Ils restent des occasions
  ponctuelles de visibilité, pas une séquence de lancement.
- **Retiré :** le cabinet comptable comme canal de distribution. Il reste un
  prescripteur possible, pas un canal outillé.

### Ce que la décision implique

1. **Le plan de distribution est réécrit** pour le cycle entreprise
   (`docs/DISTRIBUTION/PLAN_DISTRIBUTION.md`).
2. **Les surfaces publiques ne promettent plus un essai 14 jours comme
   proposition principale** — l'essai reste disponible, mais la promesse
   affichée pour la cible entreprise est le pilote payant.
3. **La prospection ne démarre pas avant les prérequis déclarés bloquants**
   par le repositionnement : SAML, multi-entités, audit immuable. Ces trois
   éléments sont **absents du code** au 2026-12-01 (`SSOService.php` déclare
   `'saml' => false`, aucune occurrence de `scim`, aucun modèle d'entité
   juridique). Un pilote brûlé sur une revue DSI ferme le segment.

## Conséquences

**Ce qui devient plus facile**

- Un seul document porte le statut actif : plus d'ambiguïté sur la cible.
- Le plan de distribution et la stratégie parlent du même client.
- Les leads `hot` ont un parcours défini (pilote payant) au lieu d'être
  poussés vers un essai self-serve qui ne correspond pas à leur achat.

**Ce qui devient plus difficile**

- **Le self-serve perd son statut de stratégie.** Il faut accepter que la
  croissance organique ne soit plus le moteur principal — donc que les
  métriques de traction à court terme seront plus faibles.
- **La prospection est bloquée** jusqu'à ce que SAML, multi-entités et audit
  immuable soient livrés (4 à 5 mois selon le repositionnement). C'est un
  choix assumé : mieux vaut ne pas prospecter que brûler un pilote.
- **Le contenu GTM existant est partiellement obsolète** : les kits de canaux
  (`kits/`), les soumissions de plateformes (`platform-submissions/`) et les
  vagues V1-V5 ne servent plus la cible principale. Ils restent utiles au
  canal secondaire, mais ne doivent plus être présentés comme le plan.

## Alternatives écartées

| Option | Pourquoi écartée |
|---|---|
| **Garder les deux stratégies en parallèle** (self-serve + entreprise) | C'est l'état actuel, et c'est précisément le problème : une équipe de cette taille ne peut pas outiller deux cycles de vente. Le repositionnement lui-même constate que le ticket PME « ne finance pas un cycle de vente ». |
| **Garder la stratégie PME et abandonner le repositionnement** | Le repositionnement est plus récent et documente pourquoi la PME échoue (arithmétique de rétention, absence de référence). Revenir dessus sans données nouvelles serait un aller-retour. |
| **Attendre les prérequis produit avant de trancher** | Trancher ne coûte rien et débloque l'alignement des documents. Attendre laisse deux stratégies actives pendant 4 à 5 mois. |

## Suivi

- [x] `STRATEGIE_ACQUISITION_2026.md` marqué `superseded` avec renvoi.
- [x] `docs/DISTRIBUTION/PLAN_DISTRIBUTION.md` réécrit pour le cycle entreprise.
- [x] `docs/GOTO_MARKET/README.md` aligné (un seul document actif).
- [ ] Livrer SAML, multi-entités, audit immuable (prérequis bloquants).
- [ ] Constituer le dossier de sécurité (60 questions type).
- [ ] Nommer les 10 groupes cibles et démarrer l'outbound DAF.
