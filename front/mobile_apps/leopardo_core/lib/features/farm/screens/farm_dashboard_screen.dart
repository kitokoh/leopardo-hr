import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/features/farm/providers/farm_provider.dart';
import 'package:leopardo_core/models/farm.dart';

/// Écran **Farm OS** — tableau de bord de l'exploitation.
///
/// Migré depuis l ancienne application Expo interne
/// (`screens/modules/FarmDashboardScreen.tsx`). Aucune app Flutter ne portait
/// ce parcours avant la suppression d'Expo.
///
/// ## Ce que l'écran fait
///
/// Lit `GET /farm/dashboard`, `/farm/livestock/batches`,
/// `/farm/operations/today|late` et `/farm/parcels`, et affiche les compteurs
/// que le serveur renvoie.
///
/// ## Ce qu'il ne fait pas
///
/// Il ne calcule aucun coût ni effectif : `costs.is_complete == false` est
/// affiché comme « partiel », jamais comme un total.
class FarmDashboardScreen extends ConsumerWidget {
  const FarmDashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final dashboardAsync = ref.watch(farmDashboardProvider);

    return Scaffold(
      backgroundColor: MobileSurface.background,
      appBar: MobileTopBar(
        title: 'Exploitation',
        subtitle: 'Elevage, operations et parcelles',
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(farmDashboardProvider);
          ref.invalidate(farmLivestockBatchesProvider);
          ref.invalidate(farmOperationsTodayProvider);
          ref.invalidate(farmOperationsLateProvider);
          ref.invalidate(farmParcelsProvider);
        },
        child: dashboardAsync.when(
          loading: () =>
              const MobileEmptyLoading(label: 'Chargement exploitation'),
          error: (error, _) => ListView(
            padding: const EdgeInsets.all(20),
            children: [
              MobileErrorPanel(
                message: error.toString(),
                onRetry: () => ref.invalidate(farmDashboardProvider),
              ),
            ],
          ),
          data: (dashboard) {
            if (dashboard.emptyStateCode != null) {
              return ListView(
                padding: const EdgeInsets.fromLTRB(20, 80, 20, 40),
                children: [
                  EmptyState(
                    icon: Icons.agriculture_outlined,
                    title: 'Exploitation non configuree',
                    description:
                        dashboard.emptyStateNextAction ??
                        'Aucune donnee d exploitation pour le moment.',
                  ),
                ],
              );
            }
            return ListView(
              padding: const EdgeInsets.fromLTRB(20, 20, 20, 40),
              children: [
                _KpiGrid(dashboard: dashboard),
                const SizedBox(height: 20),
                const _SectionTitle('Operations du jour'),
                const _OperationsList(late: false),
                const SizedBox(height: 16),
                const _SectionTitle('Operations en retard'),
                const _OperationsList(late: true),
                const SizedBox(height: 16),
                const _SectionTitle('Lots d elevage'),
                const _BatchesList(),
                const SizedBox(height: 16),
                const _SectionTitle('Parcelles'),
                const _ParcelsList(),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _KpiGrid extends StatelessWidget {
  const _KpiGrid({required this.dashboard});

  final FarmDashboard dashboard;

  @override
  Widget build(BuildContext context) {
    final tiles = <Widget>[
      _Kpi(label: 'Lots', value: dashboard.livestockBatches),
      _Kpi(label: 'Tetes', value: dashboard.presentHead),
      _Kpi(label: 'Soins dus', value: dashboard.healthRemindersDue),
      _Kpi(label: 'Aujourd hui', value: dashboard.todayOperations),
      _Kpi(label: 'En retard', value: dashboard.lateOperations),
      _Kpi(label: 'Parcelles', value: dashboard.parcels),
    ];

    return Wrap(
      spacing: 10,
      runSpacing: 10,
      children: tiles
          .map(
            (tile) => SizedBox(
              width: (MediaQuery.of(context).size.width - 50) / 2,
              child: tile,
            ),
          )
          .toList(),
    );
  }
}

class _Kpi extends StatelessWidget {
  const _Kpi({required this.label, required this.value});

  final String label;
  final int? value;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: MobileSurface.card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            value?.toString() ?? '—',
            style: const TextStyle(
              fontSize: AppTypography.sizeTitleLarge,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: const TextStyle(
              fontSize: AppTypography.sizeCaptionLarge,
              color: AppColors.textMuted,
            ),
          ),
        ],
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        text,
        style: const TextStyle(
          fontSize: AppTypography.sizeBodyMedium,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class _OperationsList extends ConsumerWidget {
  const _OperationsList({required this.late});

  final bool late;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(
      late ? farmOperationsLateProvider : farmOperationsTodayProvider,
    );

    return async.when(
      loading: () => const Padding(
        padding: EdgeInsets.symmetric(vertical: 8),
        child: LinearProgressIndicator(minHeight: 3),
      ),
      error: (error, _) => Text(
        'Indisponible : $error',
        style: const TextStyle(
          fontSize: AppTypography.sizeCaptionLarge,
          color: AppColors.textMuted,
        ),
      ),
      data: (operations) {
        if (operations.isEmpty) {
          return const Text(
            'Aucune operation.',
            style: TextStyle(
              fontSize: AppTypography.sizeCaptionLarge,
              color: AppColors.textMuted,
            ),
          );
        }
        return Column(
          children: operations
              .map(
                (op) => Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: MobileSurface.card,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          op.title,
                          style: const TextStyle(
                            fontSize: AppTypography.sizeBodyCompact,
                          ),
                        ),
                      ),
                      if (op.priority != null)
                        Text(
                          op.priority!,
                          style: const TextStyle(
                            fontSize: AppTypography.sizeCaption,
                            color: AppColors.textMuted,
                          ),
                        ),
                    ],
                  ),
                ),
              )
              .toList(),
        );
      },
    );
  }
}

class _BatchesList extends ConsumerWidget {
  const _BatchesList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(farmLivestockBatchesProvider);

