import type { Metadata } from 'next';
import { headers } from 'next/headers';
import { normalizeLocale } from '@/lib/locale-core';
import { getLocaleDirection } from '@/lib/i18n';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { HOSPITALITY_SURFACE } from '@/modules/public-surfaces/hospitality';
import './globals.css';

export const metadata: Metadata = { metadataBase: new URL(surfaceUrl(HOSPITALITY_SURFACE)) };
export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const h = await headers();
  const locale = normalizeLocale(h.get('x-vitrine-lang') ?? h.get('accept-language'));
  return <html lang={locale} dir={getLocaleDirection(locale)} suppressHydrationWarning><body><div id="main-content">{children}</div></body></html>;
}
