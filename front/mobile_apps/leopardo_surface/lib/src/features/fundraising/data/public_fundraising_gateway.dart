import '../../discovery/data/public_discovery_repository.dart';
import '../../journeys/data/journey_http.dart';
import '../domain/public_fundraiser.dart';

/// Lectures publiques de cagnotte et de soutien, sans session utilisateur.
class PublicFundraisingGateway {
  PublicFundraisingGateway(this._api);

  final JourneyApi _api;
  static const String base = '/public/fundraisers';

  Future<PublicFundraiser?> fundraiser(String slug) async {
    final cleanSlug = slug.trim();
    if (cleanSlug.isEmpty) return null;

    try {
      final response = await _api.get(
        '$base/${Uri.encodeComponent(cleanSlug)}',
      );
      return PublicFundraiser.tryParse(JourneyApi.dataOf(response));
    } on PublicApiFailure catch (failure) {
      if (failure.kind == PublicFailureKind.notFound) return null;
      rethrow;
    }
  }

  Future<List<PublicFundraiserSupporter>> supporters(String slug) async {
    final response = await _api.get(
      '$base/${Uri.encodeComponent(slug.trim())}/supporters',
      query: const {'per_page': 20},
    );
    final supporters = <PublicFundraiserSupporter>[];
    for (final item in JourneyApi.listOf(response)) {
      final supporter = PublicFundraiserSupporter.tryParse(item);
      if (supporter != null) supporters.add(supporter);
    }
    return supporters;
  }

  Future<PublicContributionInitiation> contribute({
    required String slug,
    required double amount,
    required PublicFundraiserPaymentMethod paymentMethod,
    required String contributorName,
    String? contributorEmail,
    String? contributorPhone,
    required bool isAnonymous,
    String? message,
    required String idempotencyKey,
  }) async {
    final cleanSlug = slug.trim();
    final cleanName = contributorName.trim();
    final cleanKey = idempotencyKey.trim();
    if (cleanSlug.isEmpty ||
        !amount.isFinite ||
        amount <= 0 ||
        cleanKey.isEmpty) {
      throw const PublicFundraisingInputFailure('fundraiserInvalidAmount');
    }
    if (paymentMethod == PublicFundraiserPaymentMethod.mobileMoney &&
        (contributorPhone == null || contributorPhone.trim().isEmpty)) {
      throw const PublicFundraisingInputFailure('fundraiserPhoneRequired');
    }

    final response = await _api
        .post('$base/${Uri.encodeComponent(cleanSlug)}/contribute', {
          'amount': amount,
          'payment_method': paymentMethod.value,
          'idempotency_key': cleanKey,
          if (cleanName.isNotEmpty) 'contributor_name': cleanName,
          if (contributorEmail != null && contributorEmail.trim().isNotEmpty)
            'contributor_email': contributorEmail.trim(),
          if (paymentMethod == PublicFundraiserPaymentMethod.mobileMoney)
            'contributor_phone': contributorPhone!.trim(),
          'is_anonymous': isAnonymous,
          if (message != null && message.trim().isNotEmpty)
            'message': message.trim(),
        });
    final initiation = PublicContributionInitiation.tryParse(
      JourneyApi.dataOf(response),
    );
    if (initiation == null) {
      throw const PublicApiFailure(
        PublicFailureKind.server,
        message: 'Unexpected public contribution response',
      );
    }
    return initiation;
  }

  Future<PublicContributionStatus> contributionStatus(String reference) async {
    final response = await _api.get(
      '/public/contributions/${Uri.encodeComponent(reference.trim())}',
    );
    final status = PublicContributionStatus.tryParse(
      JourneyApi.dataOf(response),
    );
    if (status == null) {
      throw const PublicApiFailure(
        PublicFailureKind.server,
        message: 'Unexpected public contribution status response',
      );
    }
    return status;
  }
}
