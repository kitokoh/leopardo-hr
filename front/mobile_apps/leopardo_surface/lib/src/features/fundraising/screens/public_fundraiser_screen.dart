import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/i18n/app_strings.dart';
import '../../../core/providers/app_providers.dart';
import '../domain/public_fundraiser.dart';
import '../providers/public_fundraising_providers.dart';

/// Fiche publique native d'une cagnotte partagée par slug.
///
/// La contribution s'ouvre sur la page web existante, dont le contrat de POST
/// n'offre pas encore de clé d'idempotence. Cette fiche ne crée donc pas de don
/// si la réponse réseau du client est perdue.
class PublicFundraiserScreen extends ConsumerStatefulWidget {
  const PublicFundraiserScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<PublicFundraiserScreen> createState() =>
      _PublicFundraiserScreenState();
}

class _PublicFundraiserScreenState
    extends ConsumerState<PublicFundraiserScreen> {
  bool _loading = true;
  Object? _error;
  PublicFundraiser? _fundraiser;
  List<PublicFundraiserSupporter>? _supporters;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void didUpdateWidget(covariant PublicFundraiserScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.slug != widget.slug) Future.microtask(_load);
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
      _supporters = null;
    });

    try {
      final gateway = ref.read(publicFundraisingGatewayProvider);
      final fundraiser = await gateway.fundraiser(widget.slug);
      if (!mounted) return;
      setState(() {
        _fundraiser = fundraiser;
        _loading = false;
      });

      if (fundraiser?.showSupporters == true) {
        try {
          final supporters = await gateway.supporters(widget.slug);
          if (mounted) setState(() => _supporters = supporters);
        } catch (_) {
          // La fiche et le formulaire web restent utilisables si le mur public
          // est temporairement indisponible.
        }
      }
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  Future<void> _openContributionPage(AppStrings strings) async {
    final uri = Uri.parse(
      'https://leopardo.app/cagnottes/${Uri.encodeComponent(widget.slug)}',
    );
    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(strings.t('fundraiserOpenFailed'))),
      );
    }
  }

  Future<void> _copyLink(AppStrings strings) async {
    final link = Uri.parse(
      'https://leopardo.app/cagnottes/${Uri.encodeComponent(widget.slug)}',
    );
    await Clipboard.setData(ClipboardData(text: link.toString()));
    if (!mounted) return;
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(strings.t('fundraiserLinkCopied'))));
  }

  @override
  Widget build(BuildContext context) {
    final strings = ref.watch(appStringsProvider);
    return Directionality(
      textDirection: strings.isRtl ? TextDirection.rtl : TextDirection.ltr,
      child: Scaffold(
        appBar: AppBar(
          title: Text(strings.t('fundraiserTitle')),
          leading: IconButton(
            tooltip: strings.t('commonBack'),
            icon: const Icon(Icons.arrow_back),
            onPressed: () {
              if (context.canPop()) {
                context.pop();
              } else {
                context.go('/home');
              }
            },
          ),
        ),
        body: SafeArea(
          child:
              _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                  ? _errorState(strings)
                  : _content(strings),
        ),
      ),
    );
  }

  Widget _errorState(AppStrings strings) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(strings.t('fundraiserLoadError'), textAlign: TextAlign.center),
          const SizedBox(height: 12),
          FilledButton.tonal(
            onPressed: _load,
            child: Text(strings.t('stateRetry')),
          ),
        ],
      ),
    ),
  );

  Widget _content(AppStrings strings) {
    final fundraiser = _fundraiser;
    if (fundraiser == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(
            strings.t('fundraiserNotFound'),
            textAlign: TextAlign.center,
          ),
        ),
      );
    }

    final progress = fundraiser.progressPercent;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (fundraiser.categoryLabel.isNotEmpty)
                  Text(
                    fundraiser.categoryLabel,
                    style: Theme.of(context).textTheme.labelLarge,
                  ),
                const SizedBox(height: 8),
                Text(
                  fundraiser.title,
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                if (fundraiser.beneficiaryName != null) ...[
                  const SizedBox(height: 6),
                  Text(
                    '${strings.t('fundraiserFor')} ${fundraiser.beneficiaryName}',
                  ),
                ],
                if (fundraiser.description != null) ...[
                  const SizedBox(height: 14),
                  Text(fundraiser.description!),
                ],
                const SizedBox(height: 18),
                Wrap(
                  alignment: WrapAlignment.spaceBetween,
                  runSpacing: 8,
                  children: [
                    Text(
                      fundraiser.goalAmount == null
                          ? _money(
                            fundraiser.collectedAmount,
                            fundraiser.currency,
                            strings,
                          )
                          : '${_money(fundraiser.collectedAmount, fundraiser.currency, strings)} / ${_money(fundraiser.goalAmount!, fundraiser.currency, strings)}',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    Text(
                      '${fundraiser.contributionsCount} ${strings.t('fundraiserContributors')}',
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ],
                ),
                if (progress != null) ...[
                  const SizedBox(height: 10),
                  LinearProgressIndicator(
                    value: (progress / 100).clamp(0, 1),
                    minHeight: 8,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ],
                if (fundraiser.endsAt != null) ...[
                  const SizedBox(height: 12),
                  Text(
                    '${strings.t('fundraiserEndsAt')} ${_date(fundraiser.endsAt!, strings)}',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ],
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: () => _copyLink(strings),
                  icon: const Icon(Icons.share_outlined),
                  label: Text(strings.t('fundraiserCopyLink')),
                ),
              ],
            ),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(strings.t('fundraiserWebContributionNotice')),
                const SizedBox(height: 12),
                FilledButton.icon(
                  onPressed:
                      fundraiser.acceptsContributions
                          ? () => _openContributionPage(strings)
                          : null,
                  icon: const Icon(Icons.favorite_border),
                  label: Text(
                    fundraiser.acceptsContributions
                        ? strings.t('fundraiserOpenContribution')
                        : strings.t('fundraiserClosed'),
                  ),
                ),
              ],
            ),
          ),
        ),
        if (fundraiser.showSupporters && _supporters != null)
          _supporterPanel(strings, _supporters!),
      ],
    );
  }

  Widget _supporterPanel(
    AppStrings strings,
    List<PublicFundraiserSupporter> supporters,
  ) {
    if (supporters.isEmpty) return const SizedBox.shrink();
    return Card(
      margin: const EdgeInsets.only(top: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              strings.t('fundraiserSupporters'),
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: 8),
            for (final supporter in supporters)
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const CircleAvatar(child: Icon(Icons.favorite_border)),
                title: Text(supporter.name),
                subtitle:
                    supporter.message == null ? null : Text(supporter.message!),
                trailing:
                    supporter.amount == null || supporter.currency == null
                        ? null
                        : Text(
                          _money(
                            supporter.amount!,
                            supporter.currency!,
                            strings,
                          ),
                        ),
              ),
          ],
        ),
      ),
    );
  }

  String _money(double value, String currency, AppStrings strings) {
    try {
      return NumberFormat.currency(
        locale: strings.locale,
        name: currency,
      ).format(value);
    } catch (_) {
      return '${value.toStringAsFixed(2)} $currency';
    }
  }

  String _date(String value, AppStrings strings) {
    final match = RegExp(r'^(\d{4})-(\d{2})-(\d{2})').firstMatch(value);
    if (match == null) return value;
    final year = int.tryParse(match.group(1)!);
    final month = int.tryParse(match.group(2)!);
    final day = int.tryParse(match.group(3)!);
    if (year == null || month == null || day == null) return value;
    return DateFormat.yMMMd(
      strings.locale,
    ).format(DateTime.utc(year, month, day));
  }
}
