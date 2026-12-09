import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/providers/core_providers.dart';
import 'package:leopardo_core/models/production.dart';

/// État producteur de l'utilisateur courant.
///
/// `GET /production/producers/me` renvoie `is_producer: false` plutôt qu'un
/// 404 : un employé qui n'est pas producteur n'est pas une erreur, c'est un
/// état normal que l'écran doit expliquer.
final productionProducerStateProvider = FutureProvider<ProductionProducerState>(
  (ref) async {
    final repo = ref.watch(productionRepositoryProvider);
    return repo.getProducerState();
  },
);

/// Ordres de production visibles pour l'acteur.
final productionWorkOrdersProvider = FutureProvider<List<ProductionWorkOrder>>((
  ref,
) async {
  final repo = ref.watch(productionRepositoryProvider);
  return repo.listWorkOrders();
});

/// Détail d'un ordre de production (tâches + besoins matière).
final productionWorkOrderProvider =
    FutureProvider.family<ProductionWorkOrder, int>((ref, id) async {
      final repo = ref.watch(productionRepositoryProvider);
      return repo.getWorkOrder(id);
    });
