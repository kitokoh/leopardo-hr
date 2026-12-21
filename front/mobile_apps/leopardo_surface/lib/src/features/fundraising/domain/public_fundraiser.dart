/// Données volontairement limitées au DTO public Cagnottes.
library;

class PublicFundraiser {
  const PublicFundraiser({
    required this.slug,
    required this.title,
    required this.categoryLabel,
    required this.collectedAmount,
    required this.contributionsCount,
    required this.currency,
    required this.acceptsContributions,
    required this.showSupporters,
    required this.allowAnonymous,
    required this.allowMessages,
    this.enabledMethods = const [],
    this.description,
    this.beneficiaryName,
    this.goalAmount,
    this.progressPercent,
    this.suggestedAmounts = const [],
    this.minAmount,
    this.maxAmount,
    this.coverImagePath,
    this.endsAt,
  });

  final String slug;
  final String title;
  final String categoryLabel;
  final String? description;
  final String? beneficiaryName;
  final double? goalAmount;
  final double collectedAmount;
  final double? progressPercent;
  final int contributionsCount;
  final String currency;
  final List<double> suggestedAmounts;
  final double? minAmount;
  final double? maxAmount;
  final String? coverImagePath;
  final String? endsAt;
  final bool acceptsContributions;
  final bool showSupporters;
  final bool allowAnonymous;
  final bool allowMessages;
  final List<PublicFundraiserPaymentMethod> enabledMethods;

  static PublicFundraiser? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final slug = _fundraiserString(json['slug']);
    final title = _fundraiserString(json['title']);
    if (slug == null || title == null) return null;
    final rawSuggested = json['suggested_amounts'];
    final suggestedAmounts = <double>[];
    if (rawSuggested is List) {
      for (final rawAmount in rawSuggested) {
        final amount = _fundraiserDouble(rawAmount);
        if (amount != null) suggestedAmounts.add(amount);
      }
    }
    final enabledMethods = <PublicFundraiserPaymentMethod>[];
    final rawMethods = json['enabled_methods'];
    if (rawMethods is List) {
      for (final rawMethod in rawMethods) {
        if (rawMethod is! String) continue;
        final method = PublicFundraiserPaymentMethod.tryParse(rawMethod);
        if (method != null && !enabledMethods.contains(method)) {
          enabledMethods.add(method);
        }
      }
    }

    return PublicFundraiser(
      slug: slug,
      title: title,
      categoryLabel: _fundraiserString(json['category_label']) ?? '',
      description: _fundraiserString(json['description']),
      beneficiaryName: _fundraiserString(json['beneficiary_name']),
      goalAmount: _fundraiserDouble(json['goal_amount']),
      collectedAmount: _fundraiserDouble(json['collected_amount']) ?? 0,
      progressPercent: _fundraiserDouble(json['progress_percent']),
      contributionsCount: _fundraiserInt(json['contributions_count']) ?? 0,
      currency: _fundraiserString(json['currency']) ?? 'EUR',
      suggestedAmounts: suggestedAmounts,
      minAmount: _fundraiserDouble(json['min_amount']),
      maxAmount: _fundraiserDouble(json['max_amount']),
      coverImagePath: _fundraiserString(json['cover_image_path']),
      endsAt: _fundraiserString(json['ends_at']),
      acceptsContributions: json['accepts_contributions'] == true,
      showSupporters: json['show_supporters'] == true,
      allowAnonymous: json['allow_anonymous'] == true,
      allowMessages: json['allow_messages'] == true,
      enabledMethods: enabledMethods,
    );
  }
}

enum PublicFundraiserPaymentMethod {
  card('card'),
  mobileMoney('mobile_money'),
  bankTransfer('bank_transfer'),
  cash('cash');

  const PublicFundraiserPaymentMethod(this.value);

  final String value;

  static PublicFundraiserPaymentMethod? tryParse(String value) {
    for (final method in values) {
      if (method.value == value) return method;
    }
    return null;
  }
}

class PublicContributionInitiation {
  const PublicContributionInitiation({
    required this.reference,
    required this.amount,
    required this.currency,
    required this.paymentMethod,
    required this.status,
    required this.providerReference,
    this.redirectUrl,
    this.ussdCode,
    this.instructions,
  });

  final String reference;
  final double amount;
  final String currency;
  final PublicFundraiserPaymentMethod paymentMethod;
  final String status;
  final String providerReference;
  final String? redirectUrl;
  final String? ussdCode;
  final String? instructions;

  static PublicContributionInitiation? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final payment = json['payment'];
    if (payment is! Map) return null;

    final reference = _fundraiserString(json['reference']);
    final amount = _fundraiserDouble(json['amount']);
    final currency = _fundraiserString(json['currency']);
    final methodValue = _fundraiserString(json['payment_method']);
    final status = _fundraiserString(json['status']);
    final providerReference = _fundraiserString(payment['provider_reference']);
    if (reference == null ||
        amount == null ||
        currency == null ||
        methodValue == null ||
        status == null ||
        providerReference == null) {
      return null;
    }

    final method = PublicFundraiserPaymentMethod.tryParse(methodValue);
    if (method == null) return null;
    return PublicContributionInitiation(
      reference: reference,
      amount: amount,
      currency: currency,
      paymentMethod: method,
      status: status,
      providerReference: providerReference,
      redirectUrl: _fundraiserString(payment['redirect_url']),
      ussdCode: _fundraiserString(payment['ussd_code']),
      instructions: _fundraiserString(payment['instructions']),
    );
  }
}

class PublicContributionStatus {
  const PublicContributionStatus({required this.status});

  final String status;

  static PublicContributionStatus? tryParse(Object? value) {
    if (value is! Map) return null;
    final status = _fundraiserString(value['status']);
    return status == null ? null : PublicContributionStatus(status: status);
  }
}

class PublicFundraisingInputFailure implements Exception {
  const PublicFundraisingInputFailure(this.reasonKey);

  final String reasonKey;
}

class PublicFundraiserSupporter {
  const PublicFundraiserSupporter({
    required this.name,
    this.amount,
    this.currency,
    this.message,
  });

  final String name;
  final double? amount;
  final String? currency;
  final String? message;

  static PublicFundraiserSupporter? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final name = _fundraiserString(json['name']);
    if (name == null) return null;

    return PublicFundraiserSupporter(
      name: name,
      amount: _fundraiserDouble(json['amount']),
      currency: _fundraiserString(json['currency']),
      message: _fundraiserString(json['message']),
    );
  }
}

String? _fundraiserString(Object? value) {
  if (value is String && value.trim().isNotEmpty) return value.trim();
  return null;
}

double? _fundraiserDouble(Object? value) {
  if (value is double) return value;
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value);
  return null;
}

int? _fundraiserInt(Object? value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}
