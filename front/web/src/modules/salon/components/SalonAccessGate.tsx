'use client';

/**
 * Garde d'accès de l'espace salon (#10244).
 *
 * L'API est la source de vérité (403 pour un client). Côté UI, on charge le
 * tableau de bord : un 403 redirige vers l'espace client, un 401 vers la
 * connexion. Le rôle `owner` est déduit de la présence des réglages.
 */

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { ApiError } from '@/lib/api-client';
import { fetchSalonDashboard, fetchSalonSettings, type SalonDashboard } from '@/lib/salon-api';
import { ErrorNote, Spinner } from '@/modules/salon/components/ui';

export function useSalonAccess() {
  const router = useRouter();
  const [dashboard, setDashboard] = useState<SalonDashboard | null>(null);
  const [salonName, setSalonName] = useState('Mon salon');
  const [isOwner, setIsOwner] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let alive = true;

    (async () => {
      try {
        const data = await fetchSalonDashboard();
        if (!alive) return;
        setDashboard(data);

        try {
          const settings = await fetchSalonSettings();
          if (!alive) return;
          setSalonName(settings.name);
          setIsOwner(true);
        } catch (settingsError) {
          // 403 = coiffeur (pas gérant) : l'accès à l'agenda reste valide.
          if (settingsError instanceof ApiError && settingsError.status === 403) {
            setIsOwner(false);
          }
        }
      } catch (err) {
        if (!alive) return;
        if (err instanceof ApiError && err.status === 401) {
          router.replace('/auth/login');
          return;
        }
        if (err instanceof ApiError && err.status === 403) {
          router.replace('/mes-rendez-vous');
          return;
        }
        setError('Impossible de charger l’espace salon.');
      } finally {
        if (alive) setLoading(false);
      }
    })();

    return () => {
      alive = false;
    };
  }, [router]);

  return { dashboard, salonName, isOwner, loading, error };
}

export function SalonAccessGate({
  children,
}: {
  children: (state: { salonName: string; isOwner: boolean; dashboard: SalonDashboard }) => React.ReactNode;
}) {
  const { dashboard, salonName, isOwner, loading, error } = useSalonAccess();

  if (loading) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <Spinner label="Ouverture de l’espace salon…" />
      </div>
    );
  }

  if (error || !dashboard) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <ErrorNote>{error ?? 'Accès indisponible.'}</ErrorNote>
      </div>
    );
  }

  return <>{children({ salonName, isOwner, dashboard })}</>;
}
