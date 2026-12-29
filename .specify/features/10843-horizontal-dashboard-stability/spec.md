# Feature Specification: Parcours horizontaux fiables du dashboard

**Feature Branch**: `fix/horizontal-activation`  
**Created**: 2026-12-29  
**Status**: In Progress  
**Issue**: #10843

## Problème

Plusieurs pages professionnelles lisent des listes paginées ou des réponses de rapport sans vérifier assez strictement leur forme. Une réponse API invalide peut alors ressembler à un écran vide, une lecture partielle peut être confondue avec le total, et des exports peuvent contenir des champs inutiles ou une formule interprétée par un tableur.

## User stories et critères d’acceptation

### US1 — Parcourir toutes les pages de contrats et formations (P2)

1. Les pages de contrats, de formations et de sessions lisent `current_page` et `last_page` et rendent la page suivante accessible tant qu’il en reste.
2. Une réponse dont les métadonnées de pagination sont absentes, incohérentes ou mal formées produit un état d’erreur visible, jamais une liste vide présentée comme complète.
3. Les pages chargées se fusionnent par identifiant sans doublon; les sessions API ont un ordre déterministe lorsque plusieurs dates de début sont égales.
4. Une panne au chargement d’une page suivante conserve les lignes déjà visibles et permet de réessayer.

### US2 — Compter les inscriptions aux sessions sans charger les inscrits (P2)

1. La liste des sessions renvoie `enrollments_count`, qui exclut le statut `cancelled`.
2. La collection `enrollments` n’est pas incluse dans cette liste; elle peut toujours être incluse dans les parcours qui la chargent explicitement.
3. La pagination, l’ordre stable, le compteur et l’absence de relation chargée sont couverts par un test API.

### US3 — Exporter des rapports RH localisés et sûrs (P2)

1. Les exports pris en charge produisent un CSV UTF-8 avec BOM, fins de ligne CRLF, séparateur adapté et en-têtes dans les quatre locales supportées.
2. Seuls les champs nécessaires au rapport sont projetés; les valeurs numériques restent des nombres exploitables dans un tableur.
3. Les champs textuels sont échappés contre les séparateurs, guillemets et formules de tableur.
4. Une réponse de rapport invalide ou incomplète est refusée au lieu d’être transformée en zéro ou en export vide.

### US4 — Garder le catalogue horizontal cohérent (P2)

1. La garde compare les outils activables de l’API aux deux catalogues du web et du dashboard.
2. La garde détecte les entrées manquantes, doublons, destinations absentes et flags miroirs inconnus.

## Hors périmètre

- Aucun fournisseur tiers ni environnement de production n’est sollicité.
- Aucun déploiement n’est déclenché par cette recette.
- Aucun changement de contrat de pagination n’est appliqué aux consommateurs externes non recensés.
