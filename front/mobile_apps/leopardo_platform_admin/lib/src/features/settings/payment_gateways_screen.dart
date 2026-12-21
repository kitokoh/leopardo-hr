import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/glass_card.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/l10n/l10n.dart';

import '../../core/platform_providers.dart';
import '../platform/platform_models.dart';

final platformPaymentGatewaysProvider =
    FutureProvider<List<PlatformPaymentGateway>>((ref) {
      return ref.watch(platformRepositoryProvider).paymentGateways();
    });

class PaymentGatewaysScreen extends ConsumerWidget {
  const PaymentGatewaysScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final gateways = ref.watch(platformPaymentGatewaysProvider);
    return MobilePage(
      appBar: MobileTopBar(
        title: context.l10n.platformSettingsPaymentsTitle,
        subtitle: context.l10n.platformSettingsPaymentsSubtitle,
      ),
      children: [
        gateways.when(
          data: (items) => items.isEmpty
              ? GlassCard(child: Text(context.l10n.platformSettingsSourceNone))
              : Column(
                  children: [
                    for (final gateway in items) ...[
                      _GatewayCard(gateway: gateway),
                      const SizedBox(height: 12),
                    ],
                  ],
                ),
          loading: () =>
              MobileEmptyLoading(label: context.l10n.accountingportalLoading),
          error: (error, _) => MobileErrorPanel(
            message: error.toString(),
            onRetry: () => ref.invalidate(platformPaymentGatewaysProvider),
          ),
        ),
        const SizedBox(height: 16),
        GlassCard(
          child: Text(
            context.l10n.platformSettingsSecretsHint,
            style: const TextStyle(
              fontSize: AppTypography.sizeBodyCompact,
              height: 1.45,
            ),
          ),
        ),
      ],
    );
  }
}

class _GatewayCard extends ConsumerWidget {
  const _GatewayCard({required this.gateway});

  final PlatformPaymentGateway gateway;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final sourceLabel = switch (gateway.source) {
      'database' => l10n.platformSettingsSourceDatabase,
      'env' => l10n.platformSettingsSourceEnvironment,
      _ => l10n.platformSettingsSourceNone,
    };
    final gatewayName = gateway.gateway == 'stripe' ? 'Stripe' : 'Chargily';
    final configuredSecrets = gateway.secrets.entries
        .where((entry) => entry.value.configured)
        .map((entry) => entry.key)
        .toList();

    return GlassCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  gatewayName,
                  style: const TextStyle(
                    fontSize: AppTypography.sizeSubtitle,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              IconButton(
                tooltip: l10n.platformSettingsEdit,
                onPressed: () => _editGateway(context, ref, gateway),
                icon: const Icon(Icons.edit_rounded),
              ),
            ],
          ),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              Chip(
                avatar: Icon(
                  gateway.isActive ? Icons.check_circle : Icons.pause_circle,
                  size: 16,
                  color: gateway.isActive
                      ? AppColors.success
                      : AppColors.warning,
                ),
                label: Text(
                  gateway.isActive
                      ? l10n.platformSettingsEnabled
                      : l10n.platformSettingsDisabled,
                ),
              ),
              Chip(
                label: Text(
                  gateway.mode == 'live'
                      ? l10n.platformSettingsModeLive
                      : l10n.platformSettingsModeTest,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text('${l10n.platformSettingsSource}: $sourceLabel'),
          const SizedBox(height: 4),
          Text(
            configuredSecrets.isEmpty
                ? l10n.platformSettingsSourceNone
                : '${l10n.platformSettingsEnabled}: ${configuredSecrets.join(', ')}',
            style: const TextStyle(fontSize: AppTypography.sizeCaptionLarge),
          ),
          const SizedBox(height: 12),
          Align(
            alignment: Alignment.centerRight,
            child: OutlinedButton.icon(
              onPressed: () => _testGateway(context, ref, gateway.gateway),
              icon: const Icon(Icons.wifi_tethering_rounded, size: 18),
              label: Text(l10n.platformSettingsTest),
            ),
          ),
        ],
      ),
    );
  }
}

