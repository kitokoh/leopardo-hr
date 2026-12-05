import { getLocaleDirection, normalizeLocale, type AppLocale } from '@/lib/i18n';
import { getVerticalCopy } from '../../copy/surfaces-copy';
import {
  resolveVerticalByHost,
  surfaceIconAssets,
  type SurfaceIdentity,
  type SurfaceVertical,
} from '../../kernel';
import { surfaceRegistry } from '../../registry';

const ICON_PURPOSE_ANY = 'any';
const ICON_PURPOSE_MASKABLE = 'maskable';
const ICON_PURPOSE_ANY_MASKABLE = `${ICON_PURPOSE_ANY} ${ICON_PURPOSE_MASKABLE}`;

const SURFACE_CATEGORIES: Readonly<Record<SurfaceVertical, readonly string[]>> = {
  restaurant: ['food', 'lifestyle'],
  retail: ['shopping', 'lifestyle'],
  hospitality: ['travel', 'lifestyle'],
  trade: ['business', 'shopping'],
  travel: ['travel', 'navigation'],
  pharmacy: ['health', 'medical'],
  vtc: ['travel', 'navigation'],
  careers: ['business', 'education'],
};

/**
 * Construit le manifeste PWA propre à une vitrine verticale.
 *
 * Sur son domaine dédié (`restaurants.leopardo.app`), l'app installée démarre
 * à `/` et reste bornée à `/` (`scope: '/'`), avec son nom, son icône SVG et sa
 * couleur `theme_color` propres. Sur le portail partagé, elle reste bornée à
 * son `basePath`.
 */
export function buildSurfaceManifest(
  identity: SurfaceIdentity,
  localeInput: string | null | undefined,
  dedicatedHost = false,
) {
  const locale: AppLocale = normalizeLocale(localeInput ?? '');
  const copy = getVerticalCopy(identity.vertical, locale);
  const startUrl = dedicatedHost ? '/' : identity.basePath;
  // Icônes d'installation PROPRES à la verticale. Avant, les PNG pointaient
  // vers `/icon-192.png` et `/icon-512.png` — les icônes du produit RH : une
  // vitrine installée depuis son domaine dédié affichait donc l'identité d'une
  // autre partie du produit. Le SVG seul ne suffit pas, Android et iOS
  // privilégient le PNG à l'installation.
  const icons = surfaceIconAssets(identity);

  return {
    name: copy.displayName,
    short_name: copy.shortName,
    description: copy.seoDescription,
    lang: locale,
    dir: getLocaleDirection(locale),
    start_url: startUrl,
    scope: startUrl,
    display: 'standalone',
    orientation: 'portrait-primary',
    theme_color: identity.palette.primary,
    background_color: identity.palette.surface,
    categories: [...SURFACE_CATEGORIES[identity.vertical]],
    icons: [
      {
        src: icons.svg,
        sizes: 'any',
        type: 'image/svg+xml',
        purpose: ICON_PURPOSE_ANY_MASKABLE,
      },
      {
        src: icons.png192,
        sizes: '192x192',
        type: 'image/png',
        purpose: ICON_PURPOSE_ANY,
      },
      {
        src: icons.png512,
        sizes: '512x512',
        type: 'image/png',
        purpose: ICON_PURPOSE_ANY,
      },
      {
        src: icons.maskable192,
        sizes: '192x192',
        type: 'image/png',
        purpose: ICON_PURPOSE_MASKABLE,
      },
      {
        src: icons.maskable512,
        sizes: '512x512',
        type: 'image/png',
        purpose: ICON_PURPOSE_MASKABLE,
      },
    ],
    prefer_related_applications: false,
    related_applications: [],
  };
}

/**
 * Réponse HTTP pour les routes `/<basePath>/manifest.webmanifest`.
 */
export function surfaceManifestResponse(identity: SurfaceIdentity, request: Request): Response {
  const url = new URL(request.url);
  const langParam = url.searchParams.get('lang');
  const acceptLanguage = request.headers.get('accept-language')?.split(',')[0];
  const locale = normalizeLocale(langParam ?? acceptLanguage ?? '');

  const hostIdentity = resolveVerticalByHost(request.headers.get('host'), surfaceRegistry);
  const dedicatedHost = hostIdentity?.vertical === identity.vertical;

  return Response.json(buildSurfaceManifest(identity, locale, dedicatedHost), {
    headers: {
      'Cache-Control': 'public, max-age=300',
      Vary: 'Accept-Language, Host',
    },
  });
}
