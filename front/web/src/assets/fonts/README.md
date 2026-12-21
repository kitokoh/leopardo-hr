# Polices locales des frontends web

Ces fichiers sont les variantes WOFF2 variables latines utilisées par les pages. Elles sont servies par `next/font/local`; aucun build ni navigateur n'a besoin d'accéder à Google Fonts.

| Police | Révision amont | Graisse | Licence |
| --- | --- | --- | --- |
| Fraunces | v40 | 100–900; axes SOFT et WONK inclus | [OFL-Fraunces.txt](OFL-Fraunces.txt) |
| Manrope | v23 | 200–800 | [OFL-Manrope.txt](OFL-Manrope.txt) |
| Space Grotesk | v22 | 300–700 | [OFL-SpaceGrotesk.txt](OFL-SpaceGrotesk.txt) |
| Inter | v21 | 100–900 | [OFL-Inter.txt](OFL-Inter.txt) |

Les fichiers Inter et sa licence sont aussi copiés dans `front/dashboard/src/assets/fonts` pour garder ce frontend indépendant. Toute mise à jour d'une police doit remplacer le WOFF2 et conserver la licence OFL correspondante.
