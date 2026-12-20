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
}
