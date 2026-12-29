/** Public, read-only Gvoyage marketplace adapter. */
import { resolveSurfaceApiBaseUrl } from '../../kernel/infrastructure/api-base';
import type { Trip } from '../domain/trip';

export interface MarketplaceCity {
  readonly id: number;
  readonly name: string;
  readonly country_iso2: string;
  readonly region: string | null;
}

interface RawTrip {
  id?: number;
  origin_city?: { name?: string | null } | null;
  destination_city?: { name?: string | null } | null;
  departure_date?: string | null;
  departure_time?: string | null;
  arrival_date?: string | null;
  arrival_time?: string | null;
  price_from_minor?: number | null;
  currency?: string | null;
  available_seats?: number | null;
}

export interface MarketplacePagination {
  readonly currentPage: number;
  readonly perPage: number;
  readonly total: number;
  readonly lastPage: number;
}

export interface MarketplaceSearchResult {
  readonly trips: readonly Trip[];
  readonly pagination: MarketplacePagination;
}

function text(value: unknown): string | null {
  return typeof value === 'string' && value.trim() !== '' ? value.trim() : null;
}

function count(value: unknown): number | null {
  return typeof value === 'number' && Number.isSafeInteger(value) && value >= 0 ? value : null;
}

function localDateTime(date: unknown, time: unknown): string | null {
  // The source exposes local date/time, without a time zone. Do not add one.
  return [text(date), text(time)].filter(Boolean).join(' ') || null;
}

export function toTrip(raw: RawTrip): Trip {
  return {
    reference: raw.id === undefined ? '' : String(raw.id),
    origin: text(raw.origin_city?.name) ?? '',
    destination: text(raw.destination_city?.name) ?? '',
    departureAt: localDateTime(raw.departure_date, raw.departure_time),
    arrivalAt: localDateTime(raw.arrival_date, raw.arrival_time),
    priceMinor: count(raw.price_from_minor),
    currency: text(raw.currency),
    seatsAvailable: count(raw.available_seats),
  };
}

async function readMarketplace(path: 'cities' | 'trips', query?: URLSearchParams): Promise<Record<string, unknown> | null> {
  const qs = query?.toString();
  try {
    const response = await fetch(
      `${resolveSurfaceApiBaseUrl()}/public/travel/marketplace/${path}${qs ? `?${qs}` : ''}`,
      { headers: { Accept: 'application/json' }, next: { revalidate: 60 } },
    );
    if (!response.ok) return null;
    const payload: unknown = await response.json();
    return isRecord(payload) ? payload : null;
  } catch {
    return null;
  }
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function positiveInteger(value: unknown): number | null {
  return typeof value === 'number' && Number.isSafeInteger(value) && value > 0 ? value : null;
}

function parsePagination(value: unknown): MarketplacePagination | null {
  if (!isRecord(value)) return null;
  const currentPage = positiveInteger(value.current_page);
  const perPage = positiveInteger(value.per_page);
  const total = count(value.total);
  const lastPage = positiveInteger(value.last_page);
  if (currentPage === null || perPage === null || total === null || lastPage === null) return null;
  return { currentPage, perPage, total, lastPage };
}

export async function listMarketplaceCities(): Promise<readonly MarketplaceCity[] | null> {
  const payload = await readMarketplace('cities');
  if (payload === null || !Array.isArray(payload.data)) return null;
  const rows = payload.data;
  const cities = new Map<number, MarketplaceCity>();
  for (const row of rows) {
    if (!isRecord(row)) return null;
    const id = count(row.id);
    const name = text(row.name);
    const country = text(row.country_iso2);
    if (!id || !name || !country || cities.has(id)) return null;
    cities.set(id, { id, name, country_iso2: country, region: text(row.region) });
  }
  return [...cities.values()];
}

export async function searchTrips(params: {
  originCityId?: number;
  destinationCityId?: number;
  page?: number;
}): Promise<MarketplaceSearchResult | null> {
  const query = new URLSearchParams();
  if (params.originCityId !== undefined) query.set('origin_city_id', String(params.originCityId));
  if (params.destinationCityId !== undefined) query.set('destination_city_id', String(params.destinationCityId));
  if (params.page && params.page > 1) query.set('page', String(params.page));

  const payload = await readMarketplace('trips', query);
  if (payload === null || !Array.isArray(payload.data)) return null;
  const pagination = parsePagination(payload.meta);
  if (pagination === null) return null;
  const rows = payload.data;
  const trips: Trip[] = [];
  const seen = new Set<number>();
  for (const row of rows) {
    if (!isRecord(row)) return null;
    const id = count(row.id);
    if (!id || seen.has(id)) return null;
    seen.add(id);
    trips.push(toTrip(row as RawTrip));
  }
  return { trips, pagination };
}
