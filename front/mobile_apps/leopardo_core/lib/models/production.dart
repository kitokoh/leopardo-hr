/// Modèles de la verticale **PRODUCTION** (BC-42).
///
/// Miroir exact de `ProductionWorkOrderResource`, `ProductionTaskResource` et
/// `ProductionMaterialRequirementResource` du dépôt `leopardo-hr`
/// (`api/app/Modules/Production/Interfaces/Api/V1/Resources/`).
///
/// ## Ce que ces modèles ne font PAS
///
/// Ils ne décident pas si un ordre peut démarrer, si la qualité est conforme,
/// ni si la matière est couverte. Ces décisions appartiennent au domaine
/// serveur (`ProductionStateMachine`, `MaterialRequirementPlanner`). Le mobile
/// affiche `allowed_transitions` et `materials_covered` que l'API renvoie — il
/// ne les recalcule pas. Un client qui réimplémente une règle métier finit
/// toujours par diverger.
library;

/// Statut d'un ordre de production, tel que la machine à états serveur le rend.
enum ProductionWorkOrderStatus {
  planned,
  awaitingMaterials,
  inProgress,
  qualityPending,
  released,
  delivered,
  cancelled,
  unknown;

  static ProductionWorkOrderStatus fromApi(String? raw) {
    switch (raw) {
      case 'planned':
        return ProductionWorkOrderStatus.planned;
      case 'awaiting_materials':
        return ProductionWorkOrderStatus.awaitingMaterials;
      case 'in_progress':
        return ProductionWorkOrderStatus.inProgress;
      case 'quality_pending':
        return ProductionWorkOrderStatus.qualityPending;
      case 'released':
        return ProductionWorkOrderStatus.released;
      case 'delivered':
        return ProductionWorkOrderStatus.delivered;
      case 'cancelled':
        return ProductionWorkOrderStatus.cancelled;
      default:
        return ProductionWorkOrderStatus.unknown;
    }
  }

  String get apiValue {
    switch (this) {
      case ProductionWorkOrderStatus.planned:
        return 'planned';
      case ProductionWorkOrderStatus.awaitingMaterials:
        return 'awaiting_materials';
      case ProductionWorkOrderStatus.inProgress:
        return 'in_progress';
      case ProductionWorkOrderStatus.qualityPending:
        return 'quality_pending';
      case ProductionWorkOrderStatus.released:
        return 'released';
      case ProductionWorkOrderStatus.delivered:
        return 'delivered';
      case ProductionWorkOrderStatus.cancelled:
        return 'cancelled';
      case ProductionWorkOrderStatus.unknown:
        return 'unknown';
    }
  }
}

/// Statut d'une tâche de production.
enum ProductionTaskStatus {
  todo,
  inProgress,
  done,
  cancelled,
  unknown;

  static ProductionTaskStatus fromApi(String? raw) {
    switch (raw) {
      case 'todo':
        return ProductionTaskStatus.todo;
      case 'in_progress':
        return ProductionTaskStatus.inProgress;
      case 'done':
        return ProductionTaskStatus.done;
      case 'cancelled':
        return ProductionTaskStatus.cancelled;
      default:
        return ProductionTaskStatus.unknown;
    }
  }
}

/// Une tâche d'un ordre de production.
class ProductionTask {
  const ProductionTask({
    required this.id,
    required this.workOrderId,
    required this.label,
    required this.kind,
    required this.status,
    required this.isRequired,
    this.kindLabel,
    this.statusLabel,
    this.assignedEmployeeId,
    this.isMine = false,
    this.estimatedHours,
    this.dueAt,
    this.completedAt,
    this.position,
  });

  final int id;
  final int workOrderId;
  final String label;
  final String kind;
  final ProductionTaskStatus status;
  final bool isRequired;
  final String? kindLabel;
  final String? statusLabel;
  final int? assignedEmployeeId;

  /// Vrai si la tâche est affectée à l'utilisateur courant.
  final bool isMine;
  final double? estimatedHours;
  final String? dueAt;
  final String? completedAt;
  final int? position;

  bool get isDone => status == ProductionTaskStatus.done;

