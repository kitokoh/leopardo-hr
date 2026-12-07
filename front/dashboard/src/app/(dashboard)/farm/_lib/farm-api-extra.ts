/**
 * Accès données des surfaces web Farm OS encore absentes
 * (parcelles & cycles, intrants & stocks, matériel, récoltes & stockage,
 * finance, réglages).
 *
 * Le module backend `App\Modules\FarmOs` expose 83 routes ; le web n'en
 * couvrait que 4 surfaces (hub, élevage, opérations, équipe). Ce fichier
 * ajoute les lectures manquantes, en réutilisant `readCollection` /
 * `readObject` de `farm-api.ts` : une collection inaccessible renvoie `[]`,
 * un objet inaccessible `null`, et l'appelant affiche un état vide honnête.
 *
 * Les formes de réponse sont copiées des `payload()` des contrôleurs, une par
 * une — aucune n'est devinée :
 *  - `ParcelController::payload` ;
 *  - `FarmInputStockController::inputPayload` / `alerts` ;
 *  - `FarmEquipmentController::equipmentPayload` / `maintenanceDue` ;
 *  - `FarmHarvestController::lotPayload` / `locationPayload` / `summary` ;
 *  - `FarmFinanceController::campaignPayload` / `expensePayload` /
 *    `saleLinkPayload` + `FarmProfitabilityService::profitability` ;
 *  - `FarmSettingsController::show`.
 */

import { readCollection, readObject } from './farm-api';

// ─────────────────────────────────────────────────────────────────────────────
// Parcelles et cycles culturaux — `ParcelController`, `CropCycleController`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmParcelArea = {
  value: string | number;
  unit: string;
  /** `declared` | `measured` — la provenance accompagne TOUJOURS la surface. */
  source: string;
};

export type FarmParcelDetail = {
  id: number;
  farm_site_id: number | null;
  name: string;
  reference: string | null;
  status: string | null;
  soil_type: string | null;
  irrigation_type: string | null;
  area: FarmParcelArea | null;
  geometry_available: boolean;
  created_at: string | null;
};

/**
 * Forme exacte de `CropCycleController::payload` : noms de champs releves
 * dans le controleur, pas devines. `is_closed` est calcule cote serveur a
 * partir de `CropCycle::CLOSED_STATUSES` (harvested / failed / cancelled) :
 * le web ne rejoue pas cette regle.
 */
export type FarmCropCycle = {
  id: number;
  parcel_id: number | null;
  crop_code: string | null;
  crop_variety: string | null;
  season_label: string | null;
  status: string | null;
  is_closed: boolean;
  planned_sowing_on: string | null;
  actual_sowing_on: string | null;
  planned_harvest_on: string | null;
  actual_harvest_on: string | null;
  expected_yield: { value: string | number; unit: string } | null;
  actual_yield: { value: string | number; unit: string } | null;
};

export async function fetchFarmParcelList(): Promise<FarmParcelDetail[]> {
  return readCollection<FarmParcelDetail>('/farm/parcels?per_page=100');
}

export async function fetchFarmCropCycles(): Promise<FarmCropCycle[]> {
  return readCollection<FarmCropCycle>('/farm/crop-cycles?per_page=100');
}

// ─────────────────────────────────────────────────────────────────────────────
// Intrants et stocks — `FarmInputStockController`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmInput = {
  id: number;
  name: string;
  reference: string | null;
  category: string | null;
  unit: string | null;
  packaging: string | null;
  is_regulated: boolean;
  notes: string | null;
  available_quantity: string;
  alert_threshold: string | null;
  /** `null` quand aucun seuil n'est défini — jamais `false`. */
  is_below_threshold: boolean | null;
};

export type FarmInputAlert = {
  farm_input_id: number;
  name: string;
  unit: string | null;
  available: string;
  alert_threshold: string;
  /** Rupture = zéro disponible ; « bas » et « vide » ne sont pas confondus. */
  is_out_of_stock: boolean;
};

export type FarmInputMovement = {
  id: number;
  farm_input_id: number;
  farm_input_lot_id: number | null;
  movement_type: string;
  quantity: string | number;
  quantity_after: string | number;
  farm_operation_id: number | null;
  parcel_id: number | null;
  reason: string | null;
  occurred_at: string;
};

export async function fetchFarmInputs(): Promise<FarmInput[]> {
  return readCollection<FarmInput>('/farm/inputs?per_page=100');
}

export async function fetchFarmInputAlerts(): Promise<FarmInputAlert[]> {
  return readCollection<FarmInputAlert>('/farm/inputs/alerts');
}

export async function fetchFarmInputMovements(inputId: number): Promise<FarmInputMovement[]> {
  return readCollection<FarmInputMovement>(`/farm/inputs/${inputId}/movements?per_page=50`);
}

// ─────────────────────────────────────────────────────────────────────────────
// Matériel — `FarmEquipmentController`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmEquipmentItem = {
  id: number;
  farm_site_id: number | null;
  name: string;
  reference: string | null;
  kind: string | null;
  brand: string | null;
  model: string | null;
  serial_number: string | null;
  plate_number: string | null;
  acquired_on: string | null;
  acquisition_cost: string | number | null;
  currency: string | null;
  meter_type: string | null;
  /** `null` quand le matériel ne suit pas de compteur — jamais 0. */
  meter_value: string | number | null;
  meter_source: string | null;
  tracks_meter: boolean;
  status: string | null;
  assigned_team_id: number | null;
  assigned_employee_id: number | null;
  notes: string | null;
};

