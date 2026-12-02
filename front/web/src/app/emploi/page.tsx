import type { Metadata } from 'next';

import { normalizeLocale } from '@/lib/i18n';
import {
  CAREERS_SURFACE,
  CareersDirectorySurface,
  buildSurfacePageMetadata,
  loadHiringDirectory,
  localizeSurfaceIdentity,
} from '@/modules/public-surfaces';

/**
 * Annuaire public des entreprises qui recrutent (`/emploi`) — #9629.
 *
 * ## Le trou que cette page comble
 *
 * `GET /public/careers` existait déjà mais n'alimentait que le sitemap : un
 * candidat devait **connaître le slug** d'une entreprise pour voir ses offres.
 * Cette page est le point d'entrée cross-tenant qui manquait.
 *
 * SSR indexable, alimentée par `GET /public/careers`.
 */

interface CareersPageProps {
  searchParams: Promise<{ q?: string; page?: string; lang?: string }>;
}

export async function generateMetadata({ searchParams }: CareersPageProps): Promise<Metadata> {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');

  return buildSurfacePageMetadata(CAREERS_SURFACE, { locale });
}

export default async function CareersPage({ searchParams }: CareersPageProps) {
  const params = await searchParams;
  const locale = normalizeLocale(params.lang ?? '');
  const identity = localizeSurfaceIdentity(CAREERS_SURFACE, locale);

  const result = await loadHiringDirectory({
    q: (params.q ?? '').slice(0, 120) || undefined,
    page: Math.max(1, Number.parseInt(params.page ?? '1', 10) || 1),
  });

  return (
    <CareersDirectorySurface
      identity={identity}
      result={result}
      locale={locale}
      searchParams={{ q: params.q }}
    />
  );
}
