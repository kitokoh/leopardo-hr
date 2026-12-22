# Identités de marque pour les contenus marketing

Ce guide évite de confondre les vitrines grand public avec la suite professionnelle. Les identités web sont définies dans `front/web/src/modules/public-surfaces/kernel/domain/surface-identity.ts`, leur diffusion dans `brand-line.ts`, les noms localisés dans `copy/brand-line-copy.ts`, et les icônes installables sous `front/web/public/surfaces/`.

## Règle de marque

- **Leopardo** reste la marque de la plateforme et des espaces professionnels.
- **Leopardo Découvrir** reste le portail grand public tout-en-un prévu pour comparer son expérience marketing aux vitrines spécialisées.
- Les vitrines spécialisées ont leur propre nom, palette, typographie, icône, visuel Open Graph et ressources PWA. Elles ne prennent pas le logo Leopardo dans une capture publique.
- Les hôtes listés ci-dessous sont encore des sous-domaines `leopardo.app` en statut `target`. Ils ne constituent donc pas des domaines indépendants déjà détenus. Ne pas les présenter comme actifs, créer de QR code ni publier de CTA avant décision, réservation du domaine, configuration DNS et validation de la publication.
- Les marques et domaines n'ont pas fait l'objet d'une validation juridique ou d'une vérification de disponibilité. Les noms restent des choix produit; faire les recherches de marque et de domaine dans les territoires de lancement avant publication.

## Registre des vitrines grand public

| Identité publique | Verticale | Hôte technique cible (non final, non réservé) | Ressources officielles |
|---|---|---|---|
| Zeat | Restaurant | `restaurants.leopardo.app` | `public/surfaces/restaurant/` |
| Tijaroq | Commerce de détail | `marche.leopardo.app` | `public/surfaces/retail/` |
| Rouvana | Hébergement | `sejours.leopardo.app` | `public/surfaces/hospitality/` |
| Daryli | Fournisseurs et négoce | `entreprises.leopardo.app` | `public/surfaces/trade/` |
| Gvoyage | Voyage | `voyages.leopardo.app` | `public/surfaces/travel/` |
| Pharmax | Pharmacie | `pharmax.leopardo.app` | `public/surfaces/pharmacy/` |
| Rimaya | Mobilité avec chauffeur | `mobilite.leopardo.app` | `public/surfaces/vtc/` |
| Khedma | Emploi | `carrieres.leopardo.app` | `public/surfaces/careers/` |

Le portail **Leopardo Découvrir** agrège ces verticales pour le test tout-en-un. Il ne remplace pas les vitrines spécialisées. Il existe aussi huit applications Flutter distinctes, avec leurs noms publics propres : Zeat (`leopardo_restaurant_app`), Tijaroq (`leopardo_retail_app`), Rouvana (`leopardo_hospitality_app`), Daryli (`leopardo_trade_app`), Gvoyage (`leopardo_travel_app`), Pharmax (`leopardo_pharmacy_app`), Rimaya (`leopardo_mobility_app`) et Khedma (`leopardo_careers_app`). `leopardo_public` demeure l'application tout-en-un de comparaison.

Les huit apps affichent déjà le nom de marque dans les manifests Android et iOS et ont des icônes de lancement distinctes. Leurs identifiants techniques restent toutefois dans l’espace `com.leopardo.*`. Avant distribution indépendante, vérifier si ces identifiants ont déjà été publiés; s’ils le sont, ils ne pourront pas être remplacés pour les mises à jour. Sinon, choisir des identifiants sous un domaine effectivement contrôlé, puis configurer les projets Firebase et les profils de signature propres aux stores. Ces comptes et identifiants de distribution ne sont pas présents dans le dépôt.

## Ce que couvrent les scripts vidéo actuels

Les scripts `VID-05`, `VID-06`, `VID-07`, `VID-08`, `VID-12`, `VID-25`, `VID-26`, `VID-27`, `VID-28` et `VID-32` présentent des modules professionnels Leopardo (restaurant, agence de voyage, pharmacie, hôtellerie, VTC ou négoce). Ils restent des films B2B. Leur champ `brand_identity` dans `scripts-video.json` indique la marque grand public à employer **uniquement si une capture ou un parcours public de cette verticale apparaît**; il n'en fait pas une publicité B2C autonome.

`VID-36` présente bien une boutique publique sous **Tijaroq** et l'espace de gestion professionnel dans son propre contexte B2B. Les deux identités ne doivent pas se mélanger dans une création destinée au public Tijaroq. Des scripts de préproduction B2C dédiés aux huit vitrines figurent maintenant dans [`CAMPAGNES_GRAND_PUBLIC.md`](CAMPAGNES_GRAND_PUBLIC.md). Ils ne sont ni des vidéos tournées ni des preuves de parcours actifs. Ne pas réutiliser les films B2B comme campagnes B2C; les captures, CTA et interactions exigent encore leur validation au build retenu.

## Règles de production

- Montrer seulement les parcours déjà livrés et les interfaces réellement capturées. Utiliser des données fictives; ne pas simuler une réservation, un paiement ou une candidature qui n'a pas été vérifiée de bout en bout.
- Quand une vitrine grand public apparaît, utiliser son nom et ses ressources officielles depuis le registre ci-dessus. Ne pas fabriquer de logo, de palette, de domaine actif ni de fonctionnalité.
- Les CTA des films Leopardo B2B restent ceux du script professionnel. Les campagnes grand public auront leurs propres CTA après activation des domaines et validation des parcours.
- Le kit Verinox est séparé : son brief, ses scripts turcs et ses prompts sont dans [`verinox/`](verinox/README.md). Verinox ne doit pas être présenté comme une marque de la gamme Leopardo.

## Source et génération

`docs/marketing/scripts-video.json` est la source éditoriale des scripts et prompts; `scripts-video.md` et les pages du portail sont générés par `docs/marketing/build_marketing.py`. Après une modification du JSON ou des traductions, régénérer le portail avec `py docs/marketing/build_marketing.py` ou `python3 docs/marketing/build_marketing.py`, puis contrôler les scripts et les quatre locales. Ne pas éditer à la main les sorties générées.
