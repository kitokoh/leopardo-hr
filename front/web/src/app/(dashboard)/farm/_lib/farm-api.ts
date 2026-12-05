/**
 * FARM-UI-01..04 (#10256..#10259) — accès données commun aux surfaces web
 * Farm OS (BC-37 AGRICULTURE).
 *
 * Toutes les fonctions lisent l'API réelle `/farm/*` (module
 * `App\Modules\FarmOs`, gate `module.farm_os` + `FarmCapabilityGate`). Aucune
 * donnée n'est simulée : une collection inaccessible renvoie `[]` et l'appelant
 * affiche un état vide honnête, jamais un chiffre inventé.
 *
 * Les formes de réponse sont celles des contrôleurs, vérifiées une par une :
 *  - `FarmDashboardController::index` → `sections.*` ;
 *  - `FarmLivestockController::summary` → `costs` = `knownCosts()` ;
 *  - `ParcelController::payload` → `area` porte TOUJOURS sa provenance.
 */

import { apiFetch } from '@/lib/api-client';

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

/** Formate une quantité décimale renvoyée en chaîne par l'API. */
export function formatQuantity(value: string | number | null | undefined, unit?: string | null): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }
  const numeric = typeof value === 'number' ? value : Number(value);
  if (!Number.isFinite(numeric)) {
    return '—';
  }
  const formatted = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 3 }).format(numeric);
  return unit ? `${formatted} ${unit}` : formatted;
}

/** Formate un montant ; `null` reste `—` (jamais 0 par défaut). */
export function formatAmount(value: string | number | null | undefined, currency = 'EUR'): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }
  const numeric = typeof value === 'number' ? value : Number(value);
  if (!Number.isFinite(numeric)) {
    return '—';
  }
  try {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency }).format(numeric);
  } catch {
    return `${numeric.toFixed(2)} ${currency}`;
  }
}

/** Formate une date ISO en date courte lisible. */
export function formatDate(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '—';
  }
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(date);
}

// ───────────────────────────────────────────────────────────────────────────
// Tableau de bord — `FarmDashboardController::index`
// ───────────────────────────────────────────────────────────────────────────

export type FarmSectionState = 'data_available' | 'insufficient_data' | 'nothing_pending' | string;

export type FarmOperationItem = {
  id: number;
  title: string;
  op_type: string | null;
  status: string | null;
  parcel: string | null;
  planned_start_at: string | null;
};

export type FarmLivestockSection = {
  batches: number;
  present_head: number;
  health_reminders_due: number;
  items: Array<{ title: string; event_type: string; next_due_at: string | null }>;
  state: FarmSectionState;
};

export type FarmHarvestSection = {
  open_lots: number;
  remaining_by_crop: Array<{ crop: string; remaining: string; unit: string }>;
  state: FarmSectionState;
};

export type FarmFinanceSection = {
  costs_total: string | number | null;
  costs_real: string | number | null;
  costs_estimated: string | number | null;
  revenue_recorded: string | number | null;
  margin_estimated: string | number | null;
  is_reliable: boolean;
  missing_inputs: string[];
  data_quality: string;
  state: FarmSectionState;
};

export type FarmDashboard = {
  generated_at: string;
  enabled_capabilities: string[];
  sections: {
    today_operations?: { count: number; items: FarmOperationItem[] };
    late_operations?: { count: number };
    parcels?: { total: number; active: number; with_geometry: number };
    crop_cycles?: { growing: number; planned: number };
    inputs_to_reorder?: {
      count: number;
      items: Array<{ input_id: number; name: string; quantity: string; threshold: string; unit: string }>;
      state: FarmSectionState;
    };
    equipment_maintenance_due?: {
      count: number;
      items: Array<{ maintenance_id: number; equipment_id: number; equipment_name: string | null; title: string; planned_at: string | null }>;
      state: FarmSectionState;
    };
    livestock?: FarmLivestockSection;
    harvest_stock?: FarmHarvestSection;
    finance?: FarmFinanceSection;
    pending_sync?: {
      pending: number;
      conflict: number;
      failed: number;
      rejected: number;
      unresolved_conflicts: number;
      state: FarmSectionState;
    };
  };
  empty_state: { code: string; next_action: string };
};

export async function fetchFarmDashboard(): Promise<FarmDashboard | null> {
  return readObject<FarmDashboard>('/farm/dashboard');
}

// ───────────────────────────────────────────────────────────────────────────
// Élevage — `FarmLivestockController`
// ───────────────────────────────────────────────────────────────────────────

export type FarmLivestockBatch = {
  id: number;
  farm_site_id: number | null;
  name: string;
  reference: string | null;
  species: string | null;
  breed: string | null;
  sex: string | null;
  head_count: number;
  location: string | null;
  started_on: string | null;
  status: string | null;
  notes: string | null;
};

export type FarmAnimal = {
  id: number;
  farm_livestock_batch_id: number | null;
  tag_number: string | null;
  name: string | null;
  species: string | null;
  breed: string | null;
  sex: string | null;
  birth_date: string | null;
  age_in_days: number | null;
  origin: string | null;
  location: string | null;
  status: string | null;
};

