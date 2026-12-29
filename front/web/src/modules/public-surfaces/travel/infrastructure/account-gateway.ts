/**
 * Adaptateur réseau — verticale Billets : compte voyageur.
 *
 * Repris de `front/travel-web/src/lib/api.ts` (`fetchMyBookings`, #7739).
 *
 * ## Vue cross-agences
 *
 * Le compte voyageur est le seul endroit où les réservations de plusieurs
 * agences se rencontrent. Le bornage au compte est fait **côté backend** : la
 * vitrine ne filtre rien elle-même, elle affiche ce que l'API rend.
 */

import { resolveSurfaceApiBaseUrl } from '../../kernel/infrastructure/api-base';

const ACCOUNT = 'public/travel/marketplace/account';

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function toNumber(value: unknown, fallback: number): number {
  return typeof value === 'number' && Number.isFinite(value) ? value : fallback;
}

function toMinorAmount(value: unknown): number | null {
  return typeof value === 'number' && Number.isSafeInteger(value) ? value : null;
}

function toText(value: unknown): string | null {
  return typeof value === 'string' && value !== '' ? value : null;
}

/** Une réservation du compte voyageur. */
export interface CustomerBooking {
  readonly reference: string;
  readonly status: string;
  readonly paymentStatus: string;
  readonly passengerCount: number;
  readonly totalMinor: number | null;
  readonly currency: string | null;
  readonly createdAt: string | null;
  readonly agencyName: string | null;
  readonly originCity: string | null;
  readonly destinationCity: string | null;
  readonly departureDate: string | null;
  readonly departureTime: string | null;
  readonly tickets: readonly string[];
}

export interface CustomerBookingPage {
  readonly items: CustomerBooking[];
  readonly currentPage: number;
  readonly lastPage: number;
  readonly perPage: number;
  readonly total: number;
}

/**
 * Réservations du voyageur connecté.
 *
 * `null` = API indisponible ou session expirée. L'appelant distingue les deux
 * par le résultat de `restoreSession` ; ici on ne prétend pas savoir.
 */
export async function fetchMyBookings(page = 1): Promise<CustomerBookingPage | null> {
  if (!Number.isSafeInteger(page) || page < 1) return null;

  try {
    const query = new URLSearchParams({ page: String(page), per_page: '20' });
    const response = await fetch(`${resolveSurfaceApiBaseUrl()}/${ACCOUNT}/bookings?${query}`, {
      headers: { Accept: 'application/json' },
      // Session par cookie HttpOnly : sans `include`, l'API répond 401.
      credentials: 'include',
      cache: 'no-store',
    });

    if (!response.ok) {
      return null;
    }

    const payload: unknown = await response.json();
    const record = isRecord(payload) ? payload : {};
    if (!Array.isArray(record.data) || !isRecord(record.meta)) return null;

    const currentPage = toNumber(record.meta.current_page, 0);
    const lastPage = toNumber(record.meta.last_page, 0);
    const perPage = toNumber(record.meta.per_page, 0);
    const total = toNumber(record.meta.total, -1);
    if (![currentPage, lastPage, perPage, total].every(Number.isSafeInteger) ||
        currentPage < 1 || lastPage < 1 || perPage < 1 || total < 0) {
      return null;
    }

    const items: CustomerBooking[] = [];
    for (const entry of record.data) {
      if (!isRecord(entry) || typeof entry.reference !== 'string' || entry.reference === '') {
        // Keep the page intact: silently skipping a malformed row would make
        // an account history look complete while hiding a reservation.
        return null;
      }

      const trip = isRecord(entry.trip) ? entry.trip : {};
      const agency = isRecord(entry.agency) ? entry.agency : {};
      const tickets = Array.isArray(entry.tickets) ? entry.tickets : [];

      items.push({
        reference: entry.reference,
        status: typeof entry.status === 'string' ? entry.status : 'pending',
        paymentStatus:
          typeof entry.payment_status === 'string' ? entry.payment_status : 'pending',
        passengerCount: toNumber(entry.passenger_count, 0),
        totalMinor: toMinorAmount(entry.total_amount_minor),
        currency: typeof entry.currency === 'string' ? entry.currency : null,
        createdAt: toText(entry.created_at),
        agencyName: toText(agency.name),
        originCity: toText(trip.origin_city),
        destinationCity: toText(trip.destination_city),
        departureDate: toText(trip.departure_date),
        departureTime: toText(trip.departure_time),
        tickets: tickets.flatMap((ticket) =>
          isRecord(ticket) && typeof ticket.ticket_number === 'string'
            ? [ticket.ticket_number]
            : [],
        ),
      });
    }

    return { items, currentPage, lastPage, perPage, total };
  } catch {
    return null;
  }
}
