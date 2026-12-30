'use client';

import Link from 'next/link';
import { useCallback } from 'react';

import { SurfaceNotice, SurfaceShell } from '@/modules/public-surfaces/kernel';
import { BookingSurface, TRAVEL_SURFACE, loadTripDetail, type TripDetail } from '@/modules/public-surfaces/travel';

export function BookingPageClient({ trip }: { trip: TripDetail }) {
  const refreshSeats = useCallback(async () => {
    const current = await loadTripDetail(trip.reference);
    return current?.seats ?? null;
  }, [trip.reference]);

  const route = `${trip.origin} → ${trip.destination}`;

  return (
    <SurfaceShell identity={TRAVEL_SURFACE}>
      <main style={{ maxWidth: '48rem', margin: '0 auto', padding: '2rem 1.25rem 4rem' }}>
        <Link href={`/billets/${trip.reference}`} style={{ color: TRAVEL_SURFACE.palette.primary }}>
          ← Retour au trajet
        </Link>
        <h1 style={{ margin: '1.25rem 0 0.4rem', fontSize: '1.6rem', fontWeight: 800 }}>
          Réserver {route}
        </h1>
        <p style={{ margin: '0 0 1.25rem', color: TRAVEL_SURFACE.palette.muted }}>
          {trip.departureAt ?? 'Horaire à confirmer'}
          {trip.arrivalAt ? ` · arrivée ${trip.arrivalAt}` : ''}
        </p>

        {trip.prices.length === 0 || trip.totalSeats <= 0 ? (
          <SurfaceNotice identity={TRAVEL_SURFACE} alert>
            La réservation en ligne n’est pas disponible pour ce trajet.
          </SurfaceNotice>
        ) : (
          <BookingSurface
            identity={TRAVEL_SURFACE}
            tripId={Number(trip.reference)}
            totalSeats={trip.totalSeats}
            prices={trip.prices}
            initialSeats={trip.seats}
            seatLayout={trip.seatLayout}
            onRefreshSeats={refreshSeats}
          />
        )}
      </main>
    </SurfaceShell>
  );
}
