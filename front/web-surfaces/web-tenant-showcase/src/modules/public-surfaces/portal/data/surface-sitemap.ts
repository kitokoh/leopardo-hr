import type { MetadataRoute } from 'next';
import { getVerticalCopy, SURFACE_COPY_LOCALES } from '../../copy/surfaces-copy';
import { surfaceUrl, type SurfaceIdentity } from '../../kernel';

function surfaceAlternates(origin: string, path: string) {
  const clean = path === '/' ? '' : path;
  const defaultUrl = `${origin}${clean || '/'}`;

  return {
    languages: {
      ...Object.fromEntries(
        SURFACE_COPY_LOCALES.map((locale) => [
          locale,
          locale === 'fr' ? defaultUrl : `${defaultUrl}?lang=${locale}`,
        ]),
      ),
      'x-default': defaultUrl,
    },
  };
}

/**
 * Construit un sitemap strictement cloisonné pour le domaine propre d'une
 * vitrine verticale (aucune URL `/business/*`, aucun lien vers les 7 autres
 * verticales).
 */
export function buildVerticalSitemap(
  identity: SurfaceIdentity,
  options: {
    restaurantSlugs?: readonly string[];
    verticalProfileUrls?: readonly MetadataRoute.Sitemap[number][];
    careersDirectory?: ReadonlyArray<{ slug: string; last_published_at?: string | null }>;
    careersJobPaths?: ReadonlyArray<{ path: string; created_at?: string | null }>;
  } = {},
): MetadataRoute.Sitemap {
  const origin = surfaceUrl(identity);
  const copy = getVerticalCopy(identity.vertical, 'fr');
  void copy;

  const entries: MetadataRoute.Sitemap = [
    {
      url: `${origin}/`,
      changeFrequency: 'daily',
      priority: 1.0,
      alternates: surfaceAlternates(origin, '/'),
    },
    {
      url: `${origin}/privacy`,
      changeFrequency: 'yearly',
      priority: 0.3,
    },
    {
      url: `${origin}/terms`,
      changeFrequency: 'yearly',
      priority: 0.3,
    },
    {
      url: `${origin}/mentions-legales`,
      changeFrequency: 'yearly',
      priority: 0.3,
    },
  ];

  if (identity.vertical === 'restaurant' && options.restaurantSlugs) {
    for (const slug of options.restaurantSlugs) {
      entries.push({
        url: `${origin}/${slug}`,
        changeFrequency: 'daily',
        priority: 0.8,
      });
    }
  }

  if (options.verticalProfileUrls) {
    const basePrefix = `${origin}${identity.basePath}/`;
    for (const item of options.verticalProfileUrls) {
      if (item.url.startsWith(basePrefix)) {
        const cleanSlugPath = item.url.slice(basePrefix.length);
        entries.push({
          ...item,
          url: `${origin}/${cleanSlugPath}`,
        });
      }
    }
  }

  if (identity.vertical === 'careers') {
    entries.push({
      url: `${origin}/emploi/suivi`,
      changeFrequency: 'monthly',
      priority: 0.4,
    });

    if (options.careersDirectory) {
      for (const company of options.careersDirectory) {
        entries.push({
          url: `${origin}/emploi/${company.slug}`,
          ...(company.last_published_at
            ? { lastModified: new Date(company.last_published_at) }
            : {}),
          changeFrequency: 'daily',
          priority: 0.7,
        });
      }
    }

    if (options.careersJobPaths) {
      for (const job of options.careersJobPaths) {
        entries.push({
          url: `${origin}${job.path}`,
          ...(job.created_at ? { lastModified: new Date(job.created_at) } : {}),
          changeFrequency: 'weekly',
          priority: 0.8,
        });
      }
    }
  }

  return entries;
}
