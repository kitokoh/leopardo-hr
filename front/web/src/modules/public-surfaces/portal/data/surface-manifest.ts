import { getLocaleDirection, normalizeLocale, type AppLocale } from '@/lib/i18n';
import { getVerticalCopy } from '../../copy/surfaces-copy';
import { resolveVerticalByHost, type SurfaceIdentity, type SurfaceVertical } from '../../kernel';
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
        src: identity.iconPath,
        sizes: 'any',
        type: 'image/svg+xml',
        purpose: ICON_PURPOSE_ANY_MASKABLE,
      },
      {
        src: '/icon-192.png',
        sizes: '192x192',
        type: 'image/png',
        purpose: ICON_PURPOSE_ANY_MASKABLE,
      },
      {
        src: '/icon-512.png',
        sizes: '512x512',
        type: 'image/png',
        purpose: ICON_PURPOSE_ANY_MASKABLE,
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
