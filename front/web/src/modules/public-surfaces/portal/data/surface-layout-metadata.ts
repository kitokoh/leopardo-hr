import type { Metadata } from 'next';
import { headers } from 'next/headers';
import { normalizeLocale } from '@/lib/locale-core';
import type { SurfaceIdentity } from '../../kernel';
import { buildSurfaceLayoutMetadata } from './surface-metadata';

/**
 * Construit le `generateMetadata` Next.js d'un `layout.tsx` de verticale
 * à partir des en-têtes SSR (`x-vitrine-lang`, `Accept-Language`).
 */
export async function resolveSurfaceLayoutMetadata(identity: SurfaceIdentity): Promise<Metadata> {
  const headerList = await headers();
  const urlLang = headerList.get('x-vitrine-lang');
  const acceptLang = (headerList.get('accept-language') ?? '')
    .split(',')[0]
    .trim()
    .toLowerCase()
    .slice(0, 2);
  const locale = normalizeLocale(urlLang ?? acceptLang);

  return buildSurfaceLayoutMetadata(identity, locale);
}
