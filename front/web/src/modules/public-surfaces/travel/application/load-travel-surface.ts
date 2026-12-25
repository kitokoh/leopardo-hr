/**
 * Cas d'usage — verticale Billets.
 *
 * Charge les trajets et prépare leur affichage (prix, places, réservabilité).
 */

import {
  formatTripPrice,
  isBookable,
  seatsLabel,
  type Trip,
} from '../domain/trip';
import { listMarketplaceCities, searchTrips, type MarketplaceCity } from '../infrastructure/trip-gateway';
import { getSurfaceCopy } from '../../copy/surfaces-copy';

/** Trajet prêt à l'affichage. */
export interface TripCard {
  readonly trip: Trip;
  readonly priceLabel: string | null;
  readonly seats: string | null;
  readonly bookable: boolean;
}

/** Résultat d'un chargement de vitrine billets. */
export interface TravelSurfaceResult {
  readonly cards: readonly TripCard[];
  /** `true` si l'API publique n'a pas répondu. */
  readonly failed: boolean;
  readonly invalidSelection: boolean;
  readonly cities: readonly MarketplaceCity[];
  readonly originCityId?: number;
  readonly destinationCityId?: number;
}

/** Charge la vitrine billets ; ne lève jamais. */
export async function loadTravelSurface(params: {
  originCityId?: unknown;
  destinationCityId?: unknown;
  legacySelection?: boolean;
  page?: number;
  locale?: string;
}): Promise<TravelSurfaceResult> {
  const cities = await listMarketplaceCities();
  if (cities === null) return { cards: [], failed: true, invalidSelection: false, cities: [] };
  const selected = (value: unknown): number | undefined | null => {
    if (value === undefined || value === '') return undefined;
    if (typeof value !== 'string' || !/^[1-9][0-9]*$/.test(value)) return null;
    const id = Number(value);
    return cities.some((city) => city.id === id) ? id : null;
  };
  const originCityId = selected(params.originCityId);
  const destinationCityId = selected(params.destinationCityId);
  if (originCityId === null || destinationCityId === null || params.legacySelection) {
    return { cards: [], failed: false, invalidSelection: true, cities };
  }
  const selection = { originCityId, destinationCityId };
  const trips = await searchTrips({ ...selection, page: params.page });
  if (trips === null) return { cards: [], failed: true, invalidSelection: false, cities, ...selection };

  const shared = getSurfaceCopy(params.locale).shared;

  return {
    cards: trips.map((trip) => ({
      trip,
      priceLabel: trip.currency ? formatTripPrice(trip.priceMinor, trip.currency) : null,
      seats: seatsLabel(trip.seatsAvailable, shared),
      bookable: isBookable(trip),
    })),
    failed: false,
    invalidSelection: false,
    cities,
    ...selection,
  };
}
