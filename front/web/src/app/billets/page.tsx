import type { Metadata } from 'next';

import { normalizeLocale } from '@/lib/i18n';
import {
  TRAVEL_SURFACE,
  TravelSurface,
  buildSurfacePageMetadata,
  loadTravelSurface,
  localizeSurfaceIdentity,
} from '@/modules/public-surfaces';

/**
 * Vitrine publique Billets — annuaire des trajets (`/billets`), #9593.
 *
 * SSR indexable, alimentée par `GET /api/v1/public/travel/marketplace/trips`
 * (throttle `shop-public`, aucune auth).
 *
 * ## Pourquoi cette page n'existait pas
 *
 * La verticale Billets avait son identité, son domaine, sa gateway (`trip-gateway`)
 * et son composant de vitrine — mais **aucune route d'index**. Un visiteur ne
 * pouvait donc pas parcourir la verticale, et `/travel/contact` était la seule
 * page publique du segment : les trajets n'étaient atteignables que par lien
 * direct. Même trou que `/boutiques` avant P1-02.
 *
 * ## Ce que la page ne fait pas
 *
 * Elle ne réimplémente ni la réservation ni le paiement : la vitrine présente,
 * les parcours existants vendent (`/public/travel/marketplace/bookings`).
 */

interface TravelPageProps {
  searchParams: Promise<{
    origin_city_id?: string | string[];
    destination_city_id?: string | string[];
    origin?: string | string[];
    destination?: string | string[];
    page?: string | string[];
    lang?: string | string[];
  }>;
}

export async function generateMetadata({ searchParams }: TravelPageProps): Promise<Metadata> {
  const { lang } = await searchParams;
  const locale = normalizeLocale(Array.isArray(lang) ? (lang[0] ?? '') : (lang ?? ''));

  return buildSurfacePageMetadata(TRAVEL_SURFACE, { locale });
}

export default async function TravelPage({ searchParams }: TravelPageProps) {
  const params = await searchParams;
  const locale = normalizeLocale(Array.isArray(params.lang) ? (params.lang[0] ?? '') : (params.lang ?? ''));
  const identity = localizeSurfaceIdentity(TRAVEL_SURFACE, locale);
  const pageValue = params.page;
  const requestedPage = typeof pageValue === 'string' && /^[1-9][0-9]*$/.test(pageValue)
    ? Number(pageValue)
    : 1;

  const result = await loadTravelSurface({
    originCityId: params.origin_city_id,
    destinationCityId: params.destination_city_id,
    legacySelection: Boolean(
      (params.origin && params.origin_city_id === undefined) ||
      (params.destination && params.destination_city_id === undefined),
    ),
    page: Number.isSafeInteger(requestedPage) ? requestedPage : 1,
    locale,
  });

  return (
    <TravelSurface
      identity={identity}
      result={result}
      locale={locale}
    />
  );
}
