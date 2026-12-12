import type { MetadataRoute } from 'next';

const origin = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';
const routes = ['', '/alan-adi', '/web-hosting', '/vds-sunucu', '/kurumsal-e-posta', '/yedekleme', '/destek', '/hakkimizda'];

export default function sitemap(): MetadataRoute.Sitemap {
  return routes.map((route) => ({ url: new URL(route, origin).toString(), changeFrequency: route === '' ? 'weekly' : 'monthly', priority: route === '' ? 1 : 0.7 }));
}
