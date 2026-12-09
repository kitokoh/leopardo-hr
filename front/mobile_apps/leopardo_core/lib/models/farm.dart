/// Modèles de la verticale **FARM OS** (BC-37).
///
/// Miroir des réponses réelles de `api/routes/modules/farm_os.php` :
/// `GET /farm/dashboard`, `/farm/livestock/batches`, `/farm/livestock/summary`,
/// `/farm/operations/today|late`, `/farm/parcels`.
///
/// ## Règle
///
/// Aucun champ n'est inventé : les noms viennent des Resources du module. Un
/// champ absent reste `null` — l'écran affiche « inconnu » plutôt qu'un zéro
/// trompeur (un coût partiel n'est jamais un coût complet).
library;

/// Un lot d'élevage.
class FarmLivestockBatch {
  const FarmLivestockBatch({
    required this.id,
    required this.name,
    required this.headCount,
    this.reference,
    this.species,
    this.breed,
    this.status,
    this.startedOn,
  });

  final int id;
  final String name;
  final int headCount;
  final String? reference;
  final String? species;
  final String? breed;
  final String? status;
  final String? startedOn;

  factory FarmLivestockBatch.fromJson(Map<String, dynamic> json) {
    return FarmLivestockBatch(
      id: _int(json['id']) ?? 0,
      name: _str(json['name']) ?? '',
      headCount: _int(json['head_count']) ?? 0,
      reference: _str(json['reference']),
      species: _str(json['species']),
      breed: _str(json['breed']),
      status: _str(json['status']),
      startedOn: _str(json['started_on']),
    );
  }
}

/// Une opération agricole (travail planifié).
class FarmOperation {
  const FarmOperation({
    required this.id,
    required this.title,
    this.opType,
    this.status,
    this.priority,
    this.plannedStartAt,
  });

  final int id;
  final String title;
  final String? opType;
  final String? status;
  final String? priority;
  final String? plannedStartAt;

  factory FarmOperation.fromJson(Map<String, dynamic> json) {
    return FarmOperation(
      id: _int(json['id']) ?? 0,
      title: _str(json['title']) ?? '',
      opType: _str(json['op_type']),
      status: _str(json['status']),
      priority: _str(json['priority']),
      plannedStartAt: _str(json['planned_start_at']),
    );
  }
}

/// Une parcelle.
class FarmParcel {
  const FarmParcel({required this.id, required this.name, this.status});

  final int id;
  final String name;
  final String? status;

  factory FarmParcel.fromJson(Map<String, dynamic> json) {
    return FarmParcel(
      id: _int(json['id']) ?? 0,
      name: _str(json['name']) ?? '',
      status: _str(json['status']),
    );
  }
}

/// Compteurs d'une section du tableau de bord.
class FarmSectionCount {
  const FarmSectionCount({this.count, this.state});

  final int? count;
  final String? state;

  factory FarmSectionCount.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const FarmSectionCount();
    return FarmSectionCount(
      count: _int(json['count']),
      state: _str(json['state']),
    );
  }
}

/// Tableau de bord de l'exploitation.
class FarmDashboard {
  const FarmDashboard({
    this.generatedAt,
    this.enabledCapabilities = const [],
    this.livestockBatches,
    this.presentHead,
    this.healthRemindersDue,
    this.todayOperations,
    this.lateOperations,
    this.parcels,
    this.emptyStateCode,
    this.emptyStateNextAction,
  });

  final String? generatedAt;
  final List<String> enabledCapabilities;
  final int? livestockBatches;
  final int? presentHead;
  final int? healthRemindersDue;
  final int? todayOperations;
  final int? lateOperations;
  final int? parcels;
  final String? emptyStateCode;
  final String? emptyStateNextAction;

