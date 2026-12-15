import type { MetadataRoute } from 'next';

const origin = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';

export default function robots(): MetadataRoute.Robots {
  return { rules: [{ userAgent: '*', allow: '/', disallow: ['/hesap/', '/siparis/', '/api/'] }], sitemap: new URL('/sitemap.xml', origin).toString(), host: origin };
}
