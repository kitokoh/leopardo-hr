import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/api/api_payload.dart';
import 'package:leopardo_core/models/production.dart';

/// Accès aux routes de la verticale **PRODUCTION** (BC-42).
///
/// ## Règle de ce fichier
///
/// Chaque méthode appelle un endpoint RÉEL de
/// `api/routes/modules/production.php` et nomme les champs EXACTEMENT comme la
/// FormRequest ou la Resource correspondante. Rien n'est inventé.
///
/// ## Ce que le mobile ne fait pas
///
/// Il ne décide pas si une commande peut démarrer, si la qualité est conforme,
/// ni si la matière est couverte. Ces décisions appartiennent au domaine
/// serveur. Le mobile affiche `allowed_transitions` et `materials_covered` que
/// l'API lui renvoie — il ne les recalcule pas.
class ProductionRepository {
  const ProductionRepository(this.apiClient);

  final ApiClient apiClient;

  static const _readTimeout = Duration(seconds: 10);
  static const _actionTimeout = Duration(seconds: 15);

  /// `GET /production/work-orders` — ordres visibles pour l'acteur.
  Future<List<ProductionWorkOrder>> listWorkOrders({int perPage = 50}) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders',
      queryParameters: {'per_page': perPage},
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return extractDataList(response.data)
        .whereType<Map>()
        .map((e) => ProductionWorkOrder.fromJson(e.cast<String, dynamic>()))
        .toList();
  }

  /// `GET /production/work-orders/{id}` — détail avec tâches et matières.
  Future<ProductionWorkOrder> getWorkOrder(int id) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders/$id',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return ProductionWorkOrder.fromJson(extractDataMap(response.data));
  }

  /// `GET /production/producers/me` — `is_producer: false` plutôt qu'un 404.
  Future<ProductionProducerState> getProducerState() async {
    final response = await apiClient.requestWithRetry(
      '/production/producers/me',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return ProductionProducerState.fromJson(extractDataMap(response.data));
  }

  /// `GET /production/availability` — faut-il fabriquer, et manque-t-il de la matière ?
  Future<ProductionAvailability> getAvailability({
    required int productId,
    required double quantity,
  }) async {
    final response = await apiClient.requestWithRetry(
      '/production/availability',
      queryParameters: {'product_id': productId, 'quantity': quantity},
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return ProductionAvailability.fromJson(extractDataMap(response.data));
  }

  /// `POST /production/producers/me` — se déclarer producteur.
  ///
  /// Idempotent côté serveur : un double appui retourne le profil existant.
  /// On n'envoie donc PAS de clé d'idempotence.
  Future<ProductionProducerState> declareProducer({int? workshopId}) async {
    final response = await apiClient.requestWithRetry(
      '/production/producers/me',
      method: 'POST',
      data: {if (workshopId != null) 'workshop_id': workshopId},
      maxRetriesOverride: 0,
      timeoutOverride: _actionTimeout,
    );
    return ProductionProducerState.fromJson(extractDataMap(response.data));
  }

  /// `POST /production/work-orders/{id}/start` — refusé si la matière manque.
  Future<ProductionWorkOrder> startWorkOrder(int id) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders/$id/start',
      method: 'POST',
      maxRetriesOverride: 0,
      timeoutOverride: _actionTimeout,
    );
    return ProductionWorkOrder.fromJson(extractDataMap(response.data));
  }

  /// `POST /production/work-orders/{id}/release` — sortie de production.
  Future<ProductionWorkOrder> releaseWorkOrder(int id) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders/$id/release',
      method: 'POST',
      maxRetriesOverride: 0,
      timeoutOverride: _actionTimeout,
    );
    return ProductionWorkOrder.fromJson(extractDataMap(response.data));
  }

  /// `POST /production/work-orders/{id}/tasks/{task}/complete` — terminer une tâche.
  ///
  /// C'est l'action quotidienne du producteur : elle est appelée depuis la
  /// liste, souvent sur un téléphone instable. Le serveur est idempotent sur
  /// une tâche déjà terminée, donc un rejeu réseau ne casse rien.
  Future<ProductionTask> completeTask({
    required int workOrderId,
    required int taskId,
  }) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders/$workOrderId/tasks/$taskId/complete',
      method: 'POST',
      maxRetriesOverride: 0,
      timeoutOverride: _actionTimeout,
    );
    return ProductionTask.fromJson(extractDataMap(response.data));
  }

  /// `POST /production/work-orders/{id}/tasks/{task}/assign` — affecter à un employé.
  Future<ProductionTask> assignTask({
    required int workOrderId,
    required int taskId,
    required int employeeId,
  }) async {
    final response = await apiClient.requestWithRetry(
      '/production/work-orders/$workOrderId/tasks/$taskId/assign',
      method: 'POST',
      data: {'assigned_employee_id': employeeId},
      maxRetriesOverride: 0,
      timeoutOverride: _actionTimeout,
    );
    return ProductionTask.fromJson(extractDataMap(response.data));
  }
}
