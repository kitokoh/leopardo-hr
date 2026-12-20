import 'dart:async';
import 'dart:math';
import 'dart:ui' as ui show TextDirection;

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/i18n/app_strings.dart';
import '../../../core/providers/app_providers.dart';
import '../../discovery/data/public_discovery_repository.dart';
import '../../journeys/domain/payment_polling.dart';
import '../domain/public_fundraiser.dart';
import '../providers/public_fundraising_providers.dart';

/// Fiche publique native d'une cagnotte partagée par slug.
///
/// Le paiement et le suivi restent dans l'application. Une tentative garde sa
/// clé d'idempotence pendant les retries réseau afin que l'API ne crée pas un
/// second don si le client doit rejouer la requête.
class PublicFundraiserScreen extends ConsumerStatefulWidget {
  const PublicFundraiserScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<PublicFundraiserScreen> createState() =>
      _PublicFundraiserScreenState();
}

class _PublicFundraiserScreenState
    extends ConsumerState<PublicFundraiserScreen> {
  final TextEditingController _amount = TextEditingController();
  final TextEditingController _name = TextEditingController();
  final TextEditingController _email = TextEditingController();
  final TextEditingController _phone = TextEditingController();
  final TextEditingController _message = TextEditingController();

  final PaymentPollPlan _pollPlan = PaymentPollPlan();

  bool _loading = true;
  bool _submitting = false;
  bool _checkingStatus = false;
  bool _anonymous = false;
  bool _contributionSucceeded = false;
  Object? _error;
  String? _contributionErrorKey;
  PublicFundraiser? _fundraiser;
  List<PublicFundraiserSupporter>? _supporters;
  PublicFundraiserPaymentMethod? _paymentMethod;
  PublicContributionInitiation? _initiation;
  String? _paymentStatus;
  String? _idempotencyKey;
  Timer? _pollTimer;
  int _pollAttempts = 0;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void didUpdateWidget(covariant PublicFundraiserScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.slug != widget.slug) {
      _resetContributionAttempt();
      _amount.clear();
      _name.clear();
      _email.clear();
      _phone.clear();
      _message.clear();
      _paymentMethod = null;
      Future.microtask(_load);
    }
  }

  @override
  void dispose() {
    _stopPolling();
    _amount.dispose();
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _message.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final slug = widget.slug;
    setState(() {
      _loading = true;
      _error = null;
      _supporters = null;
    });

    try {
      final gateway = ref.read(publicFundraisingGatewayProvider);
      final fundraiser = await gateway.fundraiser(slug);
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _fundraiser = fundraiser;
        if (fundraiser != null) {
          if (_amount.text.isEmpty && fundraiser.suggestedAmounts.isNotEmpty) {
            _amount.text = _amountText(fundraiser.suggestedAmounts.first);
          }
          if (fundraiser.enabledMethods.isNotEmpty &&
              !fundraiser.enabledMethods.contains(_paymentMethod)) {
            _paymentMethod = fundraiser.enabledMethods.first;
          }
          if (!fundraiser.allowAnonymous) _anonymous = false;
        }
        _loading = false;
      });

      if (fundraiser?.showSupporters == true) {
        try {
          final supporters = await gateway.supporters(slug);
          if (mounted && slug == widget.slug) {
            setState(() => _supporters = supporters);
          }
        } catch (_) {
          // La fiche et le formulaire web restent utilisables si le mur public
          // est temporairement indisponible.
        }
      }
    } catch (error) {
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  void _clearKeyForChangedInput() {
    if (_initiation == null) {
      _idempotencyKey = null;
      _contributionErrorKey = null;
    }
  }

  void _resetContributionAttempt() {
    _stopPolling();
    _idempotencyKey = null;
    _initiation = null;
    _paymentStatus = null;
    _contributionSucceeded = false;
    _contributionErrorKey = null;
    _pollAttempts = 0;
    _checkingStatus = false;
    _submitting = false;
  }

  void _stopPolling() {
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  void _startPolling() {
    _stopPolling();
    _pollAttempts = 0;
    _pollTimer = Timer.periodic(_pollPlan.interval, (_) {
      if (_pollAttempts >= _pollPlan.maxAttempts) {
        _stopPolling();
        return;
      }
      _pollAttempts++;
      unawaited(_checkContributionStatus());
    });
  }

  Future<void> _checkContributionStatus() async {
    final initiation = _initiation;
    if (initiation == null || _checkingStatus) return;
    final slug = widget.slug;
    setState(() {
      _checkingStatus = true;
      _contributionErrorKey = null;
    });

    try {
      final result = await ref
          .read(publicFundraisingGatewayProvider)
          .contributionStatus(initiation.reference);
      if (!mounted || slug != widget.slug || initiation != _initiation) return;
      setState(() {
        _paymentStatus = result.status;
        _contributionSucceeded = result.status == 'completed';
        _checkingStatus = false;
      });
      if (isTerminalPaymentStatus(result.status)) _stopPolling();
    } catch (_) {
      if (!mounted || slug != widget.slug || initiation != _initiation) return;
      setState(() {
        _checkingStatus = false;
        _contributionErrorKey = 'fundraiserStatusUnavailable';
      });
      if (_pollAttempts >= _pollPlan.maxAttempts) _stopPolling();
    }
  }

  Future<void> _submitContribution(AppStrings strings) async {
    final fundraiser = _fundraiser;
    final method = _paymentMethod;
    final amount = double.tryParse(_amount.text.trim().replaceAll(',', '.'));
    if (fundraiser == null ||
        method == null ||
        _submitting ||
        _initiation != null) {
      return;
    }

    String? errorKey;
    if (amount == null || !amount.isFinite || amount <= 0) {
      errorKey = 'fundraiserInvalidAmount';
    } else if (fundraiser.minAmount != null && amount < fundraiser.minAmount!) {
      errorKey = 'fundraiserAmountBelowMinimum';
    } else if (fundraiser.maxAmount != null && amount > fundraiser.maxAmount!) {
      errorKey = 'fundraiserAmountAboveMaximum';
    } else if (_email.text.trim().isNotEmpty &&
        !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(_email.text.trim())) {
      errorKey = 'journeyFieldInvalidEmail';
    } else if (method == PublicFundraiserPaymentMethod.mobileMoney &&
        _phone.text.trim().isEmpty) {
      errorKey = 'fundraiserPhoneRequired';
    }
    if (errorKey != null) {
      setState(() => _contributionErrorKey = errorKey);
      return;
    }

    final slug = widget.slug;
    _idempotencyKey ??= _newFundraiserIdempotencyKey();
    setState(() {
      _submitting = true;
      _contributionErrorKey = null;
    });

    try {
      final initiation = await ref
          .read(publicFundraisingGatewayProvider)
          .contribute(
            slug: slug,
            amount: amount!,
            paymentMethod: method,
            contributorName: _name.text,
            contributorEmail: _email.text,
            contributorPhone: _phone.text,
            isAnonymous: _anonymous,
            message: fundraiser.allowMessages ? _message.text : null,
            idempotencyKey: _idempotencyKey!,
          );
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _initiation = initiation;
        _paymentStatus = initiation.status;
        _contributionSucceeded = initiation.status == 'completed';
        _submitting = false;
      });

      if (!_contributionSucceeded &&
          initiation.status != 'failed' &&
          initiation.status != 'refunded' &&
          method != PublicFundraiserPaymentMethod.cash &&
          method != PublicFundraiserPaymentMethod.bankTransfer) {
        _startPolling();
      }
      if (initiation.redirectUrl != null) {
        await _openCheckout(initiation.redirectUrl!, strings);
      }
    } on PublicFundraisingInputFailure catch (failure) {
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _contributionErrorKey = failure.reasonKey;
        _submitting = false;
      });
    } on PublicApiFailure catch (failure) {
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _contributionErrorKey =
            failure.kind == PublicFailureKind.invalidRequest
                ? 'fundraiserRequestRejected'
                : 'fundraiserSubmitError';
        _submitting = false;
      });
    } catch (_) {
      if (!mounted || slug != widget.slug) return;
      setState(() {
        _contributionErrorKey = 'fundraiserSubmitError';
        _submitting = false;
      });
    }
  }

  Future<void> _openCheckout(String url, AppStrings strings) async {
    final slug = widget.slug;
    final uri = Uri.tryParse(url);
    if (uri == null || (uri.scheme != 'https' && uri.scheme != 'http')) {
      if (mounted && slug == widget.slug) {
        setState(() => _contributionErrorKey = 'fundraiserCheckoutUnavailable');
      }
      return;
    }
    var opened = false;
    try {
      opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      // Le statut de la contribution reste consultable même si le navigateur
      // ou le fournisseur de paiement ne peut pas s'ouvrir.
    }
    if (!opened && mounted && slug == widget.slug) {
      setState(() => _contributionErrorKey = 'fundraiserCheckoutUnavailable');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(strings.t('fundraiserCheckoutUnavailable'))),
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
      textDirection:
          strings.isRtl ? ui.TextDirection.rtl : ui.TextDirection.ltr,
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
        _contributionPanel(fundraiser, strings),
        if (fundraiser.showSupporters && _supporters != null)
          _supporterPanel(strings, _supporters!),
      ],
    );
  }

  Widget _contributionPanel(PublicFundraiser fundraiser, AppStrings strings) {
    if (!fundraiser.acceptsContributions) {
      return Card(
        margin: const EdgeInsets.only(top: 12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Text(strings.t('fundraiserClosed')),
        ),
      );
    }

    final initiation = _initiation;
    if (initiation != null) {
      return _contributionStatusPanel(initiation, strings);
    }

    final methods = fundraiser.enabledMethods;
    return Card(
      margin: const EdgeInsets.only(top: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              strings.t('fundraiserContributionIntro'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 16),
            if (fundraiser.suggestedAmounts.isNotEmpty) ...[
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final amount in fundraiser.suggestedAmounts)
                    ChoiceChip(
                      label: Text(_money(amount, fundraiser.currency, strings)),
                      selected: _amount.text == _amountText(amount),
                      onSelected: (_) {
                        _clearKeyForChangedInput();
                        setState(() => _amount.text = _amountText(amount));
                      },
                    ),
                ],
              ),
              const SizedBox(height: 12),
            ],
            TextField(
              controller: _amount,
              enabled: !_submitting,
              keyboardType: const TextInputType.numberWithOptions(
                decimal: true,
              ),
              inputFormatters: [
                FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]')),
              ],
              decoration: InputDecoration(
                labelText: strings.t('fundraiserAmountLabel'),
                suffixText: fundraiser.currency,
              ),
              onChanged: (_) => _clearKeyForChangedInput(),
            ),
            if (fundraiser.minAmount != null ||
                fundraiser.maxAmount != null) ...[
              const SizedBox(height: 6),
              Text(
                [
                  if (fundraiser.minAmount != null)
                    '${strings.t('fundraiserMinimum')} ${_money(fundraiser.minAmount!, fundraiser.currency, strings)}',
                  if (fundraiser.maxAmount != null)
                    '${strings.t('fundraiserMaximum')} ${_money(fundraiser.maxAmount!, fundraiser.currency, strings)}',
                ].join(' · '),
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ],
            const SizedBox(height: 16),
            Text(strings.t('fundraiserPaymentMethodLabel')),
            const SizedBox(height: 8),
            if (methods.isEmpty)
              Text(strings.t('fundraiserNoPaymentMethods'))
            else
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final method in methods)
                    ChoiceChip(
                      label: Text(_paymentMethodLabel(method, strings)),
                      selected: _paymentMethod == method,
                      onSelected:
                          _submitting
                              ? null
                              : (_) {
                                _clearKeyForChangedInput();
                                setState(() => _paymentMethod = method);
                              },
                    ),
                ],
              ),
            const SizedBox(height: 12),
            TextField(
              controller: _name,
              enabled: !_submitting,
              textCapitalization: TextCapitalization.words,
              maxLength: 190,
              decoration: InputDecoration(
                labelText: strings.t('fundraiserNameLabel'),
              ),
              onChanged: (_) => _clearKeyForChangedInput(),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _email,
              enabled: !_submitting,
              keyboardType: TextInputType.emailAddress,
              maxLength: 190,
              decoration: InputDecoration(
                labelText: strings.t('fundraiserEmailLabel'),
              ),
              onChanged: (_) => _clearKeyForChangedInput(),
            ),
            if (_paymentMethod ==
                PublicFundraiserPaymentMethod.mobileMoney) ...[
              const SizedBox(height: 10),
              TextField(
                controller: _phone,
                enabled: !_submitting,
                keyboardType: TextInputType.phone,
                maxLength: 40,
                decoration: InputDecoration(
                  labelText: strings.t('fundraiserPhoneLabel'),
                ),
                onChanged: (_) => _clearKeyForChangedInput(),
              ),
            ],
            if (fundraiser.allowAnonymous) ...[
              const SizedBox(height: 8),
              CheckboxListTile(
                contentPadding: EdgeInsets.zero,
                value: _anonymous,
                title: Text(strings.t('fundraiserAnonymousLabel')),
                controlAffinity: ListTileControlAffinity.leading,
                onChanged:
                    _submitting
                        ? null
                        : (value) {
                          _clearKeyForChangedInput();
                          setState(() => _anonymous = value ?? false);
                        },
              ),
            ],
            if (fundraiser.allowMessages) ...[
              const SizedBox(height: 4),
              TextField(
                controller: _message,
                enabled: !_submitting,
                maxLength: 500,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: strings.t('fundraiserMessageLabel'),
                ),
                onChanged: (_) => _clearKeyForChangedInput(),
              ),
            ],
            if (_contributionErrorKey != null) ...[
              const SizedBox(height: 8),
              Text(
                strings.t(_contributionErrorKey!),
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ],
            const SizedBox(height: 12),
            FilledButton.icon(
              onPressed:
                  _submitting || methods.isEmpty
                      ? null
                      : () => _submitContribution(strings),
              icon:
                  _submitting
                      ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                      : const Icon(Icons.favorite_border),
              label: Text(strings.t('fundraiserOpenContribution')),
            ),
          ],
        ),
      ),
    );
  }

  Widget _contributionStatusPanel(
    PublicContributionInitiation initiation,
    AppStrings strings,
  ) {
    final failed = _paymentStatus == 'failed' || _paymentStatus == 'refunded';
    return Card(
      margin: const EdgeInsets.only(top: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              _contributionSucceeded
                  ? strings.t('fundraiserContributionSuccess')
                  : failed
                  ? strings.t('fundraiserContributionFailed')
                  : strings.t('fundraiserPaymentPending'),
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 8),
            Text(
              '${strings.t('fundraiserContributionReference')}: ${initiation.reference}',
            ),
            if (initiation.ussdCode != null) ...[
              const SizedBox(height: 12),
              Text(strings.t('fundraiserUssdCodeLabel')),
              SelectableText(
                initiation.ussdCode!,
                style: Theme.of(context).textTheme.titleLarge,
              ),
            ],
            if (initiation.instructions != null) ...[
              const SizedBox(height: 12),
              Text(initiation.instructions!),
            ],
            if (_contributionErrorKey != null) ...[
              const SizedBox(height: 8),
              Text(
                strings.t(_contributionErrorKey!),
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ],
            if (!_contributionSucceeded &&
                !failed &&
                initiation.redirectUrl != null) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed:
                    () => _openCheckout(initiation.redirectUrl!, strings),
                icon: const Icon(Icons.open_in_new),
                label: Text(strings.t('fundraiserContinueCheckout')),
              ),
            ],
            if (!_contributionSucceeded && !failed) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                onPressed: _checkingStatus ? null : _checkContributionStatus,
                icon:
                    _checkingStatus
                        ? const SizedBox.square(
                          dimension: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                        : const Icon(Icons.refresh),
                label: Text(strings.t('fundraiserRefreshStatus')),
              ),
            ],
            if (failed) ...[
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: () => setState(_resetContributionAttempt),
                child: Text(strings.t('fundraiserRetryDonation')),
              ),
            ],
          ],
        ),
      ),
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

  String _amountText(double value) =>
      value == value.roundToDouble()
          ? value.toStringAsFixed(0)
          : value.toString();

  String _paymentMethodLabel(
    PublicFundraiserPaymentMethod method,
    AppStrings strings,
  ) => strings.t(switch (method) {
    PublicFundraiserPaymentMethod.card => 'fundraiserMethodCard',
    PublicFundraiserPaymentMethod.mobileMoney => 'fundraiserMethodMobileMoney',
    PublicFundraiserPaymentMethod.bankTransfer =>
      'fundraiserMethodBankTransfer',
    PublicFundraiserPaymentMethod.cash => 'fundraiserMethodCash',
  });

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

String _newFundraiserIdempotencyKey() {
  final random = Random.secure();
  final bytes = List<int>.generate(16, (_) => random.nextInt(256));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  final hex =
      bytes.map((byte) => byte.toRadixString(16).padLeft(2, '0')).join();
  return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-'
      '${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
}
