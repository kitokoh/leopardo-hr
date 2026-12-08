/**
 * travel-manager-api.ts — contrats de la surface de PILOTAGE du responsable
 * d'agence de voyage (#10247..#10251, BC-24 TRAVEL).
 *
 * Le backend expose trois lectures agrégées sous `/travel/manager/*`. Tous les
 * montants arrivent en MINOR UNITS et sont calculés serveur : ce module ne
 * fait que typer et normaliser, jamais recalculer un montant.
 *
 * Les types sont volontairement tolérants (`string` pour les enums) : une
 * valeur inconnue renvoyée par une version plus récente du backend ne doit
 * pas casser l'écran du responsable.
 */

import { apiFetch } from '@/lib/api-client';

export type TravelAlertSeverity = 'critical' | 'warning' | 'info';

export type TravelAlert = {
  code: string;
  severity: TravelAlertSeverity | string;
  count: number;
  label: string;
  href: string;
};

export type TravelOverviewKpis = {
  date: string;
  period_days: number;
  trip_id: number | null;
  sales_today: number;
  passengers: number;
  revenue_minor: number;
  confirmed_minor: number;
  cancellations: number;
  occupancy_rate: number;
  trips_count: number;
};

export type TravelOfficeRow = {
  office_id: number | null;
  name: string;
  city: string | null;
  bookings_count: number;
  passengers_count: number;
  revenue_minor: number;
  cancellations_count: number;
};

export type TravelOverview = {
  date: string;
  period_days: number;
  kpis: TravelOverviewKpis;
  alerts: TravelAlert[];
  offices: TravelOfficeRow[];
  offices_totals: {
    bookings_count: number;
    passengers_count: number;
    revenue_minor: number;
    cancellations_count: number;
  };
};

export type TravelTeamMember = {
  employee_id: number;
  name: string;
  email: string | null;
  role: string | null;
  role_label: string | null;
  office_id: number | null;
  office_name: string | null;
  bookings_count: number;
  passengers_count: number;
  revenue_minor: number;
  cancellations_count: number;
  cancellation_rate: number;
  last_activity_at: string | null;
};

export type TravelTeam = {
  from: string;
  to: string;
  office_id: number | null;
  members: TravelTeamMember[];
  totals: {
    members_count: number;
    bookings_count: number;
    passengers_count: number;
    revenue_minor: number;
    cancellations_count: number;
  };
};

export type TravelCustomerRow = {
  id: number;
  name: string;
  email: string | null;
  phone: string | null;
  consents: { email: boolean; sms: boolean; whatsapp: boolean };
  bookings_count: number;
  passengers_count: number;
  revenue_minor: number;
};

export type TravelCorporateRow = {
  id: number;
  name: string;
  contact_email: string | null;
  credit_limit_minor: number;
  currency: string;
  is_active: boolean;
};

export type TravelLoyaltyRow = {
  id: number;
  contact_identifier: string;
  points_balance: number;
  opt_in: boolean;
};

export type TravelCustomers = {
  search: string | null;
  contacts: TravelCustomerRow[];
  contacts_total: number;
  corporate_accounts: TravelCorporateRow[];
  loyalty_accounts: TravelLoyaltyRow[];
};

/** Erreur de lecture : le message est déjà prêt à afficher. */
export class TravelApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
  ) {
    super(message);
    this.name = 'TravelApiError';
  }
}

async function readData<T>(path: string): Promise<T> {
  const res = await apiFetch(path);

  if (!res.ok) {
    throw new TravelApiError(`HTTP ${res.status}`, res.status);
  }

  const payload = (await res.json()) as { data?: T };

  if (payload.data === undefined) {
    throw new TravelApiError('Réponse sans données', res.status);
  }

  return payload.data;
}

export function fetchTravelOverview(days = 1): Promise<TravelOverview> {
  return readData<TravelOverview>(`/travel/manager/overview?days=${days}`);
}

export function fetchTravelTeam(params: {
  from?: string;
  to?: string;
  officeId?: number | null;
} = {}): Promise<TravelTeam> {
  const query = new URLSearchParams();
  if (params.from) query.set('from', params.from);
  if (params.to) query.set('to', params.to);
  if (params.officeId != null) query.set('office_id', String(params.officeId));

  const suffix = query.toString();
  return readData<TravelTeam>(`/travel/manager/team${suffix ? `?${suffix}` : ''}`);
}

export function fetchTravelCustomers(params: {
  search?: string;
  limit?: number;
} = {}): Promise<TravelCustomers> {
  const query = new URLSearchParams();
  if (params.search) query.set('search', params.search);
  if (params.limit != null) query.set('limit', String(params.limit));

  const suffix = query.toString();
  return readData<TravelCustomers>(`/travel/manager/customers${suffix ? `?${suffix}` : ''}`);
}

/** Ordre d'affichage des alertes : le critique d'abord. */
export function alertSeverityRank(severity: string): number {
  switch (severity) {
    case 'critical':
      return 0;
    case 'warning':
      return 1;
    default:
      return 2;
  }
}

/** Trie les alertes par gravité décroissante, sans muter l'entrée. */
export function sortAlerts(alerts: TravelAlert[]): TravelAlert[] {
  return [...alerts].sort((a, b) => alertSeverityRank(a.severity) - alertSeverityRank(b.severity));
}

/** Taux d'occupation en pourcentage entier, borné à [0, 100]. */
export function occupancyPercent(rate: number): number {
  if (!Number.isFinite(rate)) return 0;
  return Math.max(0, Math.min(100, Math.round(rate * 100)));
}
