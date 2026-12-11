import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { PHARMACY_SURFACE } from '@/modules/public-surfaces/pharmacy';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/pharmacies"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(PHARMACY_SURFACE)}/sitemap.xml` }; }
