import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/providers/core_providers.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/features/production/providers/production_provider.dart';
import 'package:leopardo_core/models/production.dart';

/// Écran **Production** — le producteur terrain agit sur ses ordres.
///
/// Migré depuis l ancienne application Expo interne
/// (`screens/modules/ProductionScreen.tsx`). Aucune app Flutter ne portait ce
/// parcours avant la suppression d'Expo.
///
/// ## Ce que l'écran fait
///
/// - lit `GET /production/producers/me` : un non-producteur voit un état
///   explicite, pas une erreur ;
/// - liste `GET /production/work-orders` ;
/// - termine une tâche via
///   `POST /production/work-orders/{id}/tasks/{task}/complete`.
///
/// ## Ce qu'il ne fait pas
///
/// Il ne décide pas si un ordre peut démarrer ni si la matière est couverte :
/// il affiche `allowed_transitions` et `materials_covered` renvoyés par l'API.
class ProductionScreen extends ConsumerWidget {
  const ProductionScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final producerAsync = ref.watch(productionProducerStateProvider);

    return Scaffold(
      backgroundColor: MobileSurface.background,
      appBar: MobileTopBar(
        title: 'Production',
        subtitle: 'Ordres, taches et matieres',
      ),
      body: producerAsync.when(
        loading: () => const MobileEmptyLoading(label: 'Chargement production'),
        error: (error, _) => ListView(
          padding: const EdgeInsets.all(20),
          children: [
            MobileErrorPanel(
              message: error.toString(),
              onRetry: () => ref.invalidate(productionProducerStateProvider),
            ),
          ],
        ),
        data: (producer) {
          if (!producer.isProducer) {
            return ListView(
              padding: const EdgeInsets.fromLTRB(20, 80, 20, 40),
              children: const [
                EmptyState(
                  icon: Icons.precision_manufacturing_outlined,
                  title: 'Vous n etes pas producteur',
                  description:
                      'Cet espace sert aux producteurs d atelier. Demandez a votre responsable de vous declarer producteur pour voir vos ordres de production.',
                ),
              ],
            );
          }
          return const _WorkOrderList();
        },
      ),
    );
  }
}

class _WorkOrderList extends ConsumerWidget {
  const _WorkOrderList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ordersAsync = ref.watch(productionWorkOrdersProvider);

    return RefreshIndicator(
      onRefresh: () async {
        await ref.refresh(productionWorkOrdersProvider.future).then((_) {});
      },
      child: ordersAsync.when(
        loading: () => const MobileEmptyLoading(label: 'Chargement ordres'),
        error: (error, _) => ListView(
          padding: const EdgeInsets.all(20),
          children: [
            MobileErrorPanel(
              message: error.toString(),
              onRetry: () => ref.invalidate(productionWorkOrdersProvider),
            ),
          ],
        ),
        data: (orders) {
          if (orders.isEmpty) {
            return ListView(
              padding: const EdgeInsets.fromLTRB(20, 80, 20, 40),
              children: const [
                EmptyState(
                  icon: Icons.inventory_2_outlined,
                  title: 'Aucun ordre de production',
                  description:
                      'Aucun ordre ne vous est affecte pour le moment. Les nouveaux ordres apparaitront ici.',
                ),
              ],
            );
          }
          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 40),
            itemCount: orders.length,
            itemBuilder: (_, index) => _WorkOrderCard(order: orders[index]),
          );
        },
      ),
    );
  }
}

class _WorkOrderCard extends ConsumerStatefulWidget {
  const _WorkOrderCard({required this.order});

  final ProductionWorkOrder order;

  @override
  ConsumerState<_WorkOrderCard> createState() => _WorkOrderCardState();
}

class _WorkOrderCardState extends ConsumerState<_WorkOrderCard> {
  bool _busy = false;

  Future<void> _completeTask(ProductionTask task) async {
    setState(() => _busy = true);
    try {
      await ref.read(productionRepositoryProvider).completeTask(
            workOrderId: widget.order.id,
            taskId: task.id,
          );
      ref.invalidate(productionWorkOrdersProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Tache terminee')),
        );
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Echec : $error')),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final order = widget.order;
    final myTasks = order.myOpenTasks;

    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: MobileSurface.card,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  order.productLabel,
                  style: const TextStyle(
                    fontSize: AppTypography.sizeBody,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              _StatusChip(status: order.status),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '${order.reference} · x${_qty(order.quantity)}',
            style: const TextStyle(
              fontSize: AppTypography.sizeCaptionLarge,
              color: AppColors.textMuted,
            ),
          ),
          if (order.progress?.percent != null) ...[
            const SizedBox(height: 10),
            LinearProgressIndicator(
              value: (order.progress!.percent! / 100).clamp(0, 1),
              minHeight: 6,
              borderRadius: BorderRadius.circular(4),
            ),
          ],
          if (order.materialsCovered == false) ...[
            const SizedBox(height: 8),
            const Text(
              'Matiere incomplete : demarrage bloque par le serveur.',
              style: TextStyle(
                fontSize: AppTypography.sizeCaptionLarge,
                color: AppColors.warning,
              ),
            ),
          ],
          if (myTasks.isNotEmpty) ...[
            const SizedBox(height: 12),
            const Text(
              'Mes taches',
              style: TextStyle(
                fontSize: AppTypography.sizeBodyCompact,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 6),
            ...myTasks.map(
              (task) => Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        task.label,
                        style: const TextStyle(
                          fontSize: AppTypography.sizeBodyCompact,
                        ),
                      ),
                    ),
                    TextButton(
                      onPressed: _busy ? null : () => _completeTask(task),
                      child: const Text('Terminer'),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  static String _qty(double value) =>
      value == value.roundToDouble() ? value.toInt().toString() : '$value';
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({required this.status});

  final ProductionWorkOrderStatus status;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.rh.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        status.apiValue.replaceAll('_', ' '),
        style: const TextStyle(
          fontSize: AppTypography.sizeCaption,
          fontWeight: FontWeight.w600,
          color: AppColors.rh,
        ),
      ),
    );
  }
}
