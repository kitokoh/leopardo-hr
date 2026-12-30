import type { Metadata } from 'next';
import { notFound } from 'next/navigation';

import { BookingPageClient } from './BookingPageClient';
import { loadTripDetail } from '@/modules/public-surfaces/travel/infrastructure/trip-detail-gateway';

interface BookingPageProps {
  searchParams: Promise<{ trip?: string }>;
}

export const metadata: Metadata = {
  title: 'Réserver un trajet — Voyages',
  robots: { index: false, follow: false },
};

/** Checkout public branché sur la marketplace et son inventaire serveur. */
export default async function BookingPage({ searchParams }: BookingPageProps) {
  const { trip: tripId } = await searchParams;

  if (!tripId || !/^\d+$/.test(tripId)) {
    notFound();
  }

  const trip = await loadTripDetail(tripId);

  if (trip === null) {
    notFound();
  }

  return <BookingPageClient trip={trip} />;
}
