import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/api/api_payload.dart';
import 'package:leopardo_core/models/farm.dart';

/// Accès aux routes de la verticale **FARM OS** (BC-37).
///
/// Chaque méthode appelle un endpoint RÉEL de
/// `api/routes/modules/farm_os.php`. Le module est protégé par
/// `module:farm_os` : un tenant sans le flag reçoit 403, que l'écran traduit
/// en « module non activé » plutôt qu'en panne.
class FarmRepository {
  const FarmRepository(this.apiClient);

  final ApiClient apiClient;

  static const _readTimeout = Duration(seconds: 10);

  /// `GET /farm/dashboard`.
  Future<FarmDashboard> getDashboard() async {
    final response = await apiClient.requestWithRetry(
      '/farm/dashboard',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return FarmDashboard.fromJson(extractDataMap(response.data));
  }

  /// `GET /farm/livestock/batches`.
  Future<List<FarmLivestockBatch>> listLivestockBatches({
    int perPage = 50,
  }) async {
    final response = await apiClient.requestWithRetry(
      '/farm/livestock/batches',
      queryParameters: {'per_page': perPage},
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return extractDataList(response.data)
        .whereType<Map>()
        .map((e) => FarmLivestockBatch.fromJson(e.cast<String, dynamic>()))
        .toList();
  }

  /// `GET /farm/livestock/summary`.
  Future<FarmLivestockSummary> getLivestockSummary() async {
    final response = await apiClient.requestWithRetry(
      '/farm/livestock/summary',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return FarmLivestockSummary.fromJson(extractDataMap(response.data));
  }

  /// `GET /farm/operations/today`.
  Future<List<FarmOperation>> listOperationsToday() async {
    final response = await apiClient.requestWithRetry(
      '/farm/operations/today',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return extractDataList(response.data)
        .whereType<Map>()
        .map((e) => FarmOperation.fromJson(e.cast<String, dynamic>()))
        .toList();
  }

  /// `GET /farm/operations/late`.
  Future<List<FarmOperation>> listOperationsLate() async {
    final response = await apiClient.requestWithRetry(
      '/farm/operations/late',
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return extractDataList(response.data)
        .whereType<Map>()
        .map((e) => FarmOperation.fromJson(e.cast<String, dynamic>()))
        .toList();
  }

  /// `GET /farm/parcels`.
  Future<List<FarmParcel>> listParcels({int perPage = 50}) async {
    final response = await apiClient.requestWithRetry(
      '/farm/parcels',
      queryParameters: {'per_page': perPage},
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return extractDataList(response.data)
        .whereType<Map>()
        .map((e) => FarmParcel.fromJson(e.cast<String, dynamic>()))
        .toList();
  }
}
