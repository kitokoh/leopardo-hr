import type { Metadata } from 'next';
import { getVerticalCopy } from '../../copy/surfaces-copy';
import { surfaceIconAssets, surfaceUrl, type SurfaceIdentity } from '../../kernel';

const OG_LOCALES: Readonly<Record<string, string>> = {
  fr: 'fr_FR',
  en: 'en_US',
  tr: 'tr_TR',
  ar: 'ar_AR',
};

/**
 * Construit les métadonnées SEO & sociales d'une page de vitrine verticale
 * dans la langue du visiteur, ancrées sur son domaine canonique et son visuel
 * Open Graph dédié.
 */
export function buildSurfacePageMetadata(
  identity: SurfaceIdentity,
  options: {
    locale?: string | null;
    title?: string;
    description?: string;
    path?: string;
    indexable?: boolean;
  } = {},
): Metadata {
  const locale = options.locale ?? 'fr';
  const copy = getVerticalCopy(identity.vertical, locale);
  const title = options.title ?? copy.displayName;
  const description = options.description ?? copy.seoDescription;
  const canonical = surfaceUrl(identity, options.path ?? '');
  const indexable = options.indexable ?? true;

  return {
    title,
    description,
    keywords: [...copy.keywords],
    alternates: { canonical },
    robots: indexable ? { index: true, follow: true } : { index: false, follow: false },
    openGraph: {
      title,
      description,
      type: 'website',
      siteName: copy.displayName,
      locale: OG_LOCALES[locale] ?? 'fr_FR',
      url: canonical,
      images: [
        {
          url: identity.ogImagePath,
          width: 1200,
          height: 630,
          alt: `${copy.displayName} — ${copy.tagline}`,
        },
      ],
    },
    twitter: {
      card: 'summary_large_image',
      title,
      description,
      images: [identity.ogImagePath],
    },
  };
}

/**
 * Construit les métadonnées de layout d'une vitrine (icône SVG, manifeste PWA,
 * titre app iOS) afin que chaque verticale porte sa propre identité dans
 * l'onglet du navigateur et à l'installation.
 */
export function buildSurfaceLayoutMetadata(
  identity: SurfaceIdentity,
  locale?: string | null,
): Metadata {
  const copy = getVerticalCopy(identity.vertical, locale);

  return {
    manifest: `${identity.basePath}/manifest.webmanifest`,
    icons: {
      icon: [{ url: identity.iconPath, type: 'image/svg+xml' }],
      // iOS ignore le SVG : sans cette ligne, « Ajouter à l'écran d'accueil »
      // depuis une vitrine posait l'icône du produit RH. L'icône vient du
      // dossier de la verticale, jamais de la racine partagée.
      apple: [{ url: surfaceIconAssets(identity).appleTouch, type: 'image/png' }],
    },
    appleWebApp: {
      capable: true,
      statusBarStyle: 'black-translucent',
      title: copy.shortName,
    },
    openGraph: {
      siteName: copy.displayName,
      images: [
        {
          url: identity.ogImagePath,
          width: 1200,
          height: 630,
          alt: `${copy.displayName} — ${copy.tagline}`,
        },
      ],
    },
    twitter: {
      card: 'summary_large_image',
      images: [identity.ogImagePath],
    },
  };
}
