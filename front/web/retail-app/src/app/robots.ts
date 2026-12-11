import type { MetadataRoute } from 'next';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RETAIL_SURFACE } from '@/modules/public-surfaces/retail';
export default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...["/boutiques","/produits","/panier","/commande","/confirmation","/suivi","/paiement","/compte"]], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: `${surfaceUrl(RETAIL_SURFACE)}/sitemap.xml` }; }
