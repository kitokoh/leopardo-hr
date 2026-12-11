import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { MOBILITY_SURFACE } from '@/modules/public-surfaces/vtc';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/operateurs"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(MOBILITY_SURFACE)}/sitemap.xml` }; }
