/**
 * Client API de la verticale Salon (#10243, #10244).
 *
 * Toutes les requêtes passent par `apiFetch` (proxy same-origin `/api/v1`,
 * cookie httpOnly) — aucun token n'est manipulé côté JS.
 *
 * Deux surfaces :
 *   - publique : `/public/salon/{slug}/…` (vitrine, créneaux, réservation) ;
 *   - client   : `/salon/me/{slug}/…` (guard user_api) ;
 *   - salon    : `/salon/…` (guard sanctum + tenant).
 */

import { apiFetch } from '@/lib/api-client';

export type SalonPublic = {
  slug: string;
  name: string;
  address: string | null;
  phone: string | null;
  email: string | null;
  description: string | null;
  timezone: string;
  currency: string;
  cover_image_url: string | null;
};

export type SalonService = {
  id: number;
  name: string;
  description: string | null;
  duration_min: number;
  price_cents: number;
  active?: boolean;
  sort_order?: number;
};

export type SalonStaff = {
  id: number;
  name: string;
  title: string | null;
  bio: string | null;
  color: string;
  active?: boolean;
  user_id?: number | null;
};

export type SalonHour = {
  weekday: number;
  open_min: number;
  close_min: number;
  closed: boolean;
};

export type SalonSlot = {
  start_at: string;
  end_at: string;
  staff_id: number;
};

export type SalonAppointmentStatus =
  | 'pending'
  | 'confirmed'
  | 'completed'
  | 'cancelled'
  | 'no_show';

export type SalonAppointment = {
  id: number;
  status: SalonAppointmentStatus;
  start_at: string;
  end_at: string;
  price_cents: number;
  client_name?: string;
  client_phone?: string | null;
  client_user_id?: number | null;
  notes?: string | null;
  created_by?: 'client' | 'salon';
  service: { id: number; name: string; duration_min?: number } | null;
  staff: { id: number; name: string; color?: string } | null;
};

export type SalonClientSummary = {
  user_id: number;
  full_name: string;
  phone: string | null;
  visits: number;
  last_visit: string | null;
  revenue_cents: number;
};

export type SalonClientDetail = {
  user_id: number;
  full_name: string;
  phone: string | null;
  visits: number;
  revenue_cents: number;
  appointments: SalonAppointment[];
  notes: { id: number; body: string; created_at: string | null }[];
};

export type SalonDashboard = {
  timezone: string;
  currency: string;
  today: {
    date: string;
    appointments_count: number;
    revenue_cents: number;
    fill_rate: number;
    booked_minutes: number;
    open_minutes: number;
  };
  week: { appointments_count: number; revenue_cents: number };
  new_clients_30d: number;
  today_appointments: SalonAppointment[];
  upcoming: SalonAppointment[];
};

type Envelope<T> = { data: T };

// ── Public ────────────────────────────────────────────────────────────────

export async function fetchSalonPublic(slug: string) {
  const res = await apiFetch(`/public/salon/${slug}`);
  const body = (await res.json()) as Envelope<{
    salon: SalonPublic;
    services: SalonService[];
    staff: SalonStaff[];
    hours: SalonHour[];
  }>;
  return body.data;
}

export async function fetchSalonAvailability(
  slug: string,
  params: { service_id: number; date: string; staff_id?: number | null },
) {
  const query = new URLSearchParams({
    service_id: String(params.service_id),
    date: params.date,
  });
  if (params.staff_id) query.set('staff_id', String(params.staff_id));

  const res = await apiFetch(`/public/salon/${slug}/availability?${query.toString()}`);
  const body = (await res.json()) as Envelope<{
    date: string;
    service_id: number;
    duration_min: number;
    slots: SalonSlot[];
  }>;
  return body.data;
}