  factory FarmDashboard.fromJson(Map<String, dynamic> json) {
    final sections = json['sections'];
    final map = sections is Map
        ? sections.cast<String, dynamic>()
        : const <String, dynamic>{};

    final livestock = map['livestock'];
    final livestockMap = livestock is Map
        ? livestock.cast<String, dynamic>()
        : null;
    final today = FarmSectionCount.fromJson(
      map['today_operations'] is Map
          ? (map['today_operations'] as Map).cast<String, dynamic>()
          : null,
    );
    final late = FarmSectionCount.fromJson(
      map['late_operations'] is Map
          ? (map['late_operations'] as Map).cast<String, dynamic>()
          : null,
    );
    final parcels = FarmSectionCount.fromJson(
      map['parcels'] is Map
          ? (map['parcels'] as Map).cast<String, dynamic>()
          : null,
    );
    final empty = json['empty_state'];
    final emptyMap = empty is Map ? empty.cast<String, dynamic>() : null;
    final capabilities = json['enabled_capabilities'];

    return FarmDashboard(
      generatedAt: _str(json['generated_at']),
      enabledCapabilities: capabilities is List
          ? capabilities.whereType<String>().toList()
          : const [],
      livestockBatches: livestockMap == null
          ? null
          : _int(livestockMap['batches']),
      presentHead: livestockMap == null
          ? null
          : _int(livestockMap['present_head']),
      healthRemindersDue: livestockMap == null
          ? null
          : _int(livestockMap['health_reminders_due']),
      todayOperations: today.count,
      lateOperations: late.count,
      parcels: parcels.count,
      emptyStateCode: emptyMap == null ? null : _str(emptyMap['code']),
      emptyStateNextAction: emptyMap == null
          ? null
          : _str(emptyMap['next_action']),
    );
  }
}

/// Synthèse de l'élevage.
class FarmLivestockSummary {
  const FarmLivestockSummary({
    this.presentHeadBySpecies = const {},
    this.production = const [],
    this.alerts = const [],
    this.costsComplete,
  });

  final Map<String, int> presentHeadBySpecies;
  final List<FarmProductionRecord> production;
  final List<FarmAlert> alerts;

  /// `null` = inconnu ; `false` = total partiel (jamais présenté comme complet).
  final bool? costsComplete;

  factory FarmLivestockSummary.fromJson(Map<String, dynamic> json) {
    final bySpecies = json['present_head_count_by_species'];
    final production = json['production'];
    final alerts = json['alerts'];
    final costs = json['costs'];

    return FarmLivestockSummary(
      presentHeadBySpecies: bySpecies is Map
          ? bySpecies.map((k, v) => MapEntry(k.toString(), _int(v) ?? 0))
          : const {},
      production: production is List
          ? production
                .whereType<Map>()
                .map(
                  (e) =>
                      FarmProductionRecord.fromJson(e.cast<String, dynamic>()),
                )
                .toList()
          : const [],
      alerts: alerts is List
          ? alerts
                .whereType<Map>()
                .map((e) => FarmAlert.fromJson(e.cast<String, dynamic>()))
                .toList()
          : const [],
      costsComplete: costs is Map ? costs['is_complete'] == true : null,
    );
  }
}

/// Une ligne de production animale.
class FarmProductionRecord {
  const FarmProductionRecord({
    required this.productionType,
    required this.unit,
    required this.quantity,
    required this.records,
  });

  final String productionType;
  final String unit;
  final double quantity;
  final int records;

  factory FarmProductionRecord.fromJson(Map<String, dynamic> json) {
    return FarmProductionRecord(
      productionType: _str(json['production_type']) ?? '',
      unit: _str(json['unit']) ?? '',
      quantity: _double(json['quantity']) ?? 0,
      records: _int(json['records']) ?? 0,
    );
  }
}

/// Une alerte d'élevage.
class FarmAlert {
  const FarmAlert({this.kind, this.title, this.dueAt});

  final String? kind;
  final String? title;
  final String? dueAt;

  factory FarmAlert.fromJson(Map<String, dynamic> json) {
    return FarmAlert(
      kind: _str(json['kind']),
      title: _str(json['title']),
      dueAt: _str(json['due_at']),
    );
  }
}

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
