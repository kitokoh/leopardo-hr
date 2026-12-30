import type { Metadata } from 'next';
import { headers } from 'next/headers';
import { notFound } from 'next/navigation';

import { normalizeLocale } from '@/lib/i18n';
import { TRAVEL_SURFACE } from '@/modules/public-surfaces';
import { BookingPageClient } from './BookingPageClient';
import { loadTripDetail } from '@/modules/public-surfaces/travel/infrastructure/trip-detail-gateway';

interface BookingPageProps {
  searchParams: Promise<{ trip?: string; lang?: string }>;
}

export const metadata: Metadata = {
  title: TRAVEL_SURFACE.displayName,
  description: TRAVEL_SURFACE.tagline,
  robots: { index: false, follow: false },
};

/** Checkout public branché sur la marketplace et son inventaire serveur. */
export default async function BookingPage({ searchParams }: BookingPageProps) {
  const { trip: tripId, lang } = await searchParams;
  const requestHeaders = await headers();
  const locale = normalizeLocale(lang ?? requestHeaders.get('x-vitrine-lang') ?? requestHeaders.get('accept-language') ?? '');

  if (!tripId || !/^\d+$/.test(tripId)) {
    notFound();
  }

  const trip = await loadTripDetail(tripId);

  if (trip === null) {
    notFound();
  }

  return <BookingPageClient trip={trip} locale={locale} />;
}
