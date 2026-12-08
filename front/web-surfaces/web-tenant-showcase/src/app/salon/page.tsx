'use client';

/**
 * Entrée de l'espace salon (#10244) — redirige vers le tableau de bord.
 */

import { useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { Spinner } from '@/modules/salon/components/ui';

export default function SalonEntryPage() {
  const router = useRouter();

  useEffect(() => {
    router.replace('/salon/tableau-de-bord');
  }, [router]);

  return (
    <div className="mx-auto max-w-3xl px-4 py-16">
      <Spinner label="Ouverture de l’espace salon…" />
    </div>
  );
}
