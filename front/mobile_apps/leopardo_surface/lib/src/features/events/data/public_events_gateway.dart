import '../domain/public_event.dart';
import '../../discovery/data/public_discovery_repository.dart';
import '../../journeys/data/journey_http.dart';

/// Accès anonyme à l'annuaire, aux fiches et à la billetterie publique.
class PublicEventsGateway {
  PublicEventsGateway(this._api);

  final JourneyApi _api;
  static const String base = '/public/events';

  Future<List<PublicEventSummary>> directory({String? search}) async {
    final query =
        search == null || search.trim().isEmpty
            ? null
            : <String, dynamic>{'search': search.trim(), 'limit': 60};
    final response = await _api.get(base, query: query);
    final events = <PublicEventSummary>[];
    for (final item in JourneyApi.listOf(response)) {
      final event = PublicEventSummary.tryParse(item);
      if (event != null) events.add(event);
    }
    return events;
  }

  /// `null` = inconnu, non publié ou tenant inaccessible (404 uniforme).
  Future<PublicEventProfile?> profile(String slug) async {
    final cleanSlug = slug.trim();
    if (cleanSlug.isEmpty) return null;

    try {
      final response = await _api.get(
        '$base/${Uri.encodeComponent(cleanSlug)}',
      );
      return PublicEventProfile.tryParse(JourneyApi.dataOf(response));
    } on PublicApiFailure catch (failure) {
      if (failure.kind == PublicFailureKind.notFound) return null;
      rethrow;
    }
  }

  Future<PublicEventOrderConfirmation> order({
    required String slug,
    required int ticketTypeKey,
    required int quantity,
    required String buyerName,
    String? buyerEmail,
    String? buyerPhone,
    required String idempotencyKey,
  }) async {
    final cleanName = buyerName.trim();
    final cleanKey = idempotencyKey.trim();
    if (ticketTypeKey < 1 ||
        quantity < 1 ||
        cleanName.isEmpty ||
        cleanKey.isEmpty) {
      throw const EventOrderInputFailure();
    }

    final response = await _api
        .post('$base/${Uri.encodeComponent(slug.trim())}/orders', {
          'ticket_type_key': ticketTypeKey,
          'quantity': quantity,
          'buyer_name': cleanName,
          if (buyerEmail != null && buyerEmail.trim().isNotEmpty)
            'buyer_email': buyerEmail.trim(),
          if (buyerPhone != null && buyerPhone.trim().isNotEmpty)
            'buyer_phone': buyerPhone.trim(),
          'idempotency_key': cleanKey,
        });
    final confirmation = PublicEventOrderConfirmation.tryParse(
      JourneyApi.dataOf(response),
    );
    if (confirmation == null) {
      throw const PublicApiFailure(
        PublicFailureKind.server,
        message: 'Unexpected public event order response',
      );
    }
    return confirmation;
  }
}

/// Erreur de saisie locale, distincte d'une erreur HTTP ou réseau.
class EventOrderInputFailure implements Exception {
  const EventOrderInputFailure();
}
