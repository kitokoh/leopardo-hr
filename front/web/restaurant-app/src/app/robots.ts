import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export default function robots(): MetadataRoute.Robots {
  return {
    rules: {
      userAgent: '*',
      allow: ['/', '/restaurants', '/restaurants/'],
      disallow: [
        ...PROTECTED_PREFIXES,
        '/api',
        '/auth',
        '/admin',
        '/business',
        '/signup',
        '/shop',
        '/order',
      ],
    },
    sitemap: `${surfaceUrl(RESTAURANT_SURFACE)}/sitemap.xml`,
  };
}
