import type { Metadata } from 'next';
import { headers } from 'next/headers';

import { TRAVEL_SURFACE, TravelerAccountSurface } from '@/modules/public-surfaces';
import { SurfaceShell } from '@/modules/public-surfaces/kernel/components/SurfaceShell';
import { normalizeLocale } from '@/lib/i18n';

export const metadata: Metadata = {
  title: TRAVEL_SURFACE.displayName,
  description: TRAVEL_SURFACE.tagline,
  // Page de compte voyageur : contenu personnel, aucune valeur d'indexation.
  // Sans ceci, Next la laisse indexable par défaut et un crawler peut la
  // classer sur le nom de la verticale.
  robots: { index: false, follow: false },
};

export default async function TravelerAccountPage() {
  const headerList = await headers();
  const locale = normalizeLocale(headerList.get('x-vitrine-lang') ?? headerList.get('accept-language'));

  return (
    <SurfaceShell identity={TRAVEL_SURFACE}>
      <main style={{ maxWidth: '56rem', margin: '0 auto', padding: '2.5rem 1.25rem 4rem' }}>
        <TravelerAccountSurface identity={TRAVEL_SURFACE} locale={locale} />
      </main>
    </SurfaceShell>
  );
}
