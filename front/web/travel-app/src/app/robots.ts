import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { TRAVEL_SURFACE } from '@/modules/public-surfaces/travel';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/billets","/travel/contact"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(TRAVEL_SURFACE)}/sitemap.xml` }; }
