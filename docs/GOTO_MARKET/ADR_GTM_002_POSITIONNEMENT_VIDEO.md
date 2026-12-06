# ADR-GTM-002 — Le positionnement vidéo se range derrière la stratégie de distribution

> **Statut :** Accepté (2026-12-05)
> **Arbitre :** le conflit entre `docs/marketing/POSITIONNEMENT_VIDEO.md` v9
> (2026-11-28) et `docs/GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md`
> (2026-12-01, #10067)
> **Décision de référence :** `ADR_GTM_001_STRATEGIE_UNIQUE.md` et
> `docs/GOTO_MARKET/REPOSITIONNEMENT_2026.md` v2 (2026-11-28, #10024)
> **Corrige :** `docs/marketing/POSITIONNEMENT_VIDEO.md` → v10

## Contexte

Deux documents du dépôt fixent la cible commerciale, et ils ne disent pas la
même chose.

| | `POSITIONNEMENT_VIDEO.md` v9 (2026-11-28) | `ADR_GTM_001` (2026-12-01) |
|---|---|---|
| Cible commerciale | Trois publics à égalité : entreprises clientes, grand public, Afrique francophone | **Un** segment de référence : groupe multi-entités 500-5 000 salariés |
| Entrée | Plan **Free 0 €** et **Pilot 29 €/mois** présentés comme « porte d'entrée TPE » | **Pilote payant 12 semaines**, entrée par le DAF |
| Ticket | Non tranché ; le Free et le 29 € sont mis en avant | 30-80 k€/an |
| Self-serve | Public A au même rang que les autres | **Canal secondaire explicitement délimité** |
| Grand public | « Deuxième pilier » | Absent de la stratégie de distribution |

Le problème n'est pas que la v9 soit fausse sur le produit : le dépôt sert
réellement un portail public, huit verticales et vingt-et-un pays de règles de
paie. Le problème est qu'elle **transforme une capacité produit en priorité
commerciale**. Un catalogue n'est pas une stratégie de distribution.

La conséquence est mesurable et déjà constatée : sur les 38 scripts de
`docs/marketing/scripts-video.json` en v8, **13 appelaient à l'essai gratuit de
14 jours**, dont VID-01, VID-02 et VID-04 — les trois films destinés au DAF et
au DSI. C'est exactement l'aiguillage que l'ADR-GTM-001 interdit.

## Décision

**L'ADR-GTM-001 gagne. Il est postérieur de trois jours, il porte le statut
« Accepté », et il est le seul des deux à nommer un segment avec une
arithmétique de vente et un chemin de construction produit.**

`POSITIONNEMENT_VIDEO.md` passe en **v10** et se range dessous. Il conserve son
apport propre — la couverture du catalogue — mais il ne fixe plus la cible
commerciale.

### Ce que la v9 avait raison de dire, et qui est conservé

La v9 a corrigé une erreur réelle de la v8 : réduire Leopardo à un seul segment
amputait le produit de ce qu'il sait faire. Ce constat reste vrai et la v10 le
garde.

- **Le catalogue couvre trois publics.** C'est un fait produit, pas une
  priorité commerciale.
- **Le grand public existe** : portail public, huit verticales, réservation
  sans compte, app `leopardo_public`. Il ne paie pas — il utilise, et il sert
  d'argument de vente au professionnel.
- **L'Afrique francophone est un pilier produit** : zones XOF/XAF modélisées,
  pointage hors-ligne, français natif.
- **La règle « un film = un public = une promesse »** reste la bonne règle
  d'écriture.

### Ce que la v9 avait tort de dire, et qui est corrigé

1. **Trois publics à égalité → un segment de référence, deux publics de
   catalogue.** Le segment qui porte le chiffre d'affaires est le groupe
   multi-entités. Les deux autres existent dans le catalogue et dans le canal
   secondaire ; ils ne pilotent ni le plan de distribution ni le CTA principal.
2. **Free 0 € et Pilot 29 € comme « porte d'entrée » → produits du canal
   secondaire.** Ils restent vendables à une TPE qui arrive par recherche
   organique. Ils ne sont **jamais** la proposition faite à un groupe, et
   jamais le CTA d'un film classé `entreprise`.
3. **Le grand public comme « deuxième pilier » → surface d'acquisition
   organique.** Il n'a pas de stratégie de distribution propre : il alimente la
   découverte et la crédibilité.
4. **Aucune hiérarchie de CTA → une hiérarchie explicite.** Le pilote payant
   est le CTA de tout contenu destiné à la cible entreprise ; l'essai 14 jours
   est réservé aux leads `cold` et `warm` du canal secondaire.

### L'arbitrage du mot « tenants »

La v9 laissait ce point ouvert et demandait un arbitrage. Il est tranché ici.

**« Tenants » = les entreprises clientes hébergées sur la plateforme**
(lecture 2, multi-tenant). Ce n'est pas un public : c'est le mot d'architecture
qui désigne le client. La gestion locative (lecture 1) n'est pas un public non
plus — c'est une **verticale** du catalogue, au même titre que la restauration
ou la pharmacie.

Conséquence pratique, inchangée : **aucun film ne prononce le mot « tenant » à
l'écran.** Les scripts disent « votre entreprise », « vos sociétés », « vos
biens », « vos locataires » selon le contexte.

## Conséquences sur les scripts vidéo

| Règle | Application |
|---|---|
| Champ `segment` obligatoire | `entreprise` ou `self-serve`, sur les 38 scripts. Absent = le build échoue. |
| CTA d'essai interdit sur `entreprise` | Le générateur refuse de produire la page. C'était affirmé par `docs/DISTRIBUTION/README.md` et **non implémenté** avant cet ADR. |
| CTA de pilote obligatoire sur `entreprise` | Tout script `entreprise` nomme le pilote de 12 semaines. |
| Free / Pilot 29 € | Nommables uniquement sur un script `self-serve`. |
| Grand public | Films `self-serve` de notoriété ; jamais de vente d'abonnement au particulier. |
| Chiffres | Aucun chiffre sans ligne datée dans `METRIQUES_VITRINE.md`. |

Répartition retenue sur les 38 scripts : **30 `entreprise`, 8 `self-serve`**
(les formats courts 9:16 VID-26 à VID-32, qui visent un gérant d'un seul
établissement, plus VID-21).

## Documents qui dépendent de cette décision

| Document | Ce qu'il faut y corriger |
|---|---|
| `docs/marketing/POSITIONNEMENT_VIDEO.md` | Passé en v10 : §0, §1.2, §6.1, §6.3, §9, §10. |
| `docs/REFERENTIEL_PRODUIT/MESSAGE.md` | La ligne de cible « PME terrain » (5 à 250 salariés) contredisait l'ADR-GTM-001. Corrigée : segment de référence + canal secondaire. |
| `docs/marketing/build_marketing.py` | Ajout de `validate_scripts()` et de `--self-test` : la règle de segment devient exécutable, plus seulement écrite. |
| `docs/DISTRIBUTION/README.md` | L'affirmation « le générateur refuse » devient vraie. Aucune modification de texte nécessaire. |
| `docs/marketing/i18n/content-{en,tr,ar}.json` | Traductions des scripts retirées en v9 (elles décrivaient les anciens textes). Statut déclaré dans `_meta.translation_status`. |

## Alternatives écartées

| Option | Pourquoi écartée |
|---|---|
| **Garder la v9 et révoquer l'ADR-GTM-001** | L'ADR-GTM-001 est plus récent, porte le statut « Accepté », et s'appuie sur une arithmétique de vente documentée. Revenir dessus sans donnée nouvelle serait un aller-retour. |
| **Fusionner les deux en « trois segments égaux »** | C'est la v9, et c'est précisément ce qui a produit 13 CTA d'essai sur des films de DAF. Une équipe de cette taille ne peut pas outiller trois cycles de vente. |
| **Supprimer le catalogue grand public du discours** | Le portail public et les huit verticales existent et servent d'argument de vente. Les effacer appauvrirait le produit sans rien gagner. |
| **Trancher plus tard, une fois les prérequis P0 livrés** | Trancher ne coûte rien et débloque l'alignement de six documents. Attendre laisse deux stratégies actives pendant quatre à cinq mois. |

## Suivi

- [x] `POSITIONNEMENT_VIDEO.md` passé en v10, aligné sur cet ADR.
- [x] `MESSAGE.md` : cible corrigée.
- [x] `build_marketing.py` : `validate_scripts()` + `--self-test`.
- [x] Champ `segment` sur les 38 scripts (fait en v9).
- [ ] Retraduire les 38 scripts en EN/TR/AR depuis la v9.
- [ ] Livrer SAML, multi-entités, audit immuable (prérequis bloquants de l'ADR-GTM-001).
