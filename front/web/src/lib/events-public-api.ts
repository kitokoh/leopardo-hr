/**
 * EVT-08 (#10291) — accès serveur à l'annuaire public des événements.
 *
 * Rend les ressources publiques `/api/v1/public/events*` (EVT-04 #10287)
 * consommées par les pages SSR `/evenements` et `/evenements/{slug}` — même
 * pattern que `restaurants-public-api.ts` : appel direct à l'API Laravel
 * depuis un Server Component (aucune auth, DTO public strict, 404
 * fail-closed → `null`).
 *
 * ## Aucune donnée interne
 *
 * Le DTO public de l'API (`PublicEventResource`) n'expose ni `id`, ni
 * `company_id`, ni e-mail d'acheteur. Ce module ne fait que le relayer : il
 * n'ajoute aucun champ interne et ne lit jamais la base directement.
 *
 * Côté navigateur (billetterie, RSVP), les composants client passent par
 * `apiFetch` (proxy same-origin `/api/v1`) — pas par ce module.
 */

import { resolveBackendBaseUrl } from '@/lib/backend-url';

/**
 * Borne de temps des appels publics du module événements.
 *
 * Ces lectures se font en SSR : un fetch sans borne bloque le pré-rendu
 * jusqu'au plafond de Next (60 s) et fait échouer la page quand l'API est
 * lente. Les fonctions rendent déjà `null`/vide sur erreur réseau, donc une
 * borne courte transforme une panne en état vide honnête.
 */
export const EVENTS_FETCH_TIMEOUT_MS = 8000;

/**
 * Signal de timeout à passer à `fetch`. Une constante `AbortSignal` ne peut
 * pas être partagée entre appels : un `AbortSignal` déjà déclenché reste
 * déclenché, donc le second appel échouerait systématiquement. On fabrique
 * donc un signal neuf par requête.
 */
export function eventsFetchSignal(): AbortSignal {
  return AbortSignal.timeout(EVENTS_FETCH_TIMEOUT_MS);
}

/** Item public de l'annuaire (PublicEventResource + organisateur). */
export interface PublicEventSummary {
  slug: string;
  title: string;
  type: string;
  type_label: string;
  description: string | null;
  program: string | null;
  venue_name: string | null;
  venue_address: string | null;
  city: string | null;
  country: string | null;
  starts_at: string | null;
  ends_at: string | null;
  timezone: string | null;
  currency: string;
  cover_image_path: string | null;
  contact_phone: string | null;
  ticketing_mode: string;
  rsvp_enabled: boolean;
  is_sold_out: boolean;
  remaining_seats: number | null;
  /** Nom de l'organisateur — jamais son identifiant interne. */
  organizer?: string;
}

/** Type de billet public (PublicTicketTypeResource). */
export interface PublicEventTicketType {
  /** Index stable dans la liste servie — jamais l'id interne. */
  key: number;
  name: string;
  description: string | null;
  price_minor: number;
  price: number;
  currency: string;
  remaining: number | null;
  min_per_order: number;
  max_per_order: number;
  is_free: boolean;
  is_on_sale: boolean;
}

/** Profil public complet d'un événement (GET /public/events/{slug}). */
export interface PublicEventProfile extends PublicEventSummary {
  ticket_types: PublicEventTicketType[];
}

export interface PublicEventSearchParams {
  search?: string;
  type?: string;
  city?: string;
  limit?: number;
}

/**
 * Construit la query string de l'annuaire. Les paramètres vides sont omis :
 * `?search=&type=` n'a pas de sens et brouille les caches.
 */
export function buildEventSearchQuery(params: PublicEventSearchParams): string {
  const qs = new URLSearchParams();

  if (params.search && params.search.trim() !== '') {
    qs.set('search', params.search.trim());
  }
  if (params.type && params.type.trim() !== '') {
    qs.set('type', params.type.trim());
  }
  if (params.city && params.city.trim() !== '') {
    qs.set('city', params.city.trim());
  }
  if (typeof params.limit === 'number' && params.limit > 0) {
    qs.set('limit', String(Math.min(100, Math.floor(params.limit))));
  }

  return qs.toString();
}

/**
 * Recherche SSR de l'annuaire public. Retourne `null` sur erreur réseau/5xx
 * (la page affiche alors un état d'erreur propre — jamais de throw en SSR).
 */
export async function searchPublicEvents(
  params: PublicEventSearchParams = {},
): Promise<PublicEventSummary[] | null> {
  const qs = buildEventSearchQuery(params);

  try {
    const response = await fetch(
      `${resolveBackendBaseUrl()}/public/events${qs ? `?${qs}` : ''}`,
      {
        headers: { Accept: 'application/json' },
        // Annuaire public : cache court côté serveur (les publications sont
        // rares, la fraîcheur à la minute suffit au SEO).
        next: { revalidate: 60 },
        signal: eventsFetchSignal(),
      },
    );

    if (!response.ok) {
      return null;
    }

    const payload = (await response.json()) as { data?: PublicEventSummary[] };
    return Array.isArray(payload.data) ? payload.data : [];
  } catch {
    return null;
  }
}

/**
 * Profil public par slug — `null` = 404 fail-closed (→ `notFound()`).
 *
 * L'API répond 404 uniforme pour un slug inconnu, un brouillon, un événement
 * archivé ou un tenant sans le flag `events` : la page ne peut donc pas
 * distinguer ces cas, et c'est voulu (aucune énumération possible).
 */
export async function getPublicEvent(slug: string): Promise<PublicEventProfile | null> {
  try {
    const response = await fetch(
      `${resolveBackendBaseUrl()}/public/events/${encodeURIComponent(slug)}`,
      {
        headers: { Accept: 'application/json' },
        next: { revalidate: 60 },
        signal: eventsFetchSignal(),
      },
    );

    if (!response.ok) {
      return null;
    }

    const payload = (await response.json()) as { data?: PublicEventProfile };
    return payload.data ?? null;
  } catch {
    return null;
  }
}

/**
 * Slugs publics pour le sitemap — best-effort : une API indisponible ne casse
 * JAMAIS le sitemap (retour vide). Seuls les événements publiés sont servis
 * par l'annuaire, donc seuls ceux-là sont indexables (EVT-08).
 */
export async function getAllPublicEventSlugs(limit = 100): Promise<string[]> {
  const events = await searchPublicEvents({ limit });

  if (!events) {
    return [];
  }

  return events.map((event) => event.slug).filter((slug): slug is string => Boolean(slug));
}
