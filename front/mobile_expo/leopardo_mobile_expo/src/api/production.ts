import { api, unwrap, unwrapList } from './client';

/**
 * API de la verticale PRODUCTION (BC-42) — lecture et ecriture.
 *
 * ## Regle de ce fichier
 *
 * Chaque fonction appelle un endpoint REEL de `api/routes/modules/production.php`
 * et nomme les champs EXACTEMENT comme la FormRequest ou la Resource
 * correspondante. Rien n'est invente : les noms viennent de
 * `Interfaces/Api/V1/Requests/*.php` et `Interfaces/Api/V1/Resources/*.php`.
 *
 * ## Ce que le mobile ne fait pas
 *
 * Il ne decide pas si une commande peut demarrer, si la qualite est
 * conforme, ni si la matiere est couverte. Ces decisions appartiennent au
 * domaine serveur (`ProductionStateMachine`, `MaterialRequirementPlanner`).
 * Le mobile affiche `allowed_transitions` et `materials_covered` que l'API
 * lui renvoie — il ne les recalcule pas. Un client qui reimplemente une
 * regle metier finit toujours par diverger.
 */

// ─────────────────────────────────────────────────────────────────────────
// Types — miroir de ProductionWorkOrderResource / ProductionTaskResource
// ─────────────────────────────────────────────────────────────────────────

export type ProductionWorkOrderStatus =
  | 'planned'
  | 'awaiting_materials'
  | 'in_progress'
  | 'quality_pending'
  | 'released'
  | 'delivered'
  | 'cancelled';

export type ProductionTask = {
  id: number;
  work_order_id: number;
  label: string;
  kind: string;
  kind_label?: string;
  status: 'todo' | 'in_progress' | 'done' | 'cancelled';
  status_label?: string;
  is_required: boolean;
  assigned_employee_id?: number | null;
  /** Vrai si la tache est affectee a l'utilisateur courant. */
  is_mine?: boolean;
  estimated_hours?: number | null;
  due_at?: string | null;
  completed_at?: string | null;
  position?: number | null;
};

export type ProductionMaterialRequirement = {
  id: number;
  material_label: string;
  material_sku?: string | null;
  quantity_required: number;
  quantity_available: number;
  quantity_covered: number;
  shortfall: number;
  unit?: string | null;
  status: string;
  status_label?: string;
  material_order_id?: number | null;
};

export type ProductionWorkOrder = {
  id: number;
  reference: string;
  product_label: string;
  product_id?: number | null;
  quantity: number;
  status: ProductionWorkOrderStatus;
  status_label?: string;
  workshop_id?: number | null;
  progress?: {
    required_total?: number | null;
    required_done?: number | null;
    percent?: number | null;
  };
  materials_covered?: boolean;
  quality_passed?: boolean;
  /** Transitions autorisees par la machine a etats serveur. */
  allowed_transitions?: string[];
  tasks?: ProductionTask[];
  material_requirements?: ProductionMaterialRequirement[];
  due_at?: string | null;
  released_at?: string | null;
  created_at?: string | null;
};

export type ProductionProducerState = {
  is_producer: boolean;
  declared_at?: string | null;
};

export type ProductionAvailability = {
  availability: 'available' | 'make_to_order' | 'make_to_order_awaiting_materials';
  requires_work_order: boolean;
  requires_purchasing: boolean;
  reason: string;
  shortages?: {
    material: string;
    required: number;
    available: number;
    shortfall: number;
    unit?: string | null;
  }[];
};

// ─────────────────────────────────────────────────────────────────────────
// Lecture
// ─────────────────────────────────────────────────────────────────────────

/** GET /production/work-orders — ordres visibles pour l'acteur. */
export async function fetchProductionWorkOrders(): Promise<ProductionWorkOrder[]> {
  const { data } = await api.get('/production/work-orders', { params: { per_page: 50 } });
  return unwrapList<ProductionWorkOrder>(data);
}

/** GET /production/work-orders/{id} — detail avec taches et matieres. */
export async function fetchProductionWorkOrder(id: number): Promise<ProductionWorkOrder> {
  const { data } = await api.get(`/production/work-orders/${id}`);
  return unwrap<ProductionWorkOrder>(data);
}

/** GET /production/producers/me — `is_producer: false` plutot qu'un 404. */
export async function fetchProducerState(): Promise<ProductionProducerState> {
  const { data } = await api.get('/production/producers/me');
  return unwrap<ProductionProducerState>(data);
}

/** GET /production/availability — faut-il fabriquer, et manque-t-il de la matiere ? */
export async function fetchProductionAvailability(
  productId: number,
  quantity: number,
): Promise<ProductionAvailability> {
  const { data } = await api.get('/production/availability', {
    params: { product_id: productId, quantity },
  });
  return unwrap<ProductionAvailability>(data);
}

// ─────────────────────────────────────────────────────────────────────────
// Ecriture
// ─────────────────────────────────────────────────────────────────────────

/**
 * POST /production/producers/me — se declarer producteur.
 *
 * Idempotent cote serveur : un double appui retourne le profil existant.
 * On n'envoie donc PAS de cle d'idempotence — le serveur traite deja le
 * rejeu, et en ajouter une ferait croire a une garantie qui n'est pas la.
 */
