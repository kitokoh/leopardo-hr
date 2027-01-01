'use client';

import Link from 'next/link';
import { useCallback } from 'react';

import { getSurfaceCopy } from '@/modules/public-surfaces/copy/surfaces-copy';
import { SurfaceNotice, SurfaceShell } from '@/modules/public-surfaces/kernel';
import { BookingSurface, TRAVEL_SURFACE, loadTripDetail, type TripDetail } from '@/modules/public-surfaces/travel';

export function BookingPageClient({ trip, locale }: { trip: TripDetail; locale: string }) {
  const copy = getSurfaceCopy(locale);
  const refreshSeats = useCallback(async () => {
    const current = await loadTripDetail(trip.reference);
    return current?.seats ?? null;
  }, [trip.reference]);

  const route = `${trip.origin} → ${trip.destination}`;
  const seatLayout = trip.seatLayout === null
    ? null
    : {
        seatsPerRow: trip.seatLayout.seats_per_row,
        aisleAfter: trip.seatLayout.aisle_after,
      };

  return (
    <SurfaceShell identity={TRAVEL_SURFACE}>
      <main style={{ maxWidth: '48rem', margin: '0 auto', padding: '2rem 1.25rem 4rem' }}>
        <Link href={`/billets/${trip.reference}?lang=${encodeURIComponent(locale)}`} style={{ color: TRAVEL_SURFACE.palette.primary }}>
          {copy.travelCity.viewTrip}
        </Link>
        <h1 style={{ margin: '1.25rem 0 0.4rem', fontSize: '1.6rem', fontWeight: 800 }}>{route}</h1>
        <p style={{ margin: '0 0 1.25rem', color: TRAVEL_SURFACE.palette.muted }}>
          {trip.departureAt ?? copy.shared.scheduleTbc}
          {trip.arrivalAt ? ` · ${trip.arrivalAt}` : ''}
        </p>

        {trip.prices.length === 0 || trip.totalSeats <= 0 ? (
          <SurfaceNotice identity={TRAVEL_SURFACE} alert>
            {copy.shared.unavailable}
          </SurfaceNotice>
        ) : (
          <BookingSurface
            identity={TRAVEL_SURFACE}
            tripId={Number(trip.reference)}
            totalSeats={trip.totalSeats}
            prices={trip.prices}
            initialSeats={trip.seats}
            seatLayout={seatLayout}
            locale={locale}
            onRefreshSeats={refreshSeats}
          />
        )}
      </main>
    </SurfaceShell>
  );
}