  factory ProductionTask.fromJson(Map<String, dynamic> json) {
    return ProductionTask(
      id: _int(json['id']) ?? 0,
      workOrderId: _int(json['work_order_id']) ?? 0,
      label: _str(json['label']) ?? '',
      kind: _str(json['kind']) ?? '',
      status: ProductionTaskStatus.fromApi(_str(json['status'])),
      isRequired: json['is_required'] == true,
      kindLabel: _str(json['kind_label']),
      statusLabel: _str(json['status_label']),
      assignedEmployeeId: _int(json['assigned_employee_id']),
      isMine: json['is_mine'] == true,
      estimatedHours: _double(json['estimated_hours']),
      dueAt: _str(json['due_at']),
      completedAt: _str(json['completed_at']),
      position: _int(json['position']),
    );
  }
}

/// Un besoin matière d'un ordre de production.
class ProductionMaterialRequirement {
  const ProductionMaterialRequirement({
    required this.id,
    required this.materialLabel,
    required this.quantityRequired,
    required this.quantityAvailable,
    required this.quantityCovered,
    required this.shortfall,
    required this.status,
    this.materialSku,
    this.unit,
    this.statusLabel,
    this.materialOrderId,
  });

  final int id;
  final String materialLabel;
  final double quantityRequired;
  final double quantityAvailable;
  final double quantityCovered;
  final double shortfall;
  final String status;
  final String? materialSku;
  final String? unit;
  final String? statusLabel;
  final int? materialOrderId;

  bool get isCovered => shortfall <= 0;

  factory ProductionMaterialRequirement.fromJson(Map<String, dynamic> json) {
    return ProductionMaterialRequirement(
      id: _int(json['id']) ?? 0,
      materialLabel: _str(json['material_label']) ?? '',
      quantityRequired: _double(json['quantity_required']) ?? 0,
      quantityAvailable: _double(json['quantity_available']) ?? 0,
      quantityCovered: _double(json['quantity_covered']) ?? 0,
      shortfall: _double(json['shortfall']) ?? 0,
      status: _str(json['status']) ?? '',
      materialSku: _str(json['material_sku']),
      unit: _str(json['unit']),
      statusLabel: _str(json['status_label']),
      materialOrderId: _int(json['material_order_id']),
    );
  }
}

/// Progression d'un ordre de production.
class ProductionProgress {
  const ProductionProgress({
    this.requiredTotal,
    this.requiredDone,
    this.percent,
  });

  final int? requiredTotal;
  final int? requiredDone;
  final double? percent;

  factory ProductionProgress.fromJson(Map<String, dynamic> json) {
    return ProductionProgress(
      requiredTotal: _int(json['required_total']),
      requiredDone: _int(json['required_done']),
      percent: _double(json['percent']),
    );
  }
}

/// Un ordre de production.
class ProductionWorkOrder {
  const ProductionWorkOrder({
    required this.id,
    required this.reference,
    required this.productLabel,
    required this.quantity,
    required this.status,
    this.productId,
    this.statusLabel,
    this.workshopId,
    this.progress,
    this.materialsCovered,
    this.qualityPassed,
    this.allowedTransitions = const [],
    this.tasks = const [],
    this.materialRequirements = const [],
    this.dueAt,
    this.releasedAt,
    this.createdAt,
  });

  final int id;
  final String reference;
  final String productLabel;
  final double quantity;
  final ProductionWorkOrderStatus status;
  final int? productId;
  final String? statusLabel;
  final int? workshopId;
  final ProductionProgress? progress;
  final bool? materialsCovered;
  final bool? qualityPassed;

  /// Transitions autorisées par la machine à états serveur.
  final List<String> allowedTransitions;
  final List<ProductionTask> tasks;
  final List<ProductionMaterialRequirement> materialRequirements;
  final String? dueAt;
  final String? releasedAt;
  final String? createdAt;

  /// Tâches affectées à l'utilisateur courant et non terminées.
  List<ProductionTask> get myOpenTasks =>
      tasks.where((t) => t.isMine && !t.isDone).toList();

  bool get canStart => allowedTransitions.contains('start');
  bool get canRelease => allowedTransitions.contains('release');

