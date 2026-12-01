/**
 * salon-api.ts — client typé de la verticale SalonManager (SALON-001).
 *
 * Consomme l'API tenant `/salon-manager/*` (contrat :
 * `api/routes/modules/salon_manager.php`, spec
 * `docs/specifications/SALONMANAGER_SOLUTION.md`) via `apiFetch` (proxy
 * same-origin `/api/v1`, cookie httpOnly — même pattern que
 * health/travel/restaurant). Le feature flag tenant `salonmanager` est
 * fail-closed côté serveur : solution inactive → 403 SALON_SOLUTION_INACTIVE.
 *
 * La surface PUBLIQUE (`/public/salons/{slug}`) n'est pas ici : elle est
 * consommée par les pages publiques, sans authentification.
 */

import { apiFetch } from '@/lib/api-client';

const BASE = '/salon-manager';

// ─────────────────────────────────────────────────────────────────────────────
// Types (miroir du modèle de données SALON-001)
// ─────────────────────────────────────────────────────────────────────────────

export type ServiceCategory = 'hair' | 'beauty' | 'care' | 'other';

export type SalonService = {
  id: number;
  code: string;
  name: string;
  category: ServiceCategory;
  duration_minutes: number;
  buffer_minutes: number;
  blocked_minutes: number;
  price: number | string;
  currency: string;
  description?: string | null;
  active: boolean;
};

export type StaffRole = 'manager' | 'stylist' | 'esthetician' | 'assistant';

export type SalonStaff = {
  id: number;
  employee_id?: number | null;
  display_name: string;
  role: StaffRole;
  color?: string | null;
  phone?: string | null;
  active: boolean;
};

export type ClientStatus = 'active' | 'archived';

export type SalonClient = {
  id: number;
  reference: string;
  full_name: string;
  phone?: string | null;
  email?: string | null;
  birth_date?: string | null;
  notes?: string | null;
  preferred_staff_id?: number | null;
  status: ClientStatus;
  recent_appointments?: {
    id: number;
    starts_at: string;
    status: AppointmentStatus;
    service_id: number;
    staff_id: number;
    price: number | string;
  }[];
};

export type AppointmentStatus =
  | 'requested'
  | 'confirmed'
  | 'checked_in'
  | 'completed'
  | 'cancelled'
  | 'no_show';

export type AppointmentSource = 'staff' | 'online';

export type SalonAppointment = {
  id: number;
  client_id: number;
  staff_id: number;
  service_id: number;
  starts_at: string;
  ends_at: string;
  status: AppointmentStatus;
  source: AppointmentSource;
  price: number | string;
  currency: string;
  notes?: string | null;
  cancellation_reason?: string | null;
  allowed_transitions: AppointmentStatus[];
};

export type SalonOpeningHour = {
  id: number;
  weekday: number;
  staff_id?: number | null;
  is_closed: boolean;
  opens_at?: string | null;
  closes_at?: string | null;
};

export type SalonSlot = {
  starts_at: string;
  ends_at: string;
  staff_id: number;
};

export type SalonPublicProfile = {
  enabled: boolean;
  booking_enabled: boolean;
  public_slug?: string | null;
  public_name?: string | null;
  public_city?: string | null;
  public_address?: string | null;
  public_phone?: string | null;
  public_description?: string | null;
  lead_time_minutes: number;
  max_days_ahead: number;
  publicly_visible: boolean;
  public_url?: string | null;
};

export type SalonDashboard = {
  today: {
    date: string;
    appointments: number;
    expected_revenue: number;
    by_status: Record<string, number>;
  };
  month: {
    from: string;
    completed_appointments: number;
    revenue: number;
    no_show: number;
    revenue_by_service: { service_id: number; count: number; revenue: number }[];
    revenue_by_staff: { staff_id: number; count: number; revenue: number }[];
  };
  catalogue: {
    active_services: number;
    active_staff: number;
    active_clients: number;
  };
};

export type Paginated<T> = {
  data: T[];
  meta?: { current_page?: number; last_page?: number; per_page?: number; total?: number };
};

// ─────────────────────────────────────────────────────────────────────────────
// Helpers bas niveau
// ─────────────────────────────────────────────────────────────────────────────