Future<void> _editGateway(
  BuildContext context,
  WidgetRef ref,
  PlatformPaymentGateway gateway,
) async {
  final l10n = context.l10n;
  final configKeys = gateway.gateway == 'stripe'
      ? const [
          'price_pilot_monthly',
          'price_pilot_annual',
          'price_operations_monthly',
          'price_operations_annual',
          'price_enterprise_monthly',
          'price_enterprise_annual',
        ]
      : const <String>[];
  final secretKeys = gateway.gateway == 'stripe'
      ? const ['secret_key', 'webhook_secret']
      : const ['api_key', 'webhook_secret'];
  final configControllers = {
    for (final key in configKeys)
      key: TextEditingController(text: gateway.config[key]?.toString() ?? ''),
  };
  final secretControllers = {
    for (final key in secretKeys) key: TextEditingController(),
  };
  var mode = gateway.mode == 'live' ? 'live' : 'test';
  var isActive = gateway.isActive;
  var saving = false;

  await showDialog<void>(
    context: context,
    builder: (dialogContext) => StatefulBuilder(
      builder: (dialogContext, setState) => AlertDialog(
        title: Text(gateway.gateway == 'stripe' ? 'Stripe' : 'Chargily'),
        content: SizedBox(
          width: 520,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: mode,
                  decoration: InputDecoration(
                    labelText: l10n.platformSettingsMode,
                  ),
                  items: [
                    DropdownMenuItem(
                      value: 'test',
                      child: Text(l10n.platformSettingsModeTest),
                    ),
                    DropdownMenuItem(
                      value: 'live',
                      child: Text(l10n.platformSettingsModeLive),
                    ),
                  ],
                  onChanged: (value) {
                    if (value != null) setState(() => mode = value);
                  },
                ),
                SwitchListTile.adaptive(
                  contentPadding: EdgeInsets.zero,
                  title: Text(l10n.platformSettingsEnabled),
                  value: isActive,
                  onChanged: (value) => setState(() => isActive = value),
                ),
                for (final key in configKeys)
                  TextField(
                    controller: configControllers[key],
                    decoration: InputDecoration(
                      labelText: _gatewayConfigLabel(key, l10n),
                    ),
                  ),
                for (final key in secretKeys)
                  TextField(
                    controller: secretControllers[key],
                    obscureText: true,
                    autocorrect: false,
                    enableSuggestions: false,
                    decoration: InputDecoration(
                      labelText: _gatewaySecretLabel(key, l10n),
                      hintText: gateway.secrets[key]?.mask ?? '••••••••',
                    ),
                  ),
                const SizedBox(height: 12),
                Text(
                  l10n.platformSettingsSecretsHint,
                  style: const TextStyle(
                    fontSize: AppTypography.sizeCaptionLarge,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: saving ? null : () => Navigator.pop(dialogContext),
            child: Text(l10n.platformSettingsCancel),
          ),
          FilledButton(
            onPressed: saving
                ? null
                : () async {
                    setState(() => saving = true);
                    try {
                      await ref
                          .read(platformRepositoryProvider)
                          .savePaymentGateway(
                            gateway: gateway.gateway,
                            mode: mode,
                            isActive: isActive,
                            config: {
                              for (final entry in configControllers.entries)
                                entry.key: entry.value.text.trim(),
                            },
                            secrets: {
                              for (final entry in secretControllers.entries)
                                if (entry.value.text.isNotEmpty)
                                  entry.key: entry.value.text,
                            },
                          );
                      if (!context.mounted) return;
                      Navigator.pop(dialogContext);
                      ref.invalidate(platformPaymentGatewaysProvider);
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(l10n.platformSettingsSaved)),
                      );
                    } catch (_) {
                      if (dialogContext.mounted) {
                        setState(() => saving = false);
                      }
                      if (context.mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              l10n.platformSettingsTestFailed('ERROR'),
                            ),
                          ),
                        );
                      }
                    }
                  },
            child: Text(l10n.platformSettingsSave),
          ),
        ],
      ),
    ),
  );

  for (final controller in configControllers.values) {
    controller.dispose();
  }
  for (final controller in secretControllers.values) {
    controller.dispose();
  }
}

Future<void> _testGateway(
  BuildContext context,
  WidgetRef ref,
  String gateway,
) async {
  final l10n = context.l10n;
  try {
    final result = await ref
        .read(platformRepositoryProvider)
        .testPaymentGateway(gateway);
    if (!context.mounted) return;
    final ok = result['ok'] == true;
    final status = result['status']?.toString() ?? 'UNKNOWN';
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          ok
              ? l10n.platformSettingsTestOk
              : l10n.platformSettingsTestFailed(status),
        ),
      ),
    );
  } catch (_) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(l10n.platformSettingsTestFailed('ERROR'))),
    );
  }
}

String _gatewayConfigLabel(String key, AppLocalizations l10n) => switch (key) {
  'price_pilot_monthly' => l10n.platformSettingsStripePricePilotMonthly,
  'price_pilot_annual' => l10n.platformSettingsStripePricePilotAnnual,
  'price_operations_monthly' =>
    l10n.platformSettingsStripePriceOperationsMonthly,
  'price_operations_annual' => l10n.platformSettingsStripePriceOperationsAnnual,
  'price_enterprise_monthly' =>
    l10n.platformSettingsStripePriceEnterpriseMonthly,
  'price_enterprise_annual' => l10n.platformSettingsStripePriceEnterpriseAnnual,
  _ => key,
};

String _gatewaySecretLabel(String key, AppLocalizations l10n) => switch (key) {
  'secret_key' => l10n.platformSettingsSecretKey,
  'api_key' => l10n.platformSettingsApiKey,
  'webhook_secret' => l10n.platformSettingsWebhookSecret,
  _ => key,
};
