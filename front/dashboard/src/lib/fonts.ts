import localFont from 'next/font/local';

// Typographie du design system (REFONTE_PREMIUM_STATUT — typo Inter verrouillée).
// Le WOFF2 latin variable et sa licence OFL sont versionnés sous
// `src/assets/fonts` : aucun accès réseau n'est requis au build ou au runtime.
// La fonte expose la variable `--font-inter`
// consommée par tailwind.config.ts (`font-sans`) et `app/globals.css`.
// Fichier hors surfaces scannées par la garde PA2-I18N-014 (les noms de
// polices de repli sont des constantes techniques, pas du texte utilisateur).
export const inter = localFont({
  src: '../assets/fonts/Inter-Latin-Variable.woff2',
  weight: '100 900',
  style: 'normal',
  variable: '--font-inter',
  display: 'swap',
  fallback: ['Aptos', 'Segoe UI Variable', 'Segoe UI', 'system-ui', 'sans-serif'],
});
