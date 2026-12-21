import localFont from 'next/font/local';

/**
 * Polices des vitrines grand public — une famille par `typographyStyle`.
 *
 * ## Le défaut que ce fichier ferme (#10274)
 *
 * `SurfaceIdentity.typographyStyle` existait depuis ADR-0034 (`editorial` |
 * `geometric` | `modern`), était validé par `assertSurfaceIdentity`, et était
 * déclaré sur les 8 vitrines. **Aucun fichier ne le consommait** : le rendu
 * réel était Inter partout, y compris sur les vitrines grand public. Une
 * identité typographique déclarée et jamais appliquée est un token qui ment —
 * exactement le défaut corrigé par ADR-0038 sur `--font-jetbrains-mono`.
 *
 * ## Pourquoi trois familles et pas une
 *
 * Le marketing a besoin de distinguer les marques : un restaurant chaleureux
 * (`editorial`) et un marché géométrique (`geometric`) ne peuvent pas rendre la
 * même fonte, sinon les deux vitrines n'ont d'identité que la couleur.
 *
 * ## Pourquoi le budget reste tenu
 *
 * Les trois familles sont **déclarées** ici mais une seule est **appliquée**
 * par surface (`surfaceFontClass`). `next/font` émet un `@font-face` par
 * famille ; le navigateur ne télécharge un fichier que si la classe qui le
 * référence est posée sur un élément. Une vitrine ne paie donc qu'une famille
 * (~30-70 kB WOFF2 latin), pas trois — le budget de 150 kB d'ADR-0038 §5 est
 * respecté par surface. Les fichiers et leurs licences OFL sont versionnés
 * sous `src/assets/fonts`, sans dépendance réseau à la compilation.
 *
 * ## Ce que ce fichier n'est pas
 *
 * Ce n'est pas la typographie du produit. L'espace authentifié (`(dashboard)`)
 * et la vitrine B2B gardent Inter (`src/lib/fonts.ts`) : la doctrine
 * typographique du produit ne change pas, seule la gamme grand public gagne des
 * identités distinctes.
 */

/** `editorial` — registre chaleureux, à empattements (restauration, hôtellerie). */
export const editorialFont = localFont({
  src: '../assets/fonts/Fraunces-Latin-Variable.woff2',
  weight: '100 900',
  style: 'normal',
  variable: '--font-surface-editorial',
  display: 'swap',
  fallback: ['Georgia', 'Times New Roman', 'serif'],
});

/** `geometric` — registre géométrique, sans empattements (marché, voyage, mobilité). */
export const geometricFont = localFont({
  src: '../assets/fonts/SpaceGrotesk-Latin-Variable.woff2',
  weight: '300 700',
  style: 'normal',
  variable: '--font-surface-geometric',
  display: 'swap',
  fallback: ['Aptos', 'Segoe UI Variable', 'system-ui', 'sans-serif'],
});

/** `modern` — registre contemporain, sans empattements (B2B, pharmacie, emploi). */
export const modernFont = localFont({
  src: '../assets/fonts/Manrope-Latin-Variable.woff2',
  weight: '200 800',
  style: 'normal',
  variable: '--font-surface-modern',
  display: 'swap',
  fallback: ['Aptos', 'Segoe UI Variable', 'system-ui', 'sans-serif'],
});

/**
 * Classe à poser sur le conteneur d'une surface pour activer sa famille.
 *
 * Le type est volontairement `string` et non `SurfaceTypographyStyle` : ce
 * fichier est un adaptateur Next, il ne doit pas importer le domaine (la règle
 * de couche d'ADR-0035 §Décision 1 interdit l'inverse, pas ce sens). Le
 * domaine reste la source de vérité des styles ; ce module ne fait que les
 * servir.
 */
export function surfaceFontClass(style: string): string {
  switch (style) {
    case 'editorial':
      return editorialFont.variable;
    case 'geometric':
      return geometricFont.variable;
    case 'modern':
      return modernFont.variable;
    default:
      // Fail-closed : un style inconnu ne doit pas hériter silencieusement de
      // la fonte du produit. `assertSurfaceIdentity` refuse déjà un style hors
      // registre ; ce repli couvre un appel direct hors registre.
      return modernFont.variable;
  }
}

/** Variable CSS portée par chaque style — consommée par `globals.css`. */
export const SURFACE_FONT_VARIABLES: Readonly<Record<string, string>> = {
  editorial: '--font-surface-editorial',
  geometric: '--font-surface-geometric',
  modern: '--font-surface-modern',
};
