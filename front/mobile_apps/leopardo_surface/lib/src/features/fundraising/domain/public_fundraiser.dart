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
    );
  }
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
