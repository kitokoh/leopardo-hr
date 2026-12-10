import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/i18n/device_locale.dart';
import 'package:leopardo_core/core/utils/currency_format.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:intl/intl.dart';
import 'package:leopardo_hr/features/contracts/providers/contract_provider.dart';

/// #10454 — l'écran suit le thème (clair/sombre) et la marque du tenant :
/// les couleurs passent par les accesseurs sensibles au thème de `AppColors`
/// (`backgroundFor`/`surfaceFor`/`textPrimaryFor`/`textSecondaryFor`) au lieu
/// de la palette sombre codée en dur, qui cassait `ThemeMode.system` et
/// écrasait `TenantTheme.apply`.
///
/// #10451 — l'état d'erreur n'expose plus `e.toString()` (URL d'API, code
/// HTTP, détail serveur) : il affiche `EmptyState` + un bouton de reprise
/// traduit, comme le reste du dépôt.
class ContractScreen extends ConsumerWidget {
  const ContractScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final contractsAsync = ref.watch(contractsProvider);
    final l10n = context.l10n;

    return Scaffold(
      // #10454 : palette sensible au theme. `AppColors.bgDark` en dur rendait
      // l'ecran sombre meme en mode clair et ecrasait le theme tenant.
      backgroundColor: AppColors.backgroundFor(context),
      appBar: AppBar(
        backgroundColor: AppColors.backgroundFor(context),
        elevation: 0,
        title: Text(
          l10n.contractsMobileTitle,
          style: AppTypography.subtitle.copyWith(
            color: AppColors.textPrimaryFor(context),
          ),
        ),
        leading: IconButton(
          icon: Icon(
            Icons.arrow_back,
            color: AppColors.textPrimaryFor(context),
          ),
          tooltip: l10n.contractsBackTooltip,
          onPressed: () => context.pop(),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () async => await ref.refresh(contractsProvider.future),
        child: contractsAsync.when(
          data: (contracts) => contracts.isEmpty
              ? ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  children: [
                    const SizedBox(height: 80),
                    EmptyState(
                      icon: Icons.description_outlined,
                      title: l10n.contractsEmptyTitle,
                      description: l10n.contractsEmptyDescription,
                    ),
                  ],
                )
              : ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(20),
                  itemCount: contracts.length,
                  itemBuilder: (context, index) {
                    final contract = contracts[index];
                    return Card(
                      color: AppColors.surfaceFor(context),
                      margin: const EdgeInsets.only(bottom: 12),
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  contract.reference,
                                  style: AppTypography.subtitle.copyWith(
                                    color: AppColors.textPrimaryFor(context),
                                  ),
                                ),
                                _StatusChip(status: contract.status),
                              ],
                            ),
                            const SizedBox(height: 8),
                            _InfoRow(
                              label: l10n.contractsLabelType,
                              value: contract.type.toUpperCase(),
                            ),
                            _InfoRow(
                              label: l10n.contractsLabelStartDate,
                              value: contract.startDate,
                            ),
                            _InfoRow(
                              label: l10n.contractsLabelEndDate,
                              value:
                                  contract.endDate ?? l10n.contractsStatusCdi,
                            ),
                            _InfoRow(
                              label: l10n.contractsLabelBaseSalary,
                              // #10452 / #10453 : formatage locale-aware.
                              // `toStringAsFixed(2)` ignorait le separateur de
                              // milliers et forcait le point decimal.
                              value:
                                  '${NumberFormat.decimalPattern(deviceIntlNumberLocale).format(contract.baseSalary)}${currencySuffix(contract.currency)}',
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
          loading: () => SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            child: SizedBox(
              height: 400,
              child: Center(
                child: CircularProgressIndicator(
                  semanticsLabel: l10n.contractsLoading,
                ),
              ),
            ),
          ),
          // #audit-mobile : l'etat d'erreur affichait `e.toString()` brut
          // (message technique non traduit, aucune action possible). Il passe
          // par EmptyState + une action de reprise, comme les autres ecrans.
          error: (e, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              const SizedBox(height: 80),
              EmptyState(
                icon: Icons.cloud_off_outlined,
                title: l10n.errorUnexpected,
                action: FilledButton.icon(
                  onPressed: () => ref.invalidate(contractsProvider),
                  icon: const Icon(Icons.refresh),
                  label: Text(l10n.retry),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({required this.status});
  final String status;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final color = switch (status) {
      'active' => AppColors.success,
      'expired' => AppColors.danger,
      // #10454 : couleur du theme, pas la constante sombre.
      'draft' => AppColors.textSecondaryFor(context),
      _ => AppColors.warning,
    };
    final label = switch (status) {
      'active' => l10n.contractsStatusActive,
      'expired' => l10n.contractsStatusExpired,
      'draft' => l10n.contractsStatusDraft,
      _ => status.toUpperCase(),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: AppTypography.sizeTiny,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({required this.label, required this.value});
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          // #10453 : les deux `Text` etaient non flexibles. Un libelle long
          // (ou une valeur large : montant localise, date) depassait la
          // largeur de la carte et levait `RenderFlex overflowed` — l'ecran
          // cassait sur petit ecran. Chaque cote prend sa part et tronque.
          Flexible(
            child: Text(
              label,
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textSecondaryFor(context),
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textPrimaryFor(context),
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}
