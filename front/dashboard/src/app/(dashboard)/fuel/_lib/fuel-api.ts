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

export type PaginationMeta = {
  current_page: number;
  last_page: number;
  total: number;
  per_page?: number;
};

export type Paginated<T> = { data: T[]; meta?: PaginationMeta };

/** Méta de pagination vide — jamais `undefined` dans un composant. */
export const EMPTY_PAGINATION: PaginationMeta = { current_page: 1, last_page: 1, total: 0 };

/** Métadonnées de pagination renvoyées par l'API Laravel. */
export type CollectionMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

/** Page d'une collection : les lignes ET le bloc `meta` que l'API renvoie déjà. */
export type CollectionPage<T> = { data: T[]; meta: CollectionMeta };

const EMPTY_META: CollectionMeta = { current_page: 1, last_page: 1, per_page: 0, total: 0 };

/**
 * Lit une collection paginée en conservant `meta` (FUEL-MGR-08 #10254).
 *
 * `readCollection` jetait le bloc `meta` : une liste plafonnée à `per_page=100`
 * faisait donc disparaître silencieusement les lignes plus anciennes, et un
 * responsable cherchant un incident de la semaine dernière concluait qu'il
 * n'existait pas. Ici `meta` est rendu à l'appelant, qui peut paginer.
 */
export async function readCollectionPage<T>(path: string): Promise<CollectionPage<T>> {
  try {
    const res = await apiFetch(path);
    if (!res.ok) {
      return { data: [], meta: EMPTY_META };
    }
    const payload = (await res.json()) as {
      data?: T[];
      meta?: Partial<CollectionMeta> & { current_page?: number; last_page?: number };
    };
    const data = Array.isArray(payload.data) ? payload.data : [];
    const meta = payload.meta ?? {};
    return {
      data,
      meta: {
        current_page: Number(meta.current_page ?? 1) || 1,
        last_page: Math.max(1, Number(meta.last_page ?? 1) || 1),
        per_page: Number(meta.per_page ?? data.length) || data.length,
        total: Number(meta.total ?? data.length) || data.length,
      },
    };
  } catch {
    return { data: [], meta: EMPTY_META };
  }
}

/** Lit une collection paginée ; renvoie `[]` si l'endpoint échoue. */
export async function readCollection<T>(path: string): Promise<T[]> {
  const page = await readCollectionPage<T>(path);
  return page.data;
}

/**
 * Lit une collection paginée **avec son bloc `meta`**.
 *
 * FUEL-MGR-08 (#10254) — l'API renvoie `{ data, meta: { current_page,
 * last_page, total } }` et les listes de travail jetaient ce `meta` : au-delà
 * de `per_page` lignes, les plus anciennes disparaissaient de l'écran sans que
 * rien ne le signale. On expose donc la page complète.
 *
 * Un échec renvoie une page vide (`data: []`, `meta` vide) : l'appelant affiche
 * un état vide honnête, jamais un chiffre inventé.
 */
export async function readCollectionPage<T>(path: string): Promise<Paginated<T>> {
  try {
    const res = await apiFetch(path);
    if (!res.ok) {
      return { data: [], meta: { ...EMPTY_PAGINATION } };
    }
    const payload = (await res.json()) as { data?: T[]; meta?: Partial<PaginationMeta> };
    const data = Array.isArray(payload.data) ? payload.data : [];
    const meta = payload.meta ?? {};
    return {
      data,
      meta: {
        current_page: Number(meta.current_page ?? 1) || 1,
        last_page: Math.max(1, Number(meta.last_page ?? 1) || 1),
        total: Number(meta.total ?? data.length) || 0,
        per_page: meta.per_page === undefined ? undefined : Number(meta.per_page),
      },
    };
  } catch {
    return { data: [], meta: { ...EMPTY_PAGINATION } };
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

/**
 * Formate une heure renvoyée par l'API en `HH:MM`.
 *
 * `attendance_logs.check_in` peut être un `HH:MM:SS` **ou** un horodatage
 * complet selon la source de pointage : on ne tranche pas par `slice(0, 5)`,
 * qui rendrait « 2026- » sur un datetime.
 */
export function formatTime(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }
  const timeOnly = /^(\d{2}):(\d{2})/.exec(value);
  if (timeOnly && !value.includes('T') && !value.includes('-')) {
    return `${timeOnly[1]}:${timeOnly[2]}`;
  }
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return timeOnly ? `${timeOnly[1]}:${timeOnly[2]}` : '—';
  }
  return date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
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
  /**
   * `due_at` est un miroir de `scheduled_for` (migration 7572) que le service
   * ne renseigne PAS : `createTask()` n'écrit que `scheduled_for`. On lit donc
   * les deux, `scheduled_for` en premier — sinon l'échéance saisie par le
   * responsable ne s'afficherait jamais.
   */
  due_at: string | null;
  scheduled_for?: string | null;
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
  shift_id: number;
  date: string;
  assignments_count: number;
  assignments: { employee_id: number; status: string }[];
  sales_count: number;
  sales_amount: number;
  cash_sessions_count: number;
  cash_sessions_closed: number;
  cash_sessions_approved: number;
};

/**
 * Anomalie de compteur — payload réel de `FuelReportService::meterAnomalies()`.
 * `delta_minor` est en unité mineure (centimes), pas en litres.
 */
export type FuelMeterAnomaly = {
  id: number;
  meter_id: number;
  delta_minor: number;
  calculation_status: string;
  calculated_at: string;
};

/** Ligne de `FuelReportingService::compareStations()`. */
export type FuelStationComparisonRow = {
  station_id: number;
  station_code: string | null;
  station_name: string | null;
  status: string;
  sale_count: number;
  quantity_total: number;
  amount_total: number;
  amount_total_minor: number;
  variance_minor: number;
  tank_count: number;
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
