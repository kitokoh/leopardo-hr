import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/glass_card.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';
import 'package:leopardo_core/l10n/l10n.dart';

import '../../core/platform_providers.dart';
import '../platform/platform_models.dart';

final platformConnectorCatalogProvider =
    FutureProvider<List<PlatformConnectorType>>((ref) {
      return ref.watch(platformRepositoryProvider).platformConnectorCatalog();
    });

final platformConnectorsProvider =
    FutureProvider<List<PlatformConnectorConnection>>((ref) {
      return ref.watch(platformRepositoryProvider).platformConnectors();
    });

class PlatformConnectorsScreen extends ConsumerWidget {
  const PlatformConnectorsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final connections = ref.watch(platformConnectorsProvider);
    final catalog = ref.watch(platformConnectorCatalogProvider);
    final l10n = context.l10n;

    return MobilePage(
      appBar: MobileTopBar(
        title: l10n.platformSettingsConnectorsTitle,
        subtitle: l10n.platformSettingsConnectorsSubtitle,
        actions: [
          IconButton(
            tooltip: l10n.platformSettingsAddConnector,
            onPressed: catalog.hasValue
                ? () => _showConnectorForm(
                    context,
                    ref,
                    catalog: catalog.value ?? const [],
                  )
                : null,
            icon: const Icon(Icons.add_link_rounded),
          ),
        ],
      ),
      children: [
        catalog.when(
          data: (_) => const SizedBox.shrink(),
          loading: () => const SizedBox.shrink(),
          error: (error, _) => MobileErrorPanel(
            message: error.toString(),
            onRetry: () => ref.invalidate(platformConnectorCatalogProvider),
          ),
        ),
        connections.when(
          data: (items) => items.isEmpty
              ? GlassCard(child: Text(l10n.platformSettingsConnectorNoItems))
              : Column(
                  children: [
                    for (final connection in items) ...[
                      _ConnectorCard(
                        connection: connection,
                        catalog: catalog.value ?? const [],
                      ),
                      const SizedBox(height: 12),
                    ],
                  ],
                ),
          loading: () =>
              MobileEmptyLoading(label: l10n.accountingportalLoading),
          error: (error, _) => MobileErrorPanel(
            message: error.toString(),
            onRetry: () => ref.invalidate(platformConnectorsProvider),
          ),
        ),
        const SizedBox(height: 16),
        GlassCard(
          child: Text(
            l10n.platformSettingsSecretsHint,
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

class _ConnectorCard extends ConsumerWidget {
  const _ConnectorCard({required this.connection, required this.catalog});

  final PlatformConnectorConnection connection;
  final List<PlatformConnectorType> catalog;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final type = _typeFor(catalog, connection.catalogKey);
    final statusColor = switch (connection.status) {
      'active' => AppColors.success,
      'error' => AppColors.danger,
      _ => AppColors.warning,
    };
    final canActivate =
        connection.status != 'active' &&
        connection.lastCheckStatus == 'validated';

    return GlassCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  connection.label,
                  style: const TextStyle(
                    fontSize: AppTypography.sizeBodyLarge,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              IconButton(
                tooltip: l10n.platformSettingsEdit,
                onPressed: type == null
                    ? null
                    : () => _showConnectorForm(
                        context,
                        ref,
                        catalog: catalog,
                        connection: connection,
                        type: type,
                      ),
                icon: const Icon(Icons.edit_rounded),
              ),
            ],
          ),
          Text(type?.label ?? connection.catalogKey),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              Chip(
                avatar: Icon(Icons.circle, size: 10, color: statusColor),
                label: Text(
                  l10n.platformSettingsConnectorStatus(connection.status),
                ),
              ),
              if (connection.isDefault)
                Chip(label: Text(l10n.platformSettingsConnectorDefaultBadge)),
              if (connection.lastCheckStatus != null)
                Chip(
                  label: Text(
                    l10n.platformSettingsConnectorLastCheck(
                      connection.lastCheckStatus!,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            alignment: WrapAlignment.end,
            spacing: 6,
            runSpacing: 4,
            children: [
              TextButton.icon(
                onPressed: () => _testConnector(context, ref, connection.id),
                icon: const Icon(Icons.wifi_tethering_rounded, size: 17),
                label: Text(l10n.platformSettingsTest),
              ),
              if (connection.status == 'active')
                TextButton.icon(
                  onPressed: () => _setConnectorStatus(
                    context,
                    ref,
                    connection.id,
                    'revoked',
                  ),
                  icon: const Icon(Icons.pause_circle_outline, size: 17),
                  label: Text(l10n.platformSettingsConnectorRevoke),
                )
              else
                TextButton.icon(
                  onPressed: canActivate
                      ? () => _setConnectorStatus(
                          context,
                          ref,
                          connection.id,
                          'active',
                        )
                      : null,
                  icon: const Icon(Icons.check_circle_outline, size: 17),
                  label: Text(l10n.platformSettingsConnectorActivate),
                ),
              IconButton(
                tooltip: l10n.platformSettingsConnectorDelete,
                onPressed: () => _deleteConnector(context, ref, connection),
                icon: const Icon(Icons.delete_outline_rounded),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

Future<void> _showConnectorForm(
  BuildContext context,
  WidgetRef ref, {
  required List<PlatformConnectorType> catalog,
  PlatformConnectorConnection? connection,
  PlatformConnectorType? type,
}) async {
  final l10n = context.l10n;
  var selectedType = type ?? (catalog.isNotEmpty ? catalog.first : null);
  if (selectedType == null) return;

  final labelController = TextEditingController(
    text: connection?.label ?? selectedType.label,
  );
  final fieldControllers = <String, TextEditingController>{};
  final selectedValues = <String, String>{};
  for (final field in selectedType.fields) {
    if (field.secret) {
      fieldControllers[field.key] = TextEditingController();
      continue;
    }
    final value = connection?.config[field.key]?.toString() ?? '';
    if (field.type == 'select') {
      if (field.options.contains(value)) selectedValues[field.key] = value;
    } else {
      fieldControllers[field.key] = TextEditingController(text: value);
    }
  }
  var isDefault = connection?.isDefault ?? false;
  var saving = false;

  await showDialog<void>(
    context: context,
    builder: (dialogContext) => StatefulBuilder(
      builder: (dialogContext, setState) {
        final activeFields = selectedType!.fields;
        return AlertDialog(
          title: Text(
            connection == null
                ? l10n.platformSettingsAddConnector
                : l10n.platformSettingsEdit,
          ),
          content: SizedBox(
            width: 560,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (connection == null)
                    DropdownButtonFormField<String>(
                      initialValue: selectedType!.key,
                      decoration: InputDecoration(
                        labelText: l10n.platformSettingsConnectorType,
                      ),
                      items: [
                        for (final item in catalog)
                          DropdownMenuItem(
                            value: item.key,
                            child: Text(item.label),
                          ),
                      ],
                      onChanged: (key) {
                        final next = _typeFor(catalog, key ?? '');
                        if (next == null) return;
                        final previousType = selectedType!;
                        setState(() {
                          if (labelController.text == previousType.label) {
                            labelController.text = next.label;
                          }
                          selectedType = next;
                          for (final controller in fieldControllers.values) {
                            controller.dispose();
                          }
                          fieldControllers.clear();
                          selectedValues.clear();
                          for (final field in next.fields) {
                            if (field.secret || field.type != 'select') {
                              fieldControllers[field.key] =
                                  TextEditingController();
                            }
                          }
                        });
                      },
                    ),
                  TextField(
                    controller: labelController,
                    decoration: InputDecoration(
                      labelText: l10n.platformSettingsConnectorLabel,
                    ),
                  ),
                  for (final field in activeFields)
                    _ConnectorFieldInput(
                      field: field,
                      controller: fieldControllers[field.key],
                      selectedValue: selectedValues[field.key],
                      existingSecret: connection?.secrets[field.key],
                      required:
                          field.required &&
                          !(field.secret &&
                              (connection?.secrets[field.key]?.configured ??
                                  false)),
                      onSelected: (value) =>
                          setState(() => selectedValues[field.key] = value),
                    ),
                  SwitchListTile.adaptive(
                    contentPadding: EdgeInsets.zero,
                    title: Text(l10n.platformSettingsConnectorDefault),
                    value: isDefault,
                    onChanged: (value) => setState(() => isDefault = value),
                  ),
                  const SizedBox(height: 8),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      l10n.platformSettingsSecretsHint,
                      style: const TextStyle(
                        fontSize: AppTypography.sizeCaptionLarge,
                        height: 1.4,
                      ),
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
                      if (labelController.text.trim().isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              l10n.platformSettingsConnectorRequired,
                            ),
                          ),
                        );
                        return;
                      }
                      PlatformConnectorField? missingField;
                      for (final field in activeFields) {
                        final value = field.type == 'select'
                            ? selectedValues[field.key] ?? ''
                            : fieldControllers[field.key]?.text.trim() ?? '';
                        final alreadyConfiguredSecret =
                            field.secret &&
                            (connection?.secrets[field.key]?.configured ??
                                false);
                        if (field.required &&
                            value.isEmpty &&
                            !alreadyConfiguredSecret) {
                          missingField = field;
                          break;
                        }
                      }
                      if (missingField != null) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              '${missingField.label}: ${l10n.platformSettingsConnectorRequired}',
                            ),
                          ),
                        );
                        return;
                      }

                      final config = <String, String>{};
                      final secrets = <String, String>{};
                      for (final field in activeFields) {
                        final value = field.type == 'select'
                            ? selectedValues[field.key] ?? ''
                            : fieldControllers[field.key]?.text.trim() ?? '';
                        if (value.isEmpty) continue;
                        (field.secret ? secrets : config)[field.key] = value;
                      }

                      setState(() => saving = true);
                      try {
                        final repository = ref.read(platformRepositoryProvider);
                        if (connection == null) {
                          await repository.createPlatformConnector(
                            catalogKey: selectedType!.key,
                            label: labelController.text,
                            config: config,
                            secrets: secrets,
                            isDefault: isDefault,
                          );
                        } else {
                          await repository.updatePlatformConnector(
                            id: connection.id,
                            label: labelController.text,
                            config: config,
                            secrets: secrets,
                            isDefault: isDefault,
                          );
                        }
                        if (!context.mounted) return;
                        Navigator.pop(dialogContext);
                        ref.invalidate(platformConnectorsProvider);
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
        );
      },
    ),
  );

  labelController.dispose();
  for (final controller in fieldControllers.values) {
    controller.dispose();
  }
}

class _ConnectorFieldInput extends StatelessWidget {
  const _ConnectorFieldInput({
    required this.field,
    required this.controller,
    required this.selectedValue,
    required this.existingSecret,
    required this.required,
    required this.onSelected,
  });

  final PlatformConnectorField field;
  final TextEditingController? controller;
  final String? selectedValue;
  final PlatformSecretStatus? existingSecret;
  final bool required;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final decoration = InputDecoration(
      labelText: field.label,
      hintText: field.secret && existingSecret?.configured == true
          ? existingSecret?.mask
          : field.placeholder,
      helperText: field.help,
      suffixIcon: field.secret && existingSecret?.configured == true
          ? const Icon(Icons.lock_outline, size: 18)
          : null,
    );

    if (field.type == 'select' && field.options.isNotEmpty) {
      return DropdownButtonFormField<String>(
        initialValue: field.options.contains(selectedValue)
            ? selectedValue
            : null,
        decoration: decoration,
        items: [
          for (final option in field.options)
            DropdownMenuItem(
              value: option,
              child: Text(field.optionLabels[option] ?? option),
            ),
        ],
        validator: required
            ? (value) => value == null || value.isEmpty
                  ? l10n.platformSettingsConnectorRequired
                  : null
            : null,
        onChanged: (value) {
          if (value != null) onSelected(value);
        },
      );
    }

    final keyboardType = switch (field.type) {
      'email' => TextInputType.emailAddress,
      'url' => TextInputType.url,
      'tel' => TextInputType.phone,
      'number' => TextInputType.number,
      'textarea' => TextInputType.multiline,
      _ => TextInputType.text,
    };
    return TextField(
      controller: controller,
      keyboardType: keyboardType,
      obscureText: field.secret || field.type == 'password',
      autocorrect: false,
      enableSuggestions: false,
      maxLines: field.type == 'textarea' ? 3 : 1,
      decoration: decoration.copyWith(
        suffixIcon: field.secret && existingSecret?.configured == true
            ? const Icon(Icons.lock_outline, size: 18)
            : null,
      ),
    );
  }
}

Future<void> _testConnector(BuildContext context, WidgetRef ref, int id) async {
  final l10n = context.l10n;
  try {
    final result = await ref
        .read(platformRepositoryProvider)
        .testPlatformConnector(id);
    if (!context.mounted) return;
    ref.invalidate(platformConnectorsProvider);
    final check = (result['check'] as Map?)?.cast<String, dynamic>() ?? {};
    final status = check['status']?.toString() ?? 'UNKNOWN';
    final ok = status == 'validated';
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
    ref.invalidate(platformConnectorsProvider);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(l10n.platformSettingsTestFailed('ERROR'))),
    );
  }
}

Future<void> _setConnectorStatus(
  BuildContext context,
  WidgetRef ref,
  int id,
  String status,
) async {
  final l10n = context.l10n;
  try {
    await ref
        .read(platformRepositoryProvider)
        .setPlatformConnectorStatus(id: id, status: status);
    if (!context.mounted) return;
    ref.invalidate(platformConnectorsProvider);
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(l10n.platformSettingsSaved)));
  } catch (_) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(l10n.platformSettingsTestFailed('ERROR'))),
    );
  }
}

Future<void> _deleteConnector(
  BuildContext context,
  WidgetRef ref,
  PlatformConnectorConnection connection,
) async {
  final l10n = context.l10n;
  final confirmed = await showDialog<bool>(
    context: context,
    builder: (dialogContext) => AlertDialog(
      title: Text(l10n.platformSettingsConnectorDelete),
      content: Text(l10n.platformSettingsConnectorDeleteConfirm),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(dialogContext, false),
          child: Text(l10n.platformSettingsCancel),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(dialogContext, true),
          child: Text(l10n.platformSettingsConnectorDelete),
        ),
      ],
    ),
  );
  if (confirmed != true) return;

  try {
    await ref
        .read(platformRepositoryProvider)
        .deletePlatformConnector(connection.id);
    if (!context.mounted) return;
    ref.invalidate(platformConnectorsProvider);
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(l10n.platformSettingsSaved)));
  } catch (_) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(l10n.platformSettingsTestFailed('ERROR'))),
    );
  }
}

PlatformConnectorType? _typeFor(
  List<PlatformConnectorType> catalog,
  String key,
) {
  for (final type in catalog) {
    if (type.key == key) return type;
  }
  return null;
}
