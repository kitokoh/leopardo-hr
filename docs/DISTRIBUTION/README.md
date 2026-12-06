# Distribution — espace de définition et de pilotage

> **⚠️ Nom trompeur — à lire avant d'ouvrir ce dossier.**
> Ce dossier ne contient **pas** la distribution technique du produit (packaging,
> images conteneur, publication de releases, auto-hébergement). Pour cela, voir
> [`docs/QUICKSTART.md`](../QUICKSTART.md), `api/Dockerfile.prod`,
> `docker-compose.yml` et `.github/workflows/release.yml`.
> Ce dossier est un **espace go-to-market** : plan de mise sur le marché, suivi,
> référencement, briefs vidéo. Le renommage en `docs/GOTO_MARKET/` a été
> volontairement écarté (audit 2026-12-04) : `distribution-status.py` est
> référencé par `guards-fast.yml` et une vingtaine de liens internes, pour un
> gain purement cosmétique. Cet encart traite le problème réel — le nom.

> **Qui utilise cet espace** : « Oui » et « Humain » — les deux personnes qui définissent et
> pilotent la mise sur le marché du produit.
>
> **Ce que cet espace est** : le poste de pilotage de la distribution. On y **décide**, on y
> **produit** (briefs vidéo, textes de référencement) et on y **suit** l'état de chaque action.
>
> **Ce que cet espace n'est pas** : une deuxième source de vérité business. Le positionnement,
> le pitch canonique, les canaux et les conventions UTM vivent dans `docs/GOTO_MARKET/` et
> `docs/REFERENTIEL_PRODUIT/`. Cet espace **y renvoie**, il ne recopie pas.

## Règle de vérité

Une action n'est `publié` que si elle porte une **URL** dans `SUIVI.md`. Sans URL, elle est au
mieux `fait` (produite, pas diffusée). Cette règle existe parce qu'un tableau d'avancement qui
accepte « publié » sans preuve devient une déclaration d'intention déguisée en fait.

## Tableau de bord

Les compteurs sont **mesurés** par `scripts/distribution-status.py`, pas saisis à la main :

```bash
python3 docs/DISTRIBUTION/scripts/distribution-status.py
python3 docs/DISTRIBUTION/scripts/distribution-status.py --check   # garde CI : sort en 1 si incohérence
```

Il lit `SUIVI.md` et affiche le nombre d'actions **par volet** (entreprise / self-serve), par
statut et par catégorie, l'avancement des **prérequis bloquants P0**, et les résultats déclarés.
Il signale les incohérences : une action `publié` sans URL, une action `publié` sans date, une
URL qui n'est pas http(s), une action `bloqué` sans preuve, un statut hors vocabulaire, un brief
vidéo référencé mais absent.

## Structure

| Chemin | Rôle |
|---|---|
| `PLAN_DISTRIBUTION.md` | **stratégie de référence** : objectifs, prérequis bloquants, séquence entreprise P0-P5 (ciblage des 10 comptes, séquence outbound DAF), verticales, canal secondaire |
| `PLAN_DISTRIBUTION_VITRINES_GRAND_PUBLIC.md` | stratégie de distribution double-face des **8 vitrines grand public** (`*.leopardo.app`) et des 9 apps mobiles publiques — inclut en annexe les 9 scripts vidéo `SURF-00` à `SURF-08` |
| `SUIVI.md` | **registre d'état unique** — deux volets (entreprise / self-serve), colonnes fait / à faire / publié / bloqué / abandonné, plus la section Résultats |
| `SECURITE/PLAN_DOSSIER.md` | plan de constitution du dossier de sécurité (60 questions), avec les écarts connus |
| `SECURITE/DOSSIER_SECURITE.md` | **dossier de sécurité v0.1** — sections 1 à 3 rédigées (hébergement, chiffrement, authentification), avec preuves et écarts datés |
| `SECURITE/PREREQUIS_P0.md` | **brief technique des 4 prérequis P0** — SAML 2.0, multi-entités, audit immuable, SCIM 2.0 : conception, tables, endpoints, tests, estimation |
| `VIDEOS/` | briefs vidéo générés par catégorie × objet × cible × **segment** |
| `VIDEOS/INDEX.md` | index des briefs avec leur état |
| `REFERENCEMENT/` | textes prêts à coller + plateformes où inscrire la solution |
| `REFERENCEMENT/TEXTES.md` | textes **par segment** : §1 entreprise, §2 self-serve |
| `REFERENCEMENT/PLATEFORMES.md` | liste des plateformes avec fait / à faire / publié |
| `scripts/` | générateurs et contrôles (aucune dépendance externe) |

## Deux volets, une seule stratégie

Depuis l'ADR-GTM-001 (2026-12-01), la stratégie de référence est le **cycle entreprise** :
un groupe multi-entités de 500 à 5 000 salariés, entrée par le DAF, produit d'appel = **pilote
payant de 12 semaines**. Le **self-serve** (annuaires, essai 14 jours, Product Hunt) est un
canal secondaire délimité, qui sert les leads `cold` et `warm` arrivés par recherche organique.

Conséquence pratique, et c'est là que les erreurs se produisaient :

- **une surface destinée à la cible entreprise ne promet jamais l'essai 14 jours** — elle
  promet le pilote payant (`PLAN_DISTRIBUTION.md` §6.5) ;
- **un lead `hot` (score ≥ 70) ne reçoit jamais l'essai** — il reçoit le pilote ;
- **les briefs vidéo portent leur segment** : les verticales sont en `entreprise`, les
  briefs de notoriété en `self-serve`. Le générateur refuse de produire un CTA d'essai sur
  un brief entreprise (autotest : `--self-test`).

## Contraintes non négociables

Tout contenu produit ici respecte les référentiels du dépôt :

- **pitch et promesses interdites** : `docs/REFERENTIEL_PRODUIT/MESSAGE.md` ;
- **aucun chiffre public sans date de mesure** : `docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md` ;
- **UTM conformes** : `docs/GOTO_MARKET/CONVENTION_UTM.md` ;
- **aucun contenu inventé** : pas de client, pas de témoignage, pas de métrique qui n'existe
  pas. Un brief est un **gabarit à remplir**, jamais une affirmation.

## Articulation avec `docs/GOTO_MARKET/`

| Question | Où aller |
|---|---|
| Quel est le pitch ? Quelles promesses sont interdites ? | `docs/REFERENTIEL_PRODUIT/MESSAGE.md` |
| Quels canaux existent, avec quels UTM ? | `docs/GOTO_MARKET/REGISTRE_CANAUX.md` |
| Quel kit pour soumettre sur une plateforme ? | `docs/GOTO_MARKET/platform-submissions/` |
| **Qu'est-ce qui est fait, à faire, publié ?** | **`SUIVI.md` (ici)** |
| **Quel compte cibler, et pourquoi ?** | **`PLAN_DISTRIBUTION.md` §3 (P1) (ici)** |
| **Quel message envoyer au DAF ?** | **`PLAN_DISTRIBUTION.md` §3 (P2) (ici)** |
| **Que répondre à un RSSI ?** | **`SECURITE/DOSSIER_SECURITE.md` (ici)** — sections 1-3 ; plan : `SECURITE/PLAN_DOSSIER.md` |
| **Que construire pour ouvrir la prospection ?** | **`SECURITE/PREREQUIS_P0.md` (ici)** |
| **Quel brief vidéo pour telle cible ?** | **`VIDEOS/` (ici)** |
| **Où inscrire la solution pour le SEO ?** | **`REFERENCEMENT/PLATEFORMES.md` (ici)** |