export async function declareProducer(workshopId?: number): Promise<ProductionProducerState> {
  const { data } = await api.post('/production/producers/me', {
    ...(workshopId ? { workshop_id: workshopId } : {}),
  });
  return unwrap<ProductionProducerState>(data);
}

/** POST /production/order-requests — `StoreOrderRequestRequest`. */
export async function createProductionOrderRequest(payload: {
  product_label: string;
  quantity: number;
  product_id?: number;
  customer_name?: string;
  customer_phone?: string;
  customer_email?: string;
  notes?: string;
}): Promise<unknown> {
  const { data } = await api.post('/production/order-requests', payload);
  return unwrap(data);
}

/** POST /production/order-requests/{id}/work-order — `StoreWorkOrderRequest`. */
export async function createProductionWorkOrder(
  orderRequestId: number,
  payload: {
    workshop_id?: number;
    due_at?: string;
    bill_of_materials?: {
      label: string;
      sku?: string;
      quantity_per_unit: number;
      unit?: string;
      available?: number;
    }[];
  },
): Promise<ProductionWorkOrder> {
  const { data } = await api.post(
    `/production/order-requests/${orderRequestId}/work-order`,
    payload,
  );
  return unwrap<ProductionWorkOrder>(data);
}

/** POST /production/work-orders/{id}/start — refuse si la matiere manque. */
export async function startProductionWorkOrder(id: number): Promise<ProductionWorkOrder> {
  const { data } = await api.post(`/production/work-orders/${id}/start`);
  return unwrap<ProductionWorkOrder>(data);
}

/** POST /production/work-orders/{id}/release — sortie de production. */
export async function releaseProductionWorkOrder(id: number): Promise<ProductionWorkOrder> {
  const { data } = await api.post(`/production/work-orders/${id}/release`);
  return unwrap<ProductionWorkOrder>(data);
}

/** POST /production/work-orders/{id}/tasks — `StoreProductionTaskRequest`. */
export async function createProductionTask(
  workOrderId: number,
  payload: {
    label: string;
    kind?: 'preparation' | 'transformation' | 'finishing' | 'inspection' | 'packaging';
    is_required?: boolean;
    assigned_employee_id?: number;
    estimated_hours?: number;
    due_at?: string;
  },
): Promise<ProductionTask> {
  const { data } = await api.post(`/production/work-orders/${workOrderId}/tasks`, payload);
  return unwrap<ProductionTask>(data);
}

/** POST /production/work-orders/{id}/tasks/{task}/assign — affecter a un employe. */
export async function assignProductionTask(
  workOrderId: number,
  taskId: number,
  employeeId: number,
): Promise<ProductionTask> {
  const { data } = await api.post(
    `/production/work-orders/${workOrderId}/tasks/${taskId}/assign`,
    { assigned_employee_id: employeeId },
  );
  return unwrap<ProductionTask>(data);
}

/**
 * POST /production/work-orders/{id}/tasks/{task}/complete — terminer une tache.
 *
 * C'est l'action quotidienne du producteur : elle est appelee depuis la
 * liste, souvent sur un telephone instable. Le serveur est idempotent sur
 * une tache deja terminee, donc un rejeu reseau ne casse rien.
 */
export async function completeProductionTask(
  workOrderId: number,
  taskId: number,
): Promise<ProductionTask> {
  const { data } = await api.post(
    `/production/work-orders/${workOrderId}/tasks/${taskId}/complete`,
  );
  return unwrap<ProductionTask>(data);
}

/** POST /production/work-orders/{id}/quality-checks — `StoreQualityCheckRequest`. */
export async function createProductionQualityCheck(
  workOrderId: number,
  payload: {
    result: 'pending' | 'passed' | 'failed';
    checked_quantity: number;
    rejected_quantity?: number;
    defect_reason?: string;
  },
): Promise<unknown> {
  const { data } = await api.post(
    `/production/work-orders/${workOrderId}/quality-checks`,
    payload,
  );
  return unwrap(data);
}

/**
 * POST /production/work-orders/{id}/material-orders — `StoreMaterialOrderRequest`.
 *
 * `idempotency_key` est REQUISE ici : un bon de commande fournisseur est un
 * engagement financier, et un rejeu reseau ne doit pas en creer un second.
 * La cle est generee par l'appelant et conservee entre les retries.
 */
export async function createProductionMaterialOrder(
  workOrderId: number,
  payload: {
    idempotency_key: string;
    supplier_id?: number;
    expected_at?: string;
    notes?: string;
  },
): Promise<unknown> {
  const { data } = await api.post(
    `/production/work-orders/${workOrderId}/material-orders`,
    payload,
  );
  return unwrap(data);
}

/** POST /production/material-orders/{id}/receive — reception de la matiere. */
export async function receiveProductionMaterialOrder(materialOrderId: number): Promise<unknown> {
  const { data } = await api.post(`/production/material-orders/${materialOrderId}/receive`);
  return unwrap(data);
}
