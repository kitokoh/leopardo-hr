# Identités de marque pour la production vidéo

Ce guide synchronise les scripts vidéo avec le registre de la gamme grand public de Leopardo. La source de vérité des identités est `front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts`; la source de vérité éditoriale des vidéos reste `scripts-video.json`.

La campagne Verinox est une production séparée de cette série Leopardo. Son brief, ses scripts turcs et ses prompts sont dans [`verinox/`](verinox/README.md). Verinox est la marque de son portail de services professionnels, tandis que Zawqa, Rihlo, Pharmax et les autres marques ci-dessous sont les vitrines grand public de Leopardo.

## Règles de production

- Leopardo est la plateforme et la marque professionnelle. Verinox est le site et le portail de services reconstruits dans sa propre mission; ne pas présenter Verinox comme le nom des applications grand public de Leopardo.
- Lorsqu'une vidéo montre une vitrine ou un parcours destiné au public, employer uniquement l'identité indiquée pour son identifiant VID et ses ressources officielles. Ne pas fabriquer de logo, de palette ou d'écran.
- Tous les domaines de cette gamme sont au statut `target`. Ne pas les afficher comme actifs, les transformer en QR codes ni les utiliser comme CTA tant que DNS et publication n'ont pas été validés. Les CTA de pilote restent ceux écrits dans le script.
- Filmer les interfaces réellement disponibles et utiliser des données fictives. Présenter explicitement comme « prévu » tout parcours qui n'est pas encore livré.
- Les scripts spécialisés parlent du besoin métier de leur verticale, puis montrent la relation entre la marque publique et l'espace professionnel Leopardo, sans laisser croire qu'il s'agit d'une application unique qui route par profil.

## Affectation des vidéos

| Vidéos | Identité public à l'écran | Domaine cible | Attribution |
|---|---|---|---|
| VID-05, VID-26 | Zawqa | `restaurants.leopardo.app` | `leopardo-restaurants` |
| VID-06 | Rihlo | `voyages.leopardo.app` | `leopardo-voyages` |
| VID-07, VID-27 | Pharmax | `pharmax.leopardo.app` | `leopardo-pharmax` |
| VID-08, VID-28 | Rouvana | `sejours.leopardo.app` | `leopardo-sejours` |
| VID-12, VID-32 | Rimaya | `mobilite.leopardo.app` | `leopardo-mobilite` |
| VID-25 | Daryli | `entreprises.leopardo.app` | `leopardo-entreprises` |
| VID-36 | Tijaroq | `marche.leopardo.app` | `leopardo-marche` |

Les autres vidéos restent des films Leopardo pour la plateforme professionnelle ou ses modules, sauf si une identité publique correspondante est ajoutée au registre officiel. Ne pas inventer une marque pour combler un module sans vitrine dédiée.

## Génération et contrôle

Les prompts complets et les prompts par tâche sont intégrés au JSON canonique afin que le portail GH les présente avec chaque script. Après modification de `scripts-video.json` ou des traductions, régénérer le portail avec `python3 docs/marketing/build_marketing.py`, puis vérifier les scripts, les quatre locales et la cohérence des marques. Les versions HTML et Markdown générées ne doivent pas être éditées à la main.
