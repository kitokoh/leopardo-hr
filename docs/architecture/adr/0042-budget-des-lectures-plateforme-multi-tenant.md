# ADR-0042 — Borner et mesurer les lectures plateforme multi-tenant

- **Statut :** Acceptée
- **Date :** 2026-12-24
- **Contexte :** triage transversal #10719

## Contexte

Le scan de performance a signalé cinq boucles qui consultent des schémas
tenant depuis une surface plateforme ou publique. Les tables métier ne sont
pas globales : chaque `withinTenant()` change le `search_path` PostgreSQL et
applique le scope de la société. Une requête Eloquent unique ne peut donc pas
remplacer ces lectures sans changer le modèle de stockage ou affaiblir
l'isolation.

Le nombre de lectures de tables métier doit être distingué des lectures du
registre partagé `public.companies`. Les mesures de régression ci-dessous
comptent les requêtes SQL émises pendant une vraie requête HTTP de test et
filtrent la table métier concernée. Une absence de ligne ne supprime pas la
lecture du schéma candidat.

## Décision et budget observé

| Surface | Recherche du tenant | Lectures métier attendues | Borne et arrêt | Mesure régression |
| --- | --- | --- | --- | --- |
| Partage Cabinet par jeton | Sociétés actives ordonnées par ID | Une recherche `cabinet_shares` par tenant visité | Parcours arrêté au premier jeton; registre lu par lots de 100; un miss visite tous les tenants actifs | 1 tenant miss = 1 lecture; 2 tenants miss = 2; hit dans le second = 2. Un partage de dossier lit ses documents une seule fois et dérive le compte de la collection chargée. |
| Sitemap catalogue | Jusqu'à 500 sociétés non suspendues | Une lecture publiée `catalog_products` par société | 1 000 produits maximum par société; cache partagé de 600 s | Deux sociétés sans produit = 2 lectures produit. |
| Modération Pages | Jusqu'à 200 sociétés | Une lecture `pages` par société | `per_page` plafonné à 100; requête ciblée si `company_id` est fourni | La lecture des sociétés est réutilisée; ne pas faire un lookup public par ID dans la boucle. Cette réduction est portée par #10723/#10727. |
| Offres plateforme | Jusqu'à 200 sociétés, triées par nom | Une lecture `job_postings` par société | 50 offres maximum par société, puis tranche de réponse `per_page` | Deux sociétés sans offre = 2 lectures jobs. |
| Sitemap vitrine | Sociétés parcourues par lots de 200 | Une lecture `company_showcases` par société | Vitrines publiées uniquement; cache partagé de 900 s | Une vitrine dans A et aucune dans B = 2 lectures showcase. |

Ces budgets sont volontairement linéaires en nombre de schémas consultés. Ils
ne sont pas présentés comme des benchmarks de latence. Les caches et les
limites ci-dessus réduisent les appels répétés ou le volume de lignes, mais ne
transforment pas les schémas tenant en une table partagée.

## Changements confirmés par mesure

1. Le résolveur public de partage Cabinet ne charge plus toutes les sociétés
   actives en mémoire : il les parcourt par lots de 100 et s'arrête au premier
   partage correspondant. Un jeton absent parcourt encore tous les schémas,
   car aucune identité de tenant n'est encodée dans le contrat du jeton.
2. La réponse de partage de dossier ne compte plus les documents dans une
   seconde requête : `documents_count` est calculé depuis la collection déjà
   lue pour construire le payload.
3. Les tests de sitemap Catalogue, de sitemap Showcase et de liste des offres
   mesurent une requête de table métier par société, y compris les sociétés
   sans résultat. Les tests Cabinet mesurent le miss sur un et deux tenants,
   l'arrêt au tenant correspondant et l'absence de seconde lecture des
   documents.
4. La boucle Pages avait un lookup public répété après le chargement groupé
   des identifiants. Il est traité séparément par #10723/#10727 afin de garder
   une seule modification propriétaire de ce code.

## Garde-fous

- Ne pas agréger directement des tables tenant sans préciser le schéma et
  garder un filtre d'identité de société.
- Conserver les filtres, l'ordre existant et les limites propres à chaque
  surface; ce budget n'autorise pas à changer leur sémantique.
- Garder les tests sur PostgreSQL : le changement de `search_path` et les
  identifiants homonymes entre schémas ne sont pas reproduits fidèlement par
  SQLite.
- Toute hausse du nombre de lectures par société doit être justifiée par une
  relation métier distincte ou une mesure de payload, pas seulement par le
  score statique du scan.

## Validation

Les tests concernés vivent dans les suites existantes :

- `CabinetShareAccessByTokenTest` — miss sur un/deux tenants, hit dans le
  second tenant, et nombre de lectures documentaires;
- `CatalogPublicPageSeoTest` — lecture vide sur deux catalogues;
- `ShowcasePublicApiTest` — vitrine présente dans un tenant et absente dans
  l'autre;
- `PlatformRecruitmentPortalTest` — liste vide sur deux tenants;
- `PlatformPageModerationTest` et #10727 — portée de la recherche Pages et
  réutilisation du registre de sociétés.

Le verdict PostgreSQL doit venir des jobs backend GitHub Actions de la PR sur
le SHA exact. Aucun test local Docker/PostgreSQL n'est revendiqué par cet ADR.
