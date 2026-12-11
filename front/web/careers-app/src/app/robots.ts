import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { CAREERS_SURFACE } from '@/modules/public-surfaces/careers';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/emploi"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(CAREERS_SURFACE)}/sitemap.xml` }; }