/** `FarmLivestockService::knownCosts` — un total partiel n'est jamais complet. */
export type FarmLivestockCosts = {
  feed_known: string;
  feed_unknown_count: number;
  health_known: string;
  health_unknown_count: number;
  total_known: string;
  is_complete: boolean;
};

export type FarmLivestockAlert = {
  kind: string;
  farm_livestock_batch_id: number | null;
  farm_animal_id: number | null;
  title: string | null;
  due_at: string | null;
};

export type FarmProductionRow = {
  production_type: string;
  unit: string;
  quantity: number | string;
  records: number;
};

export type FarmLivestockSummary = {
  present_head_count_by_species: Record<string, number>;
  production: FarmProductionRow[];
  costs: FarmLivestockCosts;
  alerts: FarmLivestockAlert[];
};

export async function fetchFarmLivestockBatches(): Promise<FarmLivestockBatch[]> {
  return readCollection<FarmLivestockBatch>('/farm/livestock/batches?per_page=100');
}

export async function fetchFarmAnimals(): Promise<FarmAnimal[]> {
  return readCollection<FarmAnimal>('/farm/livestock/animals?per_page=100');
}

export async function fetchFarmLivestockSummary(): Promise<FarmLivestockSummary | null> {
  return readObject<FarmLivestockSummary>('/farm/livestock/summary');
}

// ───────────────────────────────────────────────────────────────────────────
// Parcelles et opérations
// ───────────────────────────────────────────────────────────────────────────

export type FarmParcel = {
  id: number;
  farm_site_id: number | null;
  name: string;
  reference: string | null;
  status: string | null;
  soil_type: string | null;
  irrigation_type: string | null;
  area: { value: string | number; unit: string; source: string } | null;
  geometry_available: boolean;
  created_at: string | null;
};

export type FarmOperation = {
  id: number;
  farm_site_id: number | null;
  parcel_id: number | null;
  crop_cycle_id: number | null;
  op_type: string | null;
  title: string;
  instructions: string | null;
  status: string | null;
  priority: string | null;
  planned_start_at: string | null;
  planned_end_at: string | null;
  started_at: string | null;
  finished_at: string | null;
  progress_percent: number | null;
};

export async function fetchFarmParcels(): Promise<FarmParcel[]> {
  return readCollection<FarmParcel>('/farm/parcels?per_page=100');
}

export async function fetchFarmOperations(): Promise<FarmOperation[]> {
  return readCollection<FarmOperation>('/farm/operations?per_page=100');
}

export async function fetchFarmOperationsToday(): Promise<FarmOperation[]> {
  return readCollection<FarmOperation>('/farm/operations/today');
}

export async function fetchFarmOperationsLate(): Promise<FarmOperation[]> {
  return readCollection<FarmOperation>('/farm/operations/late');
}

// ───────────────────────────────────────────────────────────────────────────
// Équipe, collaborateurs et catalogue d'outils — `FarmAppsController`
// ───────────────────────────────────────────────────────────────────────────

export type FarmTool = {
  code: string;
  label_key: string;
  platforms: string[];
  access: string;
  mobile_available: boolean;
};

export type FarmCatalogue = {
  tools: FarmTool[];
  mobile_app: { available: boolean; reason: string };
  roles: Record<string, string[]>;
};

export async function fetchFarmCatalogue(): Promise<FarmCatalogue | null> {
  return readObject<FarmCatalogue>('/farm/apps/catalogue');
}

export async function fetchFarmToolsForRole(role: string): Promise<string[]> {
  const payload = await readObject<{ role: string; tools: string[] }>(
    `/farm/apps/roles/${encodeURIComponent(role)}/tools`,
  );
  return payload?.tools ?? [];
}

/** Libellé lisible d'un code d'outil (`stocks_inputs` → `Stocks & intrants`). */
export function toolLabel(code: string): string {
  const labels: Record<string, string> = {
    parcels_crops: 'Parcelles & cultures',
    work_planning: 'Planning des travaux',
    workers: 'Équipe & collaborateurs',
    equipment: 'Matériel agricole',
    stocks_inputs: 'Stocks & intrants',
    irrigation: 'Irrigation',
    livestock: 'Élevage',
    purchases_suppliers: 'Achats & fournisseurs',
    harvest_storage: 'Récoltes & stockage',
    sales_customers: 'Ventes & clients',
    finance_expenses: 'Finance & dépenses',
    reports_kpis: 'Rapports & indicateurs',
    notifications_assistant: 'Notifications & assistant',
  };
  return labels[code] ?? code;
}

/** Libellé lisible d'un rôle agricole (registre `ROLE_TOOL_MAP`). */
export function roleLabel(role: string): string {
  const labels: Record<string, string> = {
    owner: 'Propriétaire / responsable',
    farm_manager: 'Chef d’exploitation',
    team_leader: 'Chef d’équipe',
    farm_worker: 'Ouvrier agricole',
    stock_manager: 'Magasinier',
    sales_manager: 'Responsable ventes',
    accountant: 'Comptable',
  };
  return labels[role] ?? role;
}
