/**
 * SALON-001 — accès serveur à la surface publique des salons de coiffure et
 * instituts de beauté.
 *
 * Rend les ressources publiques `/api/v1/public/salons*` consommées par les
 * pages SSR `/salons` et `/salons/{slug}` — même pattern que
 * `restaurants-public-api.ts` : appel direct à l'API Laravel depuis un Server
 * Component (aucune auth, DTO public strict, 404 fail-closed → null).
 *
 * Côté navigateur (choix du créneau, envoi de la réservation), le composant
 * client passe par `apiFetch` (proxy same-origin `/api/v1`).
 */

import { resolveBackendBaseUrl } from '@/lib/backend-url';

export interface PublicSalonService {
  id: number;
  name: string;
  category: string;
  duration_minutes: number;
  price: number | string;
  currency: string;
  description: string | null;
}

export interface PublicSalonHour {
  weekday: number;
  is_closed: boolean;
  opens_at: string | null;
  closes_at: string | null;
}

export interface PublicSalonStaff {
  id: number;
  display_name: string;
  role: string;
}

export interface PublicSalonProfile {
  slug: string;
  name: string;
  city: string | null;
  address: string | null;
  phone: string | null;
  description: string | null;
  booking_enabled: boolean;
  max_days_ahead: number;
  services: PublicSalonService[];
  opening_hours: PublicSalonHour[];
  staff: PublicSalonStaff[];
}

export interface PublicSalonSlot {
  starts_at: string;
  ends_at: string;
  staff_id: number;
}

/**
 * Fiche publique d'un salon — `null` = 404 fail-closed (→ notFound()).
 *
 * Le backend applique le périmètre de publication (opt-in `enabled`, slug et
 * nom renseignés, société active, feature `salonmanager` active) : un salon
 * non publié répond 404, jamais une fiche vide.
 */
export async function getPublicSalon(slug: string): Promise<PublicSalonProfile | null> {
  try {
    const response = await fetch(
      `${resolveBackendBaseUrl()}/public/salons/${encodeURIComponent(slug)}`,
      {
        headers: { Accept: 'application/json' },
        // Vitrine : cache court côté serveur (les publications changent peu).
        next: { revalidate: 60 },
        // #10156 — borne le rendu SSR (même garde-fou que #9357) : un backend
        // injoignable ne doit jamais bloquer le build statique.
        signal: AbortSignal.timeout(8_000),
      },
    );

    if (!response.ok) {
      return null;
    }

    const payload = (await response.json()) as { data?: PublicSalonProfile };
    return payload.data ?? null;
  } catch {
    return null;
  }
}

/**
 * Créneaux réservables d'une journée (côté serveur, premier rendu).
 *
 * `null` = API indisponible ou réservation fermée — distinct d'une liste vide
 * (journée complète ou fermée), que l'UI doit afficher différemment.
 */
export async function getPublicSalonAvailability(
  slug: string,
  params: { service_id: number; date: string; staff_id?: number },
): Promise<PublicSalonSlot[] | null> {
  const query = new URLSearchParams({
    service_id: String(params.service_id),
    date: params.date,
  });

  if (params.staff_id) {
    query.set('staff_id', String(params.staff_id));
  }

  try {
    const response = await fetch(
      `${resolveBackendBaseUrl()}/public/salons/${encodeURIComponent(slug)}/availability?${query.toString()}`,
      {
        headers: { Accept: 'application/json' },
        // Les disponibilités bougent à chaque réservation : pas de cache.
        cache: 'no-store',
        // #10156 — borne l'appel : une API lente ne bloque pas le rendu.
        signal: AbortSignal.timeout(8_000),
      },
    );

    if (!response.ok) {
      return null;
    }

    const payload = (await response.json()) as { data?: PublicSalonSlot[] };
    return Array.isArray(payload.data) ? payload.data : [];
  } catch {
    return null;
  }
}
