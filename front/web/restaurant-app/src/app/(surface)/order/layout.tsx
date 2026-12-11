import type { Metadata } from 'next';
import { headers } from 'next/headers';
import { normalizeLocale } from '@/lib/locale-core';
import { t } from '@/lib/i18n/locale-catalog';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export async function generateMetadata(): Promise<Metadata> {
  const requestHeaders = await headers();
  const locale = normalizeLocale(requestHeaders.get('x-vitrine-lang') ?? '');
  return {
    title: t(locale, 'restaurant.shop.trackTitle'),
    alternates: { canonical: surfaceUrl(RESTAURANT_SURFACE, '/order') },
    robots: { index: false, follow: false },
  };
}

export default function OrderLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return children;
}