async function request<T>(endpoint: string, options: RequestInit = {}): Promise<T> {
  const res = await apiFetch(`${BASE}${endpoint}`, options);
  if (!res.ok) {
    const payload = (await res.json().catch(() => ({}))) as { message?: string };
    throw new Error(payload.message || `HTTP ${res.status}`);
  }
  if (res.status === 204) {
    return undefined as T;
  }
  return (await res.json()) as T;
}

function query(params: Record<string, string | number | boolean | undefined>): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== '') {
      search.set(key, String(value));
    }
  }
  const qs = search.toString();
  return qs ? `?${qs}` : '';
}

function unwrap<T>(payload: { data?: T } | T): T {
  if (payload && typeof payload === 'object' && 'data' in (payload as Record<string, unknown>)) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}

// ─────────────────────────────────────────────────────────────────────────────
// Tableau de bord
// ─────────────────────────────────────────────────────────────────────────────

export async function getSalonDashboard(): Promise<SalonDashboard> {
  return unwrap(await request<{ data?: SalonDashboard }>('/dashboard'));
}

// ─────────────────────────────────────────────────────────────────────────────
// Prestations & tarifs
// ─────────────────────────────────────────────────────────────────────────────

export type ServiceInput = {
  code: string;
  name: string;
  category: ServiceCategory;
  duration_minutes: number;
  buffer_minutes?: number;
  price: number;
  currency?: string;
  description?: string;
  active?: boolean;
};

export async function listServices(params: { active_only?: boolean; category?: ServiceCategory } = {}): Promise<SalonService[]> {
  return unwrap(await request<{ data?: SalonService[] }>(`/services${query(params)}`)) ?? [];
}

export async function createService(input: ServiceInput): Promise<SalonService> {
  return unwrap(await request<{ data?: SalonService }>('/services', { method: 'POST', body: JSON.stringify(input) }));
}

export async function updateService(id: number, input: Partial<ServiceInput>): Promise<SalonService> {
  return unwrap(
    await request<{ data?: SalonService }>(`/services/${id}`, { method: 'PUT', body: JSON.stringify(input) }),
  );
}

export async function deleteService(id: number): Promise<void> {
  await request<unknown>(`/services/${id}`, { method: 'DELETE' });
}

// ─────────────────────────────────────────────────────────────────────────────
// Équipe
// ─────────────────────────────────────────────────────────────────────────────

export type StaffInput = {
  display_name: string;
  role: StaffRole;
  employee_id?: number | null;
  color?: string;
  phone?: string;
  active?: boolean;
};

export async function listStaff(params: { active_only?: boolean } = {}): Promise<SalonStaff[]> {
  return unwrap(await request<{ data?: SalonStaff[] }>(`/staff${query(params)}`)) ?? [];
}

export async function createStaff(input: StaffInput): Promise<SalonStaff> {
  return unwrap(await request<{ data?: SalonStaff }>('/staff', { method: 'POST', body: JSON.stringify(input) }));
}

export async function updateStaff(id: number, input: Partial<StaffInput>): Promise<SalonStaff> {
  return unwrap(await request<{ data?: SalonStaff }>(`/staff/${id}`, { method: 'PUT', body: JSON.stringify(input) }));
}

export async function deleteStaff(id: number): Promise<void> {
  await request<unknown>(`/staff/${id}`, { method: 'DELETE' });
}

// ─────────────────────────────────────────────────────────────────────────────
// Horaires
// ─────────────────────────────────────────────────────────────────────────────

export async function listOpeningHours(params: { staff_id?: number; salon_only?: boolean } = {}): Promise<SalonOpeningHour[]> {
  return unwrap(await request<{ data?: SalonOpeningHour[] }>(`/opening-hours${query(params)}`)) ?? [];
}

export async function saveOpeningHour(input: {
  weekday: number;
  staff_id?: number | null;
  is_closed: boolean;
  opens_at?: string | null;
  closes_at?: string | null;
}): Promise<SalonOpeningHour> {
  return unwrap(
    await request<{ data?: SalonOpeningHour }>('/opening-hours', { method: 'POST', body: JSON.stringify(input) }),
  );
}

export async function deleteOpeningHour(id: number): Promise<void> {
  await request<unknown>(`/opening-hours/${id}`, { method: 'DELETE' });
}

// ─────────────────────────────────────────────────────────────────────────────
// Clients
// ─────────────────────────────────────────────────────────────────────────────

