/**
 * FUEL-MGR (#10168..#10172) — accès données commun aux surfaces responsable
 * de la verticale station-service (BC-15).
 *
 * Toutes les fonctions lisent l'API réelle `/fuel-station/*` (module
 * `App\Modules\FuelStation`, ~130 routes déjà livrées). Aucune donnée n'est
 * simulée : une collection inaccessible renvoie `[]` et l'appelant affiche un
 * état vide honnête, jamais un chiffre inventé.
 */

import { apiFetch } from '@/lib/api-client';

export type Paginated<T> = { data: T[]; meta?: { total?: number; last_page?: number } };

/** Lit une collection paginée ; renvoie `[]` si l'endpoint échoue. */
export async function readCollection<T>(path: string): Promise<T[]> {
  try {
    const res = await apiFetch(path);
    if (!res.ok) {
      return [];
    }
    const payload = (await res.json()) as { data?: T[] };
    return Array.isArray(payload.data) ? payload.data : [];
  } catch {
    return [];
  }
}

/** Lit un objet unique (`{ data: {...} }`) ; renvoie `null` en cas d'échec. */
export async function readObject<T>(path: string): Promise<T | null> {
  try {
    const res = await apiFetch(path);
    if (!res.ok) {
      return null;
    }
    const payload = (await res.json()) as { data?: T };
    return payload.data ?? null;
  } catch {
    return null;
  }
}

/**
 * Extrait le message d'erreur d'une réponse API.
 *
 * Le backend renvoie `{ message, errors? }` ; on préfère le premier message de
 * validation quand il existe (plus précis qu'un « The given data was invalid »).
 */
export async function readApiError(res: Response, fallback: string): Promise<string> {
  try {
    const payload = (await res.json()) as {
      message?: string;
      errors?: Record<string, string[]>;
    };
    if (payload.errors) {
      const first = Object.values(payload.errors).flat().find((m) => typeof m === 'string' && m !== '');
      if (first) {
        return first;
      }
    }
    if (typeof payload.message === 'string' && payload.message !== '') {
      return payload.message;
    }
    return fallback;
  } catch {
    return fallback;
  }
}

/** Clé d'idempotence : un rejeu ne crée jamais de doublon côté serveur. */
export function idempotencyKey(prefix: string): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return `${prefix}-${crypto.randomUUID()}`;
  }
  return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
}

/** Date du jour au format `YYYY-MM-DD` (fuseau local du navigateur). */
export function todayIso(): string {
  const now = new Date();
  const offset = now.getTimezoneOffset() * 60_000;
  return new Date(now.getTime() - offset).toISOString().slice(0, 10);
}

/** Premier jour du mois courant, `YYYY-MM-DD`. */
export function monthStartIso(): string {
  return `${todayIso().slice(0, 8)}01`;
}

/** Formate un montant en unité majeure, sans inventer de devise. */
export function formatAmount(value: number | string | null | undefined, currency?: string | null): string {
  const numeric = typeof value === 'string' ? Number(value) : value;
  if (numeric === null || numeric === undefined || Number.isNaN(numeric)) {
    return '—';
  }
  const formatted = numeric.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return currency ? `${formatted} ${currency}` : formatted;
}

/** Formate une quantité (litres) avec 3 décimales maximum. */
export function formatQuantity(value: number | string | null | undefined): string {
  const numeric = typeof value === 'string' ? Number(value) : value;
  if (numeric === null || numeric === undefined || Number.isNaN(numeric)) {
    return '—';
  }
  return numeric.toLocaleString(undefined, { maximumFractionDigits: 3 });
}

/** Formate un horodatage ISO en date/heure locale courte. */
export function formatDateTime(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '—';
  }
  return date.toLocaleString(undefined, {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
}

/** Formate une heure `HH:MM:SS` renvoyée par l'API en `HH:MM`. */
export function formatTime(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }
  return value.slice(0, 5);
}

/* ------------------------------------------------------------------------- */
/* Types partagés (miroir des payloads contrôleurs)                          */
/* ------------------------------------------------------------------------- */

export type FuelStationOption = { id: number; code?: string; name: string; currency?: string | null };

export type FuelIncident = {
  id: number;
  station_id: number | null;
  equipment_type: string | null;
  equipment_id: number | null;
  severity: string;
  category: string;
  status: string;
  title: string;
  description: string | null;
  reported_by: number | null;
  assigned_to: number | null;
  occurred_at: string;
  resolved_at: string | null;
  resolution_notes: string | null;
  closed_at: string | null;
  created_at: string | null;
};

export type FuelMaintenanceTask = {
  id: number;
  station_id: number | null;
  incident_id: number | null;
  title: string;
  description_redacted: string | null;
  task_type: string | null;
  priority: string | null;
  status: string;
  assigned_to: number | null;
  due_at: string | null;
  completed_at: string | null;
  created_at: string | null;
};

export type FuelAlert = {
  id: number;
  station_id: number | null;
  event_type: string;
  severity: string;
  alert_key: string | null;
  payload: Record<string, unknown> | null;
  status: string;
  resolved_at: string | null;
  created_at: string | null;
};

export type FuelNotificationPreference = {
  id: number;
  station_id: number | null;
  event_type: string;
  channel: string;
  enabled: boolean;
};

export type FuelTankLevel = {
  id: number;
  station_id: number;
  station_code: string | null;
  code: string;
  product_type: string;
  capacity_minor: number;
  current_level_minor: number;
  status: string;
  fill_ratio: number;
};

export type FuelCashSession = {
  id: number;
  station_id: number | null;
  opened_by: number | null;
  opened_at: string | null;
  closed_at: string | null;
  opening_balance: number | string | null;
  closing_balance: number | string | null;
  expected_balance: number | string | null;
  variance: number | string | null;
  status: string;
  approved_at: string | null;
  movements_count: number | null;
};

export type FuelDailySales = {
  station_id: number | null;
  date: string;
  sales_count: number;
  total_amount: number;
  total_quantity: number;
  average_basket: number;
  top_products: Record<string, { quantity: number; amount: number; sales: number }>;
  generated_at: string;
};

export type FuelShiftSummary = {
  shift_id?: number;
  date?: string;
  assignments_count?: number;
  sales_count?: number;
  total_amount?: number;
  total_quantity?: number;
  cash_sessions?: number;
  variance_total?: number;
  [key: string]: unknown;
};

export type FuelMeterAnomaly = {
  meter_id?: number;
  pump_id?: number;
  station_id?: number;
  interval_id?: number;
  reason?: string;
  delta?: number;
  detected_at?: string;
  [key: string]: unknown;
};

export type FuelStationComparisonRow = {
  station_id: number;
  station_name?: string | null;
  station_code?: string | null;
  sales_count?: number;
  total_amount?: number;
  total_quantity?: number;
  variance_total?: number;
  [key: string]: unknown;
};

export type FuelPresenceRow = {
  employee_id: number;
  status: string;
  check_in: string | null;
  check_out: string | null;
  hours_worked: number | null;
  late_minutes: number;
  outside_shift: boolean;
  assignment_id?: number;
  employee?: { id: number | null; first_name: string | null; last_name: string | null } | null;
};

export type FuelShiftPresence = {
  shift_id: number;
  date: string;
  presence: FuelPresenceRow[];
};

/** Libellé d'un employé depuis un payload `{ first_name, last_name }`. */
export function employeeLabel(employee: { first_name?: string | null; last_name?: string | null } | null | undefined): string {
  if (!employee) {
    return '—';
  }
  const label = [employee.first_name, employee.last_name].filter(Boolean).join(' ').trim();
  return label === '' ? '—' : label;
}