    return async.when(
      loading: () => const Padding(
        padding: EdgeInsets.symmetric(vertical: 8),
        child: LinearProgressIndicator(minHeight: 3),
      ),
      error: (error, _) => Text(
        'Indisponible : $error',
        style: const TextStyle(
          fontSize: AppTypography.sizeCaptionLarge,
          color: AppColors.textMuted,
        ),
      ),
      data: (batches) {
        if (batches.isEmpty) {
          return const Text(
            'Aucun lot.',
            style: TextStyle(
              fontSize: AppTypography.sizeCaptionLarge,
              color: AppColors.textMuted,
            ),
          );
        }
        return Column(
          children: batches
              .map(
                (batch) => Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: MobileSurface.card,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              batch.name,
                              style: const TextStyle(
                                fontSize: AppTypography.sizeBodyCompact,
                              ),
                            ),
                            if (batch.species != null)
                              Text(
                                batch.species!,
                                style: const TextStyle(
                                  fontSize: AppTypography.sizeCaption,
                                  color: AppColors.textMuted,
                                ),
                              ),
                          ],
                        ),
                      ),
                      Text(
                        '${batch.headCount} tetes',
                        style: const TextStyle(
                          fontSize: AppTypography.sizeCaptionLarge,
                        ),
                      ),
                    ],
                  ),
                ),
              )
              .toList(),
        );
      },
    );
  }
}

class _ParcelsList extends ConsumerWidget {
  const _ParcelsList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(farmParcelsProvider);

    return async.when(
      loading: () => const Padding(
        padding: EdgeInsets.symmetric(vertical: 8),
        child: LinearProgressIndicator(minHeight: 3),
      ),
      error: (error, _) => Text(
        'Indisponible : $error',
        style: const TextStyle(
          fontSize: AppTypography.sizeCaptionLarge,
          color: AppColors.textMuted,
        ),
      ),
      data: (parcels) {
        if (parcels.isEmpty) {
          return const Text(
            'Aucune parcelle.',
            style: TextStyle(
              fontSize: AppTypography.sizeCaptionLarge,
              color: AppColors.textMuted,
            ),
          );
        }
        return Wrap(
          spacing: 8,
          runSpacing: 8,
          children: parcels
              .map(
                (parcel) => Chip(
                  label: Text(parcel.name),
                  backgroundColor: MobileSurface.card,
                ),
              )
              .toList(),
        );
      },
    );
  }
}
