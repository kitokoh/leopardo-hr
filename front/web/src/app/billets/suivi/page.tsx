import type { Metadata } from 'next';

import { normalizeLocale } from '@/lib/i18n';
import { BookingTrackingSurface, TRAVEL_SURFACE } from '@/modules/public-surfaces';
import { SurfaceShell } from '@/modules/public-surfaces/kernel/components/SurfaceShell';

export const metadata: Metadata = {
  title: TRAVEL_SURFACE.displayName,
  description: TRAVEL_SURFACE.tagline,
  // Suivi de réservation par référence : page de consultation privée.
  robots: { index: false, follow: false },
};

export default async function BookingTrackingPage({
  searchParams,
}: {
  searchParams: Promise<{ lang?: string }>;
}) {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang);

  return (
    <SurfaceShell identity={TRAVEL_SURFACE}>
      <main style={{ maxWidth: '56rem', margin: '0 auto', padding: '2.5rem 1.25rem 4rem' }}>
        <BookingTrackingSurface identity={TRAVEL_SURFACE} locale={locale} />
      </main>
    </SurfaceShell>
  );
}
