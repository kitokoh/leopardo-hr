import type { MetadataRoute } from 'next';
import { getAllPublicRestaurantSlugs } from '@/lib/restaurants-public-api';
import { buildVerticalSitemap } from '@/modules/public-surfaces/portal/data/surface-sitemap';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export const dynamic = 'force-dynamic';

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const slugs = await Promise.race([
    getAllPublicRestaurantSlugs(),
    new Promise<string[]>((resolve) => {
      const timeout = setTimeout(() => resolve([]), 15_000);
      if (typeof timeout === 'object' && 'unref' in timeout) timeout.unref();
    }),
  ]);

  return buildVerticalSitemap(RESTAURANT_SURFACE, { restaurantSlugs: slugs });
}