export async function createSalonBooking(
  slug: string,
  payload: {
    service_id: number;
    staff_id: number;
    start_at: string;
    client_name: string;
    client_phone?: string | null;
    client_email?: string | null;
    notes?: string | null;
  },
) {
  const res = await apiFetch(`/public/salon/${slug}/appointments`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function joinSalon(slug: string, payload: { full_name?: string; phone?: string }) {
  const res = await apiFetch(`/public/salon/${slug}/join`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<{ salon: { slug: string; name: string }; role: string; full_name: string }>;
  return body.data;
}

// ── Espace client ─────────────────────────────────────────────────────────

export type SalonMembership = {
  slug: string;
  name: string;
  role: string;
  timezone: string;
  currency: string;
};

/** Salons auxquels le client connecté est rattaché. */
export async function fetchMySalons() {
  const res = await apiFetch('/salon/me/salons');
  const body = (await res.json()) as Envelope<SalonMembership[]>;
  return body.data;
}

export async function fetchClientContext(slug: string) {
  const res = await apiFetch(`/salon/me/${slug}/context`);
  const body = (await res.json()) as Envelope<{
    salon: { slug: string; name: string; timezone: string; currency: string };
    role: string | null;
    profile: { full_name: string; phone: string | null } | null;
  }>;
  return body.data;
}

export async function fetchMyAppointments(slug: string, scope?: 'upcoming' | 'past') {
  const query = scope ? `?scope=${scope}` : '';
  const res = await apiFetch(`/salon/me/${slug}/appointments${query}`);
  const body = (await res.json()) as Envelope<SalonAppointment[]>;
  return body.data;
}

export async function cancelMyAppointment(slug: string, id: number) {
  const res = await apiFetch(`/salon/me/${slug}/appointments/${id}/cancel`, { method: 'POST' });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function fetchRescheduleSlots(slug: string, id: number, date: string) {
  const res = await apiFetch(`/salon/me/${slug}/appointments/${id}/slots?date=${date}`);
  const body = (await res.json()) as Envelope<{ date: string; slots: SalonSlot[] }>;
  return body.data;
}

export async function rescheduleMyAppointment(slug: string, id: number, start_at: string) {
  const res = await apiFetch(`/salon/me/${slug}/appointments/${id}/reschedule`, {
    method: 'POST',
    body: JSON.stringify({ start_at }),
  });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function fetchMySalonProfile(slug: string) {
  const res = await apiFetch(`/salon/me/${slug}/profile`);
  const body = (await res.json()) as Envelope<{ full_name: string; phone: string | null; email: string }>;
  return body.data;
}

export async function updateMySalonProfile(slug: string, payload: { full_name: string; phone?: string | null }) {
  const res = await apiFetch(`/salon/me/${slug}/profile`, {
    method: 'PUT',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<{ full_name: string; phone: string | null; email: string }>;
  return body.data;
}

// ── Espace salon ──────────────────────────────────────────────────────────

export async function fetchSalonDashboard() {
  const res = await apiFetch('/salon/dashboard');
  const body = (await res.json()) as Envelope<SalonDashboard>;
  return body.data;
}

export async function fetchSalonAgenda(params: { from?: string; to?: string; staff_id?: number }) {
  const query = new URLSearchParams();
  if (params.from) query.set('from', params.from);
  if (params.to) query.set('to', params.to);
  if (params.staff_id) query.set('staff_id', String(params.staff_id));

  const res = await apiFetch(`/salon/agenda?${query.toString()}`);
  const body = (await res.json()) as Envelope<SalonAppointment[]>;
  return body.data;
}

export async function createSalonAppointment(payload: {
  service_id: number;
  staff_id: number;
  start_at: string;
  client_name: string;
  client_phone?: string | null;
  client_email?: string | null;
  notes?: string | null;
}) {
  const res = await apiFetch('/salon/appointments', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function transitionSalonAppointment(id: number, status: SalonAppointmentStatus) {
  const res = await apiFetch(`/salon/appointments/${id}/status`, {
    method: 'POST',
    body: JSON.stringify({ status }),
  });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function rescheduleSalonAppointment(
  id: number,
  payload: { start_at: string; staff_id?: number | null },
) {
  const res = await apiFetch(`/salon/appointments/${id}/reschedule`, {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<SalonAppointment>;
  return body.data;
}

export async function fetchSalonClients(q?: string) {
  const query = q ? `?q=${encodeURIComponent(q)}` : '';
  const res = await apiFetch(`/salon/clients${query}`);
  const body = (await res.json()) as Envelope<SalonClientSummary[]>;
  return body.data;
}

export async function fetchSalonClientDetail(userId: number) {
  const res = await apiFetch(`/salon/clients/${userId}`);
  const body = (await res.json()) as Envelope<SalonClientDetail>;
  return body.data;
}

export async function addSalonClientNote(userId: number, body: string) {
  const res = await apiFetch(`/salon/clients/${userId}/notes`, {
    method: 'POST',
    body: JSON.stringify({ body }),
  });
  const payload = (await res.json()) as Envelope<{ id: number; body: string; created_at: string | null }>;
  return payload.data;
}

export async function fetchSalonServices() {
  const res = await apiFetch('/salon/services');
  const body = (await res.json()) as Envelope<SalonService[]>;
  return body.data;
}

export async function saveSalonService(payload: Partial<SalonService> & { name: string; duration_min: number; price_cents: number }, id?: number) {
  const res = await apiFetch(id ? `/salon/services/${id}` : '/salon/services', {
    method: id ? 'PUT' : 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<SalonService>;
  return body.data;
}

export async function deleteSalonService(id: number) {
  await apiFetch(`/salon/services/${id}`, { method: 'DELETE' });
}

export async function fetchSalonStaff() {
  const res = await apiFetch('/salon/staff');
  const body = (await res.json()) as Envelope<SalonStaff[]>;
  return body.data;
}

export async function saveSalonStaff(payload: Partial<SalonStaff> & { name: string }, id?: number) {
  const res = await apiFetch(id ? `/salon/staff/${id}` : '/salon/staff', {
    method: id ? 'PUT' : 'POST',
    body: JSON.stringify(payload),
  });
  const body = (await res.json()) as Envelope<SalonStaff>;
  return body.data;
}

export async function deleteSalonStaff(id: number) {
  await apiFetch(`/salon/staff/${id}`, { method: 'DELETE' });
}

export async function fetchSalonInvites() {
  const res = await apiFetch('/salon/invites');
  const body = (await res.json()) as Envelope<
    { id: number; email: string; name: string; role: string; accepted_at: string | null; created_at: string | null }[]
  >;
  return body.data;
}

export async function createSalonInvite(payload: { email: string; name: string }) {
  const res = await apiFetch('/salon/invites', { method: 'POST', body: JSON.stringify(payload) });
  const body = (await res.json()) as Envelope<{ id: number; email: string; name: string; role: string }> & { notice?: string };
  return body;
}

export async function deleteSalonInvite(id: number) {
  await apiFetch(`/salon/invites/${id}`, { method: 'DELETE' });
}

export async function fetchSalonHours() {
  const res = await apiFetch('/salon/hours');
  const body = (await res.json()) as Envelope<SalonHour[]>;
  return body.data;
}

export async function saveSalonHours(hours: SalonHour[]) {
  const res = await apiFetch('/salon/hours', { method: 'PUT', body: JSON.stringify({ hours }) });
  const body = (await res.json()) as Envelope<SalonHour[]>;
  return body.data;
}

export async function fetchSalonTimeOff() {
  const res = await apiFetch('/salon/time-off');
  const body = (await res.json()) as Envelope<
    { id: number; staff_id: number | null; start_at: string; end_at: string; reason: string | null }[]
  >;
  return body.data;
}

export async function createSalonTimeOff(payload: {
  staff_id?: number | null;
  start_at: string;
  end_at: string;
  reason?: string | null;
}) {
  const res = await apiFetch('/salon/time-off', { method: 'POST', body: JSON.stringify(payload) });
  const body = (await res.json()) as Envelope<{ id: number }>;
  return body.data;
}

export async function deleteSalonTimeOff(id: number) {
  await apiFetch(`/salon/time-off/${id}`, { method: 'DELETE' });
}

export async function fetchSalonSettings() {
  const res = await apiFetch('/salon/settings');
  const body = (await res.json()) as Envelope<SalonPublic>;
  return body.data;
}

export async function saveSalonSettings(payload: Partial<SalonPublic> & { name: string }) {
  const res = await apiFetch('/salon/settings', { method: 'PUT', body: JSON.stringify(payload) });
  const body = (await res.json()) as Envelope<{ name: string; slug: string }>;
  return body.data;
}

// ── Helpers d'affichage ───────────────────────────────────────────────────

export const STATUS_LABELS: Record<SalonAppointmentStatus, string> = {
  pending: 'En attente',
  confirmed: 'Confirmé',
  completed: 'Terminé',
  cancelled: 'Annulé',
  no_show: 'Absent',
};

export const STATUS_CLASSES: Record<SalonAppointmentStatus, string> = {
  pending: 'bg-amber-100 text-amber-900 ring-amber-200',
  confirmed: 'bg-emerald-100 text-emerald-900 ring-emerald-200',
  completed: 'bg-stone-200 text-stone-800 ring-stone-300',
  cancelled: 'bg-rose-100 text-rose-900 ring-rose-200',
  no_show: 'bg-orange-100 text-orange-900 ring-orange-200',
};

export const WEEKDAYS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

export function formatPrice(cents: number, currency = 'EUR'): string {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency }).format(cents / 100);
}

export function formatTime(iso: string, timezone?: string): string {
  return new Intl.DateTimeFormat('fr-FR', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: timezone,
  }).format(new Date(iso));
}

export function formatDate(iso: string, timezone?: string): string {
  return new Intl.DateTimeFormat('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    timeZone: timezone,
  }).format(new Date(iso));
}

export function formatDateShort(iso: string, timezone?: string): string {
  return new Intl.DateTimeFormat('fr-FR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    timeZone: timezone,
  }).format(new Date(iso));
}

export function minutesToLabel(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return m === 0 ? `${h}h` : `${h}h${String(m).padStart(2, '0')}`;
}

export function todayIso(timezone?: string): string {
  if (timezone) {
    const parts = new Intl.DateTimeFormat('en-CA', {
      timeZone: timezone,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).formatToParts(new Date());
    const part = (type: string) => parts.find((item) => item.type === type)?.value ?? '';
    return `${part('year')}-${part('month')}-${part('day')}`;
  }
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

export function addDaysIso(iso: string, days: number): string {
  const [year, month, day] = iso.split('-').map(Number);
  const date = new Date(Date.UTC(year, month - 1, day + days));
  return date.toISOString().slice(0, 10);
}
