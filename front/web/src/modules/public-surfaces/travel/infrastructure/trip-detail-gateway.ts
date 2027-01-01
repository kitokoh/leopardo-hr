/**
 * Adaptateur réseau — verticale Billets : fiche trajet et inventaire de sièges.
 *
 * Repris de `front/travel-web/src/lib/api.ts` (#9628). Complète
 * `trip-gateway.ts` (recherche) avec ce que l'app autonome portait en plus :
 * la fiche d'un trajet et son plan de sièges.
 *
 * ## Contrat de panne
 *
 * `null` = API indisponible ou trajet absent. La page distingue les deux par
 * un `notFound()` sur 404 et un état d'erreur explicite sur panne — jamais une
 * fiche vide qui laisserait croire que le trajet n'existe pas.
 */

import { resolveSurfaceApiBaseUrl } from '../../kernel/infrastructure/api-base';
import type { TripPrice } from '../domain/booking';

import type { SeatInput, SeatLayoutConfig, SeatStatusValue } from '../domain/seat-layout';

/** Forme brute d'un trajet détaillé. */
interface RawTripDetail {
  id?: number;
  reference?: string;
  code?: string;
  origin?: string | null;
  destination?: string | null;
  origin_city?: { name?: string | null } | null;
  destination_city?: { name?: string | null } | null;
  departure_at?: string | null;
  arrival_at?: string | null;
  departure_date?: string | null;
  departure_time?: string | null;
  arrival_date?: string | null;
  arrival_time?: string | null;
  price_minor?: number | null;
  price_from_minor?: number | null;
  currency?: string | null;
  available_seats?: number | null;
  seats_available?: number | null;
  total_seats?: number | null;
  seat_layout?: SeatLayoutConfig | null;
  vehicle?: { total_seats?: number | null; seat_layout?: SeatLayoutConfig | null } | null;
  prices?: unknown;
  seats?: unknown;
}

/** Trajet détaillé tel que la fiche le présente. */
export interface TripDetail {
  readonly reference: string;
  readonly origin: string;
  readonly destination: string;
  readonly departureAt: string | null;
  readonly arrivalAt: string | null;
  readonly priceMinor: number | null;
  readonly currency: string | null;
  readonly seatsAvailable: number | null;
  readonly totalSeats: number;
  readonly seatLayout: SeatLayoutConfig | null;
  readonly seats: readonly SeatInput[];
  readonly prices: readonly TripPrice[];
}

const SEAT_STATUSES: readonly SeatStatusValue[] = [
  'free',
  'selected',
  'held',
  'reserved',
  'pending_payment',
  'sold',
  'blocked',
  'unavailable',
];

function isSeatStatus(value: unknown): value is SeatStatusValue {
  return typeof value === 'string' && (SEAT_STATUSES as readonly string[]).includes(value);
}

/**
 * Normalise l'inventaire de sièges.
 *
 * Une entrée dont le statut est inconnu est **écartée** : la traiter comme
 * `free` vendrait un siège peut-être déjà pris, la traiter comme `sold`
 * retirerait une place disponible. L'absence est le seul choix honnête.
 */
function normalizeSeats(raw: unknown): SeatInput[] {
  if (!Array.isArray(raw)) {
    return [];
  }

  return raw.flatMap((entry) => {
    if (typeof entry !== 'object' || entry === null) {
      return [];
    }

    const record = entry as { seat_number?: unknown; status?: unknown; booking_reference?: unknown };

    if (typeof record.seat_number !== 'number' || !isSeatStatus(record.status)) {
      return [];
    }

    return [
      {
        seat_number: record.seat_number,
        status: record.status,
        booking_reference:
          typeof record.booking_reference === 'string' ? record.booking_reference : null,
      },
    ];
  });
}

function normalizePrices(raw: unknown): TripPrice[] {
  if (!Array.isArray(raw)) {
    return [];
  }

  return raw.flatMap((entry) => {
    if (typeof entry !== 'object' || entry === null) {
      return [];
    }

    const record = entry as {
      class_id?: unknown;
      adult_price_minor?: unknown;
      child_price_minor?: unknown;
      currency?: unknown;
    };

    const childPrice = record.child_price_minor;

    if (
      typeof record.class_id !== 'number' ||
      !Number.isSafeInteger(record.class_id) ||
      record.class_id <= 0 ||
      typeof record.adult_price_minor !== 'number' ||
      !Number.isSafeInteger(record.adult_price_minor) ||
      record.adult_price_minor < 0 ||
      (childPrice !== null && childPrice !== undefined &&
        (typeof childPrice !== 'number' || !Number.isSafeInteger(childPrice) || childPrice < 0)) ||
      typeof record.currency !== 'string' ||
      record.currency.trim() === ''
    ) {
      return [];
    }

    return [{
      classId: record.class_id,
      adultPriceMinor: record.adult_price_minor,
      childPriceMinor: typeof childPrice === 'number' ? childPrice : record.adult_price_minor,
      currency: record.currency,
    }];
  });
}

function localDateTime(
  date: string | null | undefined,
  time: string | null | undefined,
): string | null {
  const parts = [date, time].filter(
    (part): part is string => typeof part === 'string' && part !== '',
  );
  return parts.length === 0 ? null : parts.join(' ');
}

/** Traduit un trajet détaillé brut vers le modèle de la vitrine. */
export function toTripDetail(raw: RawTripDetail): TripDetail {
  const totalSeats =
    typeof raw.total_seats === 'number'
      ? raw.total_seats
      : typeof raw.vehicle?.total_seats === 'number'
        ? raw.vehicle.total_seats
        : 0;

  return {
    reference: raw.reference ?? String(raw.id ?? ''),
    origin: raw.origin ?? raw.origin_city?.name ?? '',
    destination: raw.destination ?? raw.destination_city?.name ?? '',
    departureAt: raw.departure_at ?? localDateTime(raw.departure_date, raw.departure_time),
    arrivalAt: raw.arrival_at ?? localDateTime(raw.arrival_date, raw.arrival_time),
    priceMinor: raw.price_minor ?? raw.price_from_minor ?? null,
    currency: raw.currency ?? null,
    seatsAvailable: raw.available_seats ?? raw.seats_available ?? null,
    totalSeats,
    seatLayout: raw.seat_layout ?? raw.vehicle?.seat_layout ?? null,
    seats: normalizeSeats(raw.seats),
    prices: normalizePrices(raw.prices),
  };
}

/** Charge la fiche d'un trajet ; `null` si absent ou API indisponible. */
export async function loadTripDetail(id: string | number): Promise<TripDetail | null> {
  try {
    const response = await fetch(
      `${resolveSurfaceApiBaseUrl()}/public/travel/marketplace/trips/${encodeURIComponent(String(id))}`,
      { headers: { Accept: 'application/json' }, cache: 'no-store' },
    );

    if (!response.ok) {
      return null;
    }

    const payload: unknown = await response.json();
    const record = typeof payload === 'object' && payload !== null ? (payload as Record<string, unknown>) : {};
    const raw = (typeof record.data === 'object' && record.data !== null
      ? record.data
      : record) as RawTripDetail;

    return toTripDetail(raw);
  } catch {
    return null;
  }
}