export type ClientInput = {
  full_name: string;
  phone?: string;
  email?: string;
  birth_date?: string;
  notes?: string;
  preferred_staff_id?: number | null;
  status?: ClientStatus;
};

export async function listClients(
  params: { q?: string; contact?: string; status?: ClientStatus; page?: number; per_page?: number } = {},
): Promise<Paginated<SalonClient>> {
  const payload = await request<Paginated<SalonClient> | SalonClient[]>(`/clients${query({ per_page: 25, ...params })}`);
  return Array.isArray(payload) ? { data: payload } : payload;
}

export async function getClient(id: number): Promise<SalonClient> {
  return unwrap(await request<{ data?: SalonClient }>(`/clients/${id}`));
}

export async function createClient(input: ClientInput): Promise<SalonClient> {
  return unwrap(await request<{ data?: SalonClient }>('/clients', { method: 'POST', body: JSON.stringify(input) }));
}

export async function updateClient(id: number, input: Partial<ClientInput>): Promise<SalonClient> {
  return unwrap(await request<{ data?: SalonClient }>(`/clients/${id}`, { method: 'PUT', body: JSON.stringify(input) }));
}

/** Archivage logique — jamais de suppression physique (donnée personnelle). */
export async function archiveClient(id: number): Promise<SalonClient> {
  return unwrap(await request<{ data?: SalonClient }>(`/clients/${id}`, { method: 'DELETE' }));
}

// ─────────────────────────────────────────────────────────────────────────────
// Agenda & rendez-vous
// ─────────────────────────────────────────────────────────────────────────────

export type AppointmentInput = {
  client_id: number;
  staff_id: number;
  service_id: number;
  starts_at: string;
  notes?: string;
};

export async function listAppointments(
  params: {
    date?: string;
    from?: string;
    to?: string;
    staff_id?: number;
    client_id?: number;
    status?: AppointmentStatus;
    page?: number;
    per_page?: number;
  } = {},
): Promise<Paginated<SalonAppointment>> {
  const payload = await request<Paginated<SalonAppointment> | SalonAppointment[]>(
    `/appointments${query({ per_page: 100, ...params })}`,
  );
  return Array.isArray(payload) ? { data: payload } : payload;
}

export async function createAppointment(input: AppointmentInput): Promise<SalonAppointment> {
  return unwrap(
    await request<{ data?: SalonAppointment }>('/appointments', { method: 'POST', body: JSON.stringify(input) }),
  );
}

export async function transitionAppointment(
  id: number,
  status: AppointmentStatus,
  cancellationReason?: string,
): Promise<SalonAppointment> {
  return unwrap(
    await request<{ data?: SalonAppointment }>(`/appointments/${id}/status`, {
      method: 'PATCH',
      body: JSON.stringify({ status, cancellation_reason: cancellationReason }),
    }),
  );
}

export async function getAvailability(params: {
  service_id: number;
  date: string;
  staff_id?: number;
}): Promise<SalonSlot[]> {
  return unwrap(await request<{ data?: SalonSlot[] }>(`/appointments/availability${query(params)}`)) ?? [];
}

/**
 * Transitions valides (spec §4) — miroir de `SalonAppointmentService`.
 * Le serveur reste l'autorité : une transition refusée renvoie 422
 * SALON_INVALID_TRANSITION.
 */
export const APPOINTMENT_TRANSITIONS: Record<AppointmentStatus, AppointmentStatus[]> = {
  requested: ['confirmed', 'cancelled'],
  confirmed: ['checked_in', 'cancelled', 'no_show'],
  checked_in: ['completed'],
  completed: [],
  cancelled: [],
  no_show: [],
};

// ─────────────────────────────────────────────────────────────────────────────
// Vitrine publique
// ─────────────────────────────────────────────────────────────────────────────

export async function getPublicProfile(): Promise<SalonPublicProfile> {
  return unwrap(await request<{ data?: SalonPublicProfile }>('/public-profile'));
}

export async function updatePublicProfile(input: Partial<SalonPublicProfile>): Promise<SalonPublicProfile> {
  return unwrap(
    await request<{ data?: SalonPublicProfile }>('/public-profile', {
      method: 'PUT',
      body: JSON.stringify(input),
    }),
  );
}
