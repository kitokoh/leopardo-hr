import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { HOSPITALITY_SURFACE } from '@/modules/public-surfaces/hospitality';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/stay"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(HOSPITALITY_SURFACE)}/sitemap.xml` }; }
