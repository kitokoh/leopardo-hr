'use client';

/**
 * Redirection `/reserver` → parcours de réservation du salon courant (#10244).
 *
 * L'onglet « Réserver » de l'espace client ne connaît pas le slug : on le
 * résout via les salons du client, puis on redirige vers la vitrine du salon.
 */

import { useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { useCurrentSalon } from '@/modules/salon/components/useCurrentSalon';
import { EmptyState, SalonButton, Spinner } from '@/modules/salon/components/ui';

export default function ReserverRedirectPage() {
  const router = useRouter();
  const { salon, loading } = useCurrentSalon();

  useEffect(() => {
    if (salon) router.replace(`/coiffure/${salon.slug}/reserver`);
  }, [salon, router]);

  if (loading) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <Spinner label="Préparation…" />
      </div>
    );
  }

  if (!salon) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <EmptyState
          title="Aucun salon rattaché"
          description="Connectez-vous depuis la page d’un salon pour réserver."
          action={<SalonButton href="/">Retour</SalonButton>}
        />
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-3xl px-4 py-16">
      <Spinner label="Redirection…" />
    </div>
  );
}
