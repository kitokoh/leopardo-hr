# Gamme de marques grand public

> **Statut** : registre de référence — ADR-0040 §4, issue #10276.
> **Source de vérité machine** : `front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts`.
> **Garde** : `dev-hub/tools/check-brand-line.py` (CI `guards-fast`).

---

## Pourquoi une gamme, et pas une marque

Le marketing a besoin de deux choses à la fois :

1. **des marques spécialisées** — une identité personnelle par problème bien
   défini, pour parler à une audience précise ;
2. **une marque tout-en-un** — la solution qui résout presque tout, pour servir
   d'**étalon de mesure**.

Distribuées sous des **noms et des domaines différents**, elles permettent de
mesurer « par où passe le marketing » : chaque marque est un canal observable,
pas une variante de la même marque. Sans cette séparation, toutes les campagnes
se noient dans un agrégat et l'on ne sait jamais quel message convertit.

---

## La gamme

| Marque | Domaine | Rôle | Audience | Verticale | Problème résolu | `utm_source` |
|---|---|---|---|---|---|---|
| **Leopardo Découvrir** | `decouvrir.leopardo.app` | tout-en-un | grand public | — (toutes) | Trouver un professionnel, un service ou une offre sans savoir à quelle verticale il appartient | `leopardo-decouvrir` |
| **Leopardo Restaurants** | `restaurants.leopardo.app` | spécialisée | grand public | restaurant | Trouver une table, consulter la carte et réserver en deux gestes | `leopardo-restaurants` |
| **Leopardo Marché** | `marche.leopardo.app` | spécialisée | grand public | retail | Voir le catalogue des boutiques près de chez soi et commander | `leopardo-marche` |
| **Leopardo Séjours** | `sejours.leopardo.app` | spécialisée | grand public | hospitality | Trouver une disponibilité et réserver un hébergement en direct | `leopardo-sejours` |
| **Leopardo Entreprises** | `entreprises.leopardo.app` | spécialisée | professionnel | trade | Identifier des fournisseurs et négociants vérifiés et demander un devis | `leopardo-entreprises` |
| **Leopardo Billets** | `billets.leopardo.app` | spécialisée | grand public | travel | Comparer des trajets datés et réserver une place | `leopardo-billets` |
| **Leopardo Pharmacies** | `pharmacies.leopardo.app` | spécialisée | grand public | pharmacy | Trouver une officine, ses horaires et sa garde | `leopardo-pharmacies` |
| **Leopardo Mobilité** | `mobilite.leopardo.app` | spécialisée | grand public | vtc | Comparer des opérateurs et obtenir un chauffeur maintenant | `leopardo-mobilite` |
| **Leopardo Emploi** | `emploi.leopardo.app` | spécialisée | grand public | careers | Trouver les offres des entreprises qui recrutent et postuler | `leopardo-emploi` |

---

## Règles d'attribution

Chaque marque porte un identifiant de source **stable et unique** :

- `utm_source` = `attribution.source` de la marque ;
- `utm_medium` = `attribution.medium` (`referral` pour une marque spécialisée,
  `portal` pour la marque tout-en-un) ;
- `utm_campaign` = `attribution.campaign` (`gamme-grand-public`).

**L'identifiant ne change jamais après publication.** Le changer efface
l'historique de mesure de la marque — c'est un invariant vérifié par la garde
(unicité) et par le commentaire du type `BrandLineAttribution`.

### Ce que la mesure doit répondre

| Question | Comparaison |
|---|---|
| Quelle marque spécialisée convertit le mieux ? | `utm_source` par marque, même `utm_campaign` |
| La marque tout-en-un convertit-elle mieux qu'une spécialisée ? | `leopardo-decouvrir` vs chaque `leopardo-*` |
| Quel message (problème) parle le plus ? | `problem` de chaque marque, croisé au taux de conversion |

---

## Invariants (vérifiés en CI)

`check-brand-line.py` échoue si :

1. la gamme ne contient pas **exactement une** marque tout-en-un ;
2. une marque n'a pas de `displayName`, de `domain` ou d'`attribution.source` ;
3. deux marques partagent une `attribution.source` (indiscernables) ;
4. une verticale du registre des vitrines n'a **aucune** marque distribuée ;
5. un domaine n'est pas déclaré dans `docs/ops/DOMAINS.md`.

---

## Ce qui reste à faire

- **Raccordement DNS** : les domaines sont `target` dans `DOMAINS.md` ; le DNS
  sera raccordé à la mise en ligne de chaque marque.
- **Vitrines manquantes** : `fuel`, `health`, `ticketing` ont un profil API mais
  aucune vitrine — hors périmètre assumé (voir `check-vertical-parity.sh`).
  Si elles entrent au périmètre, ajouter une marque ici et une vitrine.
- **Mesure** : brancher les `utm_*` sur les liens sortants de chaque marque et
  vérifier la remontée dans l'analytique.
