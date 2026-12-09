import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/providers/core_providers.dart';
import 'package:leopardo_core/models/farm.dart';

/// Tableau de bord de l'exploitation (`GET /farm/dashboard`).
final farmDashboardProvider = FutureProvider<FarmDashboard>((ref) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.getDashboard();
});

/// Lots d'élevage (`GET /farm/livestock/batches`).
final farmLivestockBatchesProvider = FutureProvider<List<FarmLivestockBatch>>((
  ref,
) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.listLivestockBatches();
});

/// Synthèse de l'élevage (`GET /farm/livestock/summary`).
final farmLivestockSummaryProvider = FutureProvider<FarmLivestockSummary>((
  ref,
) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.getLivestockSummary();
});

/// Opérations du jour (`GET /farm/operations/today`).
final farmOperationsTodayProvider = FutureProvider<List<FarmOperation>>((
  ref,
) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.listOperationsToday();
});

/// Opérations en retard (`GET /farm/operations/late`).
final farmOperationsLateProvider = FutureProvider<List<FarmOperation>>((
  ref,
) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.listOperationsLate();
});

/// Parcelles (`GET /farm/parcels`).
final farmParcelsProvider = FutureProvider<List<FarmParcel>>((ref) async {
  final repo = ref.watch(farmRepositoryProvider);
  return repo.listParcels();
});
