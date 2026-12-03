import type { Metadata } from 'next';

import { normalizeLocale } from '@/lib/i18n';
import {
  CompanyDirectorySurface,
  TRADE_SURFACE,
  buildSurfacePageMetadata,
  loadCompanyDirectoryView,
  localizeSurfaceIdentity,
} from '@/modules/public-surfaces';

/**
 * Vitrine publique B2B — annuaire (`/entreprises`), #9618.
 *
 * ## Ce qui a changé
 *
 * Cette page était un appel de 19 lignes à `buildDirectoryPage({ type, basePath })`
 * — la même fabrique que `/boutiques` et `/stay`. `CompanyDirectorySurface`
 * existait sans être monté.
 *
 * Elle rend désormais sa propre composition (une colonne dense, catégories en
 * badges, aucun badge de direction inventé) et charge via son cas d'usage.
 *
 * SSR indexable, alimentée par `GET /api/v1/public/discover?type=trade_company`
 * (opt-in `trade_company_profiles.is_public`, exposé par #9617).
 */

interface EntreprisesPageProps {
  searchParams: Promise<{ q?: string; city?: string; page?: string; lang?: string }>;
}

export async function generateMetadata({ searchParams }: EntreprisesPageProps): Promise<Metadata> {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');

  return buildSurfacePageMetadata(TRADE_SURFACE, { locale });
}

export default async function EntreprisesPage({ searchParams }: EntreprisesPageProps) {
  const params = await searchParams;
  const locale = normalizeLocale(params.lang ?? '');
  const identity = localizeSurfaceIdentity(TRADE_SURFACE, locale);

  const result = await loadCompanyDirectoryView({
    q: (params.q ?? '').slice(0, 120) || undefined,
    city: (params.city ?? '').slice(0, 120) || undefined,
    page: Math.max(1, Number.parseInt(params.page ?? '1', 10) || 1),
    locale,
  });

  return (
    <CompanyDirectorySurface
      identity={identity}
      result={result}
      locale={locale}
      searchParams={{ q: params.q, city: params.city }}
    />
  );
}