  factory ProductionWorkOrder.fromJson(Map<String, dynamic> json) {
    final progress = json['progress'];
    final tasks = json['tasks'];
    final materials = json['material_requirements'];
    final transitions = json['allowed_transitions'];

    return ProductionWorkOrder(
      id: _int(json['id']) ?? 0,
      reference: _str(json['reference']) ?? '',
      productLabel: _str(json['product_label']) ?? '',
      quantity: _double(json['quantity']) ?? 0,
      status: ProductionWorkOrderStatus.fromApi(_str(json['status'])),
      productId: _int(json['product_id']),
      statusLabel: _str(json['status_label']),
      workshopId: _int(json['workshop_id']),
      progress: progress is Map
          ? ProductionProgress.fromJson(progress.cast<String, dynamic>())
          : null,
      materialsCovered: json['materials_covered'] is bool
          ? json['materials_covered'] as bool
          : null,
      qualityPassed: json['quality_passed'] is bool
          ? json['quality_passed'] as bool
          : null,
      allowedTransitions: transitions is List
          ? transitions.whereType<String>().toList()
          : const [],
      tasks: tasks is List
          ? tasks
                .whereType<Map>()
                .map((e) => ProductionTask.fromJson(e.cast<String, dynamic>()))
                .toList()
          : const [],
      materialRequirements: materials is List
          ? materials
                .whereType<Map>()
                .map(
                  (e) => ProductionMaterialRequirement.fromJson(
                    e.cast<String, dynamic>(),
                  ),
                )
                .toList()
          : const [],
      dueAt: _str(json['due_at']),
      releasedAt: _str(json['released_at']),
      createdAt: _str(json['created_at']),
    );
  }
}

/// État producteur de l'utilisateur courant (`GET /production/producers/me`).
class ProductionProducerState {
  const ProductionProducerState({required this.isProducer, this.declaredAt});

  final bool isProducer;
  final String? declaredAt;

  factory ProductionProducerState.fromJson(Map<String, dynamic> json) {
    return ProductionProducerState(
      isProducer: json['is_producer'] == true,
      declaredAt: _str(json['declared_at']),
    );
  }
}

/// Disponibilité d'un produit (`GET /production/availability`).
class ProductionAvailability {
  const ProductionAvailability({
    required this.availability,
    required this.requiresWorkOrder,
    required this.requiresPurchasing,
    required this.reason,
    this.shortages = const [],
  });

  final String availability;
  final bool requiresWorkOrder;
  final bool requiresPurchasing;
  final String reason;
  final List<ProductionShortage> shortages;

  factory ProductionAvailability.fromJson(Map<String, dynamic> json) {
    final shortages = json['shortages'];
    return ProductionAvailability(
      availability: _str(json['availability']) ?? 'unknown',
      requiresWorkOrder: json['requires_work_order'] == true,
      requiresPurchasing: json['requires_purchasing'] == true,
      reason: _str(json['reason']) ?? '',
      shortages: shortages is List
          ? shortages
                .whereType<Map>()
                .map(
                  (e) => ProductionShortage.fromJson(e.cast<String, dynamic>()),
                )
                .toList()
          : const [],
    );
  }
}

/// Une pénurie matière dans une réponse de disponibilité.
class ProductionShortage {
  const ProductionShortage({
    required this.material,
    required this.required,
    required this.available,
    required this.shortfall,
    this.unit,
  });

  final String material;
  final double required;
  final double available;
  final double shortfall;
  final String? unit;

  factory ProductionShortage.fromJson(Map<String, dynamic> json) {
    return ProductionShortage(
      material: _str(json['material']) ?? '',
      required: _double(json['required']) ?? 0,
      available: _double(json['available']) ?? 0,
      shortfall: _double(json['shortfall']) ?? 0,
      unit: _str(json['unit']),
    );
  }
}

// ── Helpers de parsing tolérant ─────────────────────────────────────────────

String? _str(Object? value) {
  if (value is String && value.isNotEmpty) return value;
  return null;
}

int? _int(Object? value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}

double? _double(Object? value) {
  if (value is double) return value;
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value);
  return null;
}
