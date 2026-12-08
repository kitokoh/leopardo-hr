'use client';

/**
 * Résolution du salon courant pour l'espace client (#10244).
 *
 * Un compte public n'appartient à aucun tenant : on demande à l'API la liste
 * des salons auxquels il est rattaché et on retient le premier. Un compte
 * sans rattachement est invité à choisir un salon.
 */

import { useEffect, useState } from 'react';
import { fetchMySalons, type SalonMembership } from '@/lib/salon-api';

export function useCurrentSalon() {
  const [salon, setSalon] = useState<SalonMembership | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let alive = true;
    fetchMySalons()
      .then((salons) => {
        if (!alive) return;
        setSalon(salons[0] ?? null);
      })
      .catch(() => alive && setError('Impossible de charger votre espace.'))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, []);

  return { salon, loading, error };
}