export type FarmMaintenanceDue = {
  farm_equipment_id: number;
  maintenance_id: number;
  title: string;
  maintenance_type: string | null;
  planned_at: string | null;
  reason: string;
};

export async function fetchFarmEquipmentList(): Promise<FarmEquipmentItem[]> {
  return readCollection<FarmEquipmentItem>('/farm/equipment?per_page=100');
}

export async function fetchFarmMaintenanceDue(): Promise<FarmMaintenanceDue[]> {
  return readCollection<FarmMaintenanceDue>('/farm/equipment/maintenance-due');
}

// ─────────────────────────────────────────────────────────────────────────────
// Récoltes et stockage — `FarmHarvestController`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmHarvestLot = {
  id: number;
  parcel_id: number | null;
  crop_cycle_id: number | null;
  farm_site_id: number | null;
  lot_code: string;
  crop_name: string | null;
  /** Quantité récoltée FIGÉE : référence de traçabilité. */
  quantity_harvested: string | number;
  unit: string | null;
  quality_grade: string | null;
  storage_location_id: number | null;
  harvested_at: string;
  quantity_remaining: string | number;
  status: string | null;
};

export type FarmStorageLocation = {
  id: number;
  farm_site_id: number | null;
  name: string;
  reference: string | null;
  location_type: string | null;
  /** Capacité inconnue = `null` : jamais estimée. */
  capacity: string | number | null;
  capacity_unit: string | null;
};

export type FarmHarvestSummary = {
  remaining_by_crop: Array<{ crop: string; remaining: string; unit: string }>;
  losses: Array<{ crop?: string; quantity?: string; unit?: string; reason?: string }>;
};

export async function fetchFarmHarvestLots(): Promise<FarmHarvestLot[]> {
  return readCollection<FarmHarvestLot>('/farm/harvests/lots?per_page=100');
}

export async function fetchFarmStorageLocations(): Promise<FarmStorageLocation[]> {
  return readCollection<FarmStorageLocation>('/farm/harvests/locations');
}

export async function fetchFarmHarvestSummary(): Promise<FarmHarvestSummary | null> {
  return readObject<FarmHarvestSummary>('/farm/harvests/summary');
}

// ─────────────────────────────────────────────────────────────────────────────
// Finance — `FarmFinanceController`, `FarmProfitabilityService`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmCampaign = {
  id: number;
  name: string;
  start_year: number | null;
  starts_on: string | null;
  ends_on: string | null;
  status: string | null;
};

export type FarmExpense = {
  id: number;
  category: string;
  label: string;
  amount: string | number;
  currency: string | null;
  is_estimated: boolean;
  data_quality: string;
  spent_on: string;
  parcel_id: number | null;
  crop_cycle_id: number | null;
  farm_livestock_batch_id: number | null;
  farm_equipment_id: number | null;
  farm_campaign_id: number | null;
  supplier_id: number | null;
  purchase_document_id: number | null;
  farm_input_id: number | null;
  quantity: string | number | null;
  unit: string | null;
  file_id: number | null;
};

export type FarmSaleLink = {
  id: number;
  sale_document_id: number | null;
  sale_line_id: number | null;
  farm_harvest_lot_id: number | null;
  farm_livestock_batch_id: number | null;
  quantity: string | number | null;
  unit: string | null;
  amount: string | number;
  currency: string | null;
  customer_id: number | null;
  sold_on: string;
};

export type FarmProfitability = {
  axis: string;
  axis_id: number | null;
  currency: string | null;
  costs_real: string;
  costs_estimated: string;
  costs_total: string;
  revenue_recorded: string;
  margin_estimated: string;
  by_category: Record<string, { real: string; estimated: string }>;
  /** Ce qui MANQUE est listé : jamais remplacé par zéro. */
  missing_inputs: string[];
  /** Une marge n'est fiable que si RIEN ne manque. */
  is_reliable: boolean;
  data_quality: string;
};

export type FarmCampaignProfitability = FarmProfitability & {
  campaign_name: string;
  start_year: number | null;
  status: string | null;
};

export async function fetchFarmCampaigns(): Promise<FarmCampaign[]> {
  return readCollection<FarmCampaign>('/farm/finance/campaigns');
}

export async function fetchFarmExpenses(): Promise<FarmExpense[]> {
  return readCollection<FarmExpense>('/farm/finance/expenses?per_page=100');
}

export async function fetchFarmSaleLinks(): Promise<FarmSaleLink[]> {
  return readCollection<FarmSaleLink>('/farm/finance/sale-links?per_page=100');
}

export async function fetchFarmProfitabilityByCampaign(): Promise<FarmCampaignProfitability[]> {
  return readCollection<FarmCampaignProfitability>('/farm/finance/profitability-by-campaign');
}

// ─────────────────────────────────────────────────────────────────────────────
// Réglages — `FarmSettingsController::show`
// ─────────────────────────────────────────────────────────────────────────────

export type FarmActivityRecord = {
  activity: string;
  is_primary: boolean;
  declared_at: string;
  ended_at: string | null;
};

export type FarmSettings = {
  solution: string;
  activities: FarmActivityRecord[];
  capabilities: {
    enabled: string[];
    decisions: Record<string, boolean>;
    available: string[];
  };
  reference: {
    operation_types: string[];
    operation_statuses: string[];
    area_units: string[];
  };
};

export async function fetchFarmSettings(): Promise<FarmSettings | null> {
  return readObject<FarmSettings>('/farm/settings');
}
