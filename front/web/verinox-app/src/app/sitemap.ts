import type { MetadataRoute } from 'next';
import { blogArticles, helpArticles } from '@/content/editorial';

const origin = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';
const routes = [
  '', '/alan-adi', '/domain-sorgulama', '/domain/domain-fiyatlari', '/hosting/web-hosting', '/sunucu/vds-sunucu', '/e-posta/kurumsal-e-posta', '/yedekleme', '/destek', '/hakkimizda',
  '/blog', ...blogArticles.map(({ slug }) => `/blog/${slug}`), '/blog/yazar/atacan-cengiz',
  '/bilgi-bankasi', ...helpArticles.map(({ slug }) => `/bilgi-bankasi/${slug}`),
  '/duyurular',
  '/kurumsal', '/kurumsal/hakkimizda', '/kurumsal/ticari-bilgiler', '/kurumsal/iletisim', '/kurumsal/altyapimiz',
];

export default function sitemap(): MetadataRoute.Sitemap {
  return routes.map((route) => ({ url: new URL(route, origin).toString(), changeFrequency: route === '' ? 'weekly' : 'monthly', priority: route === '' ? 1 : route === '/blog' || route === '/bilgi-bankasi' ? 0.8 : 0.6 }));
}
