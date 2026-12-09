import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_core/core/widgets/payroll_compliance_pill.dart';
import 'package:leopardo_core/models/payment_document.dart';
import 'package:leopardo_core/models/payroll_balance.dart';
import 'package:leopardo_manager/core/providers/core_providers.dart';
import 'package:leopardo_core/features/payrolls/providers/payroll_provider.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:leopardo_core/core/widgets/glass_card.dart';
import 'package:intl/intl.dart';
import 'package:leopardo_core/core/i18n/device_locale.dart';
import 'package:leopardo_core/core/utils/currency_format.dart';

class PayrollListScreen extends ConsumerStatefulWidget {
  const PayrollListScreen({super.key});

  @override
  ConsumerState<PayrollListScreen> createState() => _PayrollListScreenState();
}

class _PayrollListScreenState extends ConsumerState<PayrollListScreen> {
  int? _downloadingId;
  int? _downloadingDocumentId;

  Future<void> _downloadPdf(int payslipId) async {
    setState(() => _downloadingId = payslipId);
    try {
      final repo = ref.read(payrollRepositoryProvider);
      final path = await repo.downloadPayslipPdf(payslipId);
      if (!mounted) return;

      final uri = Uri.file(path);
      final canLaunch = await canLaunchUrl(uri);
      if (!mounted) return;

      if (canLaunch) {
        await launchUrl(uri);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(context.l10n.payrollPdfDownloaded(path)),
            backgroundColor: AppColors.success,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.payrollError(e.toString())),
          backgroundColor: AppColors.danger,
        ),
      );
    } finally {
      if (mounted) setState(() => _downloadingId = null);
    }
  }

  Future<void> _downloadPaymentDocument(PaymentDocument document) async {
    setState(() => _downloadingDocumentId = document.id);
    try {
      final repo = ref.read(payrollRepositoryProvider);
      final path = await repo.downloadPaymentDocument(document);
      if (!mounted) return;

      final uri = Uri.file(path);
      final canLaunch = await canLaunchUrl(uri);
      if (!mounted) return;

      if (canLaunch) {
        await launchUrl(uri);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(context.l10n.payrollDocumentDownloaded(path)),
            backgroundColor: AppColors.success,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.payrollDocumentUnavailable(e.toString())),
          backgroundColor: AppColors.danger,
        ),
      );
    } finally {
      if (mounted) setState(() => _downloadingDocumentId = null);
    }
  }

  void _showPaymentDocuments(int payrollRunId) {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: MobileSurface.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) => Consumer(
        builder: (context, ref, _) {
          final documentsAsync = ref.watch(
            payrollPaymentDocumentsProvider(payrollRunId),
          );
          return _PayrollDocumentsSheet(
            documentsAsync: documentsAsync,
            downloadingId: _downloadingDocumentId,
            onRefresh: () => ref.refresh(
              payrollPaymentDocumentsProvider(payrollRunId).future,
            ),
            onDownload: _downloadPaymentDocument,
          );
        },
      ),
    );
  }

  Future<void> _refresh() async {
    await Future.wait([
      ref.refresh(payrollMobileSummaryProvider.future),
      ref.refresh(payrollsProvider.future),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final payrollsAsync = ref.watch(payrollsProvider);
    final summaryAsync = ref.watch(payrollMobileSummaryProvider);

    return Scaffold(
      backgroundColor: MobileSurface.background,
      appBar: MobileTopBar(
        title: context.l10n.payrollTeamTitle,
        subtitle: context.l10n.payrollTeamSubtitle,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: MobileSurface.secondary),
          tooltip: context.l10n.back,
          onPressed: () => context.pop(),
        ),
      ),
      body: RefreshIndicator(
        color: AppColors.rh,
        backgroundColor: MobileSurface.background,
        onRefresh: _refresh,
        child: payrollsAsync.when(
          data: (payrolls) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(20),
            children: [
              _SummaryCard(summaryAsync: summaryAsync),
              const SizedBox(height: 16),
              Text(
                context.l10n.payrollRecentPayslips,
                style: AppTypography.bodySmall.copyWith(
                  color: MobileSurface.text,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 10),
              if (payrolls.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 40),
                  child: EmptyState(
                    icon: Icons.description,
                    title: context.l10n.payrollNoPayslips,
                    description: context.l10n.payrollValidatedHint,
                  ),
                )
              else
                ...payrolls.map((payroll) {
                  final isDownloading = _downloadingId == payroll.id;
                  return GlassCard(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: Row(
                      children: [
                        const MobileIconBubble(
                          icon: Icons.receipt_long_outlined,
                          color: AppColors.rh,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                context.l10n.payrollMonthLabel(
                                  payroll.month,
                                  payroll.year,
                                ),
                                style: AppTypography.bodySmall.copyWith(
                                  color: MobileSurface.text,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${NumberFormat.decimalPattern(deviceIntlNumberLocale).format(payroll.netSalary)}${currencySuffix(payroll.currency)} net',
                                style: AppTypography.caption.copyWith(
                                  color: MobileSurface.secondary,
                                ),
                              ),
                              if (payroll.status == 'validated')
                                Padding(
                                  padding: const EdgeInsets.only(top: 6),
                                  child: MobileStatusPill(
                                    label: context.l10n.payrollValidated,
                                    color: AppColors.success,
                                    icon: Icons.check_circle,
                                  ),
                                ),
                              // Issue #2143 — indicateur de conformité paie
                              // (rétro-compatible : rien si le bloc est absent).
                              if (payroll.compliance != null)
                                Padding(
                                  padding: const EdgeInsets.only(top: 6),
                                  child: PayrollCompliancePill(
                                    compliance: payroll.compliance!,
                                    countryCode: payroll.countryCode,
                                  ),
                                ),
                            ],
                          ),
                        ),
                        isDownloading
                            ? SizedBox(
                                width: 24,
                                height: 24,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  semanticsLabel:
                                      context.l10n.payrollDownloading,
                                ),
                              )
                            : IconButton(
                                icon: const Icon(
                                  Icons.picture_as_pdf,
                                  color: AppColors.info,
                                ),
                                tooltip: context.l10n.payrollDownloadPayslip,
                                onPressed: payroll.pdfPath != null
                                    ? () => _downloadPdf(payroll.id)
                                    : null,
                              ),
                        IconButton(
                          icon: const Icon(
                            Icons.folder_copy_outlined,
                            color: AppColors.warning,
                          ),
                          tooltip: context.l10n.payrollPaymentDocumentsTitle,
                          onPressed: () => _showPaymentDocuments(payroll.id),
                        ),
                      ],
                    ),
                  );
                }),
            ],
          ),
          loading: () => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(20),
            children: [
              _SummaryCard(summaryAsync: summaryAsync),
              const SizedBox(height: 120),
              Center(
                child: CircularProgressIndicator(
                  semanticsLabel: context.l10n.payrollLoading,
                ),
              ),
            ],
          ),
          error: (e, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(20),
            children: [
              _SummaryCard(summaryAsync: summaryAsync),
              const SizedBox(height: 120),
              Text(
                e.toString(),
                style: const TextStyle(color: AppColors.danger),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PayrollDocumentsSheet extends StatelessWidget {
  const _PayrollDocumentsSheet({
    required this.documentsAsync,
    required this.downloadingId,
    required this.onRefresh,
    required this.onDownload,
  });

  final AsyncValue<List<PaymentDocument>> documentsAsync;
  final int? downloadingId;
  final Future<List<PaymentDocument>> Function() onRefresh;
  final ValueChanged<PaymentDocument> onDownload;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 36,
                height: 4,
                decoration: BoxDecoration(
                  color: MobileSurface.border,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: 18),
            Row(
              children: [
                const MobileIconBubble(
                  icon: Icons.folder_copy_outlined,
                  color: AppColors.warning,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    context.l10n.payrollPaymentDocuments,
                    style: AppTypography.bodySmall.copyWith(
                      color: MobileSurface.text,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                IconButton(
                  tooltip: context.l10n.refresh,
                  icon: const Icon(Icons.refresh),
                  color: MobileSurface.secondary,
                  onPressed: () {
                    onRefresh();
                  },
                ),
              ],
            ),
            const SizedBox(height: 12),
            documentsAsync.when(
              data: (documents) => documents.isEmpty
                  ? Text(
                      context.l10n.payrollNoCycleDocuments,
                      style: AppTypography.caption.copyWith(
                        color: MobileSurface.secondary,
                      ),
                    )
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      children: documents
                          .map(
                            (document) => _PaymentDocumentTile(
                              document: document,
                              isDownloading: downloadingId == document.id,
                              onDownload: onDownload,
                            ),
                          )
                          .toList(),
                    ),
              loading: () => const LinearProgressIndicator(
                minHeight: 3,
                color: AppColors.rh,
                backgroundColor: MobileSurface.surface,
              ),
              error: (_, __) => Text(
                context.l10n.payrollDocsUnavailable,
                style: AppTypography.caption.copyWith(
                  color: MobileSurface.secondary,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PaymentDocumentTile extends StatelessWidget {
  const _PaymentDocumentTile({
    required this.document,
    required this.isDownloading,
    required this.onDownload,
  });

  final PaymentDocument document;
  final bool isDownloading;
  final ValueChanged<PaymentDocument> onDownload;

  @override
  Widget build(BuildContext context) {
    final color = switch (document.status) {
      'available' => AppColors.success,
      'failed' => AppColors.danger,
      'generating' => AppColors.warning,
      _ => MobileSurface.secondary,
    };

    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Row(
        children: [
          Icon(Icons.description_outlined, size: 18, color: color),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  document.typeLabel,
                  style: AppTypography.caption.copyWith(
                    color: MobileSurface.text,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                Text(
                  document.statusLabel,
                  style: AppTypography.caption.copyWith(color: color),
                ),
              ],
            ),
          ),
          if (isDownloading)
            const SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          else
            IconButton(
              tooltip: context.l10n.exportsDownload,
              icon: const Icon(Icons.download_outlined),
              color: document.isAvailable
                  ? AppColors.info
                  : MobileSurface.secondary,
              onPressed:
                  document.isAvailable ? () => onDownload(document) : null,
            ),
        ],
      ),
    );
  }
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.summaryAsync});

  final AsyncValue<PayrollMobileSummary> summaryAsync;

  @override
  Widget build(BuildContext context) {
    return summaryAsync.when(
      data: (summary) => GlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const MobileIconBubble(
                  icon: Icons.account_balance_wallet_outlined,
                  color: AppColors.rh,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        context.l10n.payrollTeamBalance,
                        style: AppTypography.bodySmall.copyWith(
                          color: MobileSurface.text,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Text(
                        context.l10n.payrollTeamMembers(summary.items.length),
                        style: AppTypography.caption.copyWith(
                          color: MobileSurface.secondary,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            _MoneyLine(
              label: context.l10n.payrollRemainingToPay,
              value: summary.remaining,
              color: AppColors.rh,
            ),
            const SizedBox(height: 8),
            _MoneyLine(
              label: context.l10n.payrollAdvancesDeducted,
              value: summary.advances,
              color: AppColors.warning,
            ),
            // PA2-PAY-010: team-wide overtime hours/pay, satisfying the
            // dashboard's "heures supp" acceptance criterion at a glance,
            // only shown when overtime was actually recorded this cycle.
            if (summary.overtimeHours > 0) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      context.l10n.payrollOvertimeHoursTeam(
                        summary.overtimeHours.toStringAsFixed(1),
                      ),
                      style: AppTypography.caption.copyWith(
                        color: MobileSurface.secondary,
                      ),
                    ),
                  ),
                  Text(
                    // #10452 — montant locale-aware (séparateur de milliers).
                    NumberFormat.decimalPattern(deviceIntlNumberLocale)
                        .format(summary.overtimePay),
                    style: AppTypography.bodySmall.copyWith(
                      color: AppColors.info,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 12),
            ...summary.items.take(5).map(
                  (item) => Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                item.employeeName,
                                style: AppTypography.caption.copyWith(
                                  color: MobileSurface.secondary,
                                ),
                              ),
                              if (item.overtimeHours > 0)
                                Text(
                                  context.l10n.payrollOvertimeHoursItem(
                                    item.overtimeHours.toStringAsFixed(1),
                                  ),
                                  style: AppTypography.caption.copyWith(
                                    color: AppColors.info,
                                    fontSize: AppTypography.sizeCaption,
                                  ),
                                ),
                              // Issue #2143/#1872 — pastille discrète du
                              // niveau de confiance paie du pays (présente
                              // seulement si le payload l'expose).
                              if (item.compliance != null)
                                Text(
                                  _confidenceLabel(
                                    context,
                                    item.compliance!.level,
                                  ),
                                  style: AppTypography.caption.copyWith(
                                    color: _confidenceColor(
                                      item.compliance!.level,
                                    ),
                                    fontSize: AppTypography.sizeCaption,
                                  ),
                                ),
                            ],
                          ),
                        ),
                        Text(
                          '${NumberFormat.decimalPattern(deviceIntlNumberLocale).format(item.remaining)}${currencySuffix(item.currency)}',
                          style: AppTypography.caption.copyWith(
                            color: MobileSurface.text,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
          ],
        ),
      ),
      loading: () => const GlassCard(
        child: LinearProgressIndicator(
          minHeight: 3,
          color: AppColors.rh,
          backgroundColor: MobileSurface.surface,
        ),
      ),
      error: (_, __) => GlassCard(
        child: Text(
          context.l10n.payrollSummaryUnavailable,
          style: TextStyle(color: MobileSurface.secondary),
        ),
      ),
    );
  }

  // Issue #2143/#1872 — libellé + couleur du niveau de confiance paie
  // (production/pilot/placeholder/unknown), localisés via les clés ARB
  // `payrollConfidenceLevel*` (jamais de chaîne hardcodée).
  String _confidenceLabel(BuildContext context, String level) {
    final l10n = context.l10n;
    return switch (level) {
      'production' => l10n.payrollConfidenceLevelProduction,
      'placeholder' => l10n.payrollConfidenceLevelPlaceholder,
      'unknown' => l10n.payrollConfidenceLevelUnknown,
      _ => l10n.payrollConfidenceLevelPilot,
    };
  }

  Color _confidenceColor(String level) => switch (level) {
        'production' => AppColors.success,
        'placeholder' => AppColors.danger,
        'unknown' => AppColors.textMuted,
        _ => AppColors.warning,
      };
}

class _MoneyLine extends StatelessWidget {
  const _MoneyLine({
    required this.label,
    required this.value,
    required this.color,
  });

  final String label;
  final double value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            label,
            style: AppTypography.caption.copyWith(
              color: MobileSurface.secondary,
            ),
          ),
        ),
        Text(
          // #10452 — montant locale-aware (séparateur de milliers), même
          // convention que le reste de l'écran.
          NumberFormat.decimalPattern(deviceIntlNumberLocale).format(value),
          style: AppTypography.bodySmall.copyWith(
            color: color,
            fontWeight: FontWeight.w800,
          ),
        ),
      ],
    );
  }
}
