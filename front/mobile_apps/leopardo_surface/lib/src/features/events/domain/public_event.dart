/// Modèles stricts du contrat public Événements.
///
/// Les fiches publiques sont résolues par slug. Aucun identifiant de tenant
/// ou identifiant interne d'événement n'est consommé par l'application.
library;

class PublicEventSummary {
  const PublicEventSummary({
    required this.slug,
    required this.title,
    this.typeLabel,
    this.description,
    this.venueName,
    this.city,
    this.startsAt,
    this.timezone,
    this.currency = 'EUR',
    this.ticketingMode = 'rsvp',
    this.isSoldOut = false,
    this.remainingSeats,
    this.coverImagePath,
    this.organizer,
  });

  final String slug;
  final String title;
  final String? typeLabel;
  final String? description;
  final String? venueName;
  final String? city;
  final String? startsAt;
  final String? timezone;
  final String currency;
  final String ticketingMode;
  final bool isSoldOut;
  final int? remainingSeats;
  final String? coverImagePath;
  final String? organizer;

  static PublicEventSummary? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final slug = _eventString(json['slug']);
    final title = _eventString(json['title']);
    if (slug == null || title == null) return null;

    return PublicEventSummary(
      slug: slug,
      title: title,
      typeLabel: _eventString(json['type_label']),
      description: _eventString(json['description']),
      venueName: _eventString(json['venue_name']),
      city: _eventString(json['city']),
      startsAt: _eventString(json['starts_at']),
      timezone: _eventString(json['timezone']),
      currency: _eventString(json['currency']) ?? 'EUR',
      ticketingMode: _eventString(json['ticketing_mode']) ?? 'rsvp',
      isSoldOut: json['is_sold_out'] == true,
      remainingSeats: _eventInt(json['remaining_seats']),
      coverImagePath: _eventString(json['cover_image_path']),
      organizer: _eventString(json['organizer']),
    );
  }
}

class PublicEventTicketType {
  const PublicEventTicketType({
    required this.key,
    required this.name,
    required this.priceMinor,
    required this.currency,
    required this.minPerOrder,
    required this.maxPerOrder,
    required this.isFree,
    required this.isOnSale,
    this.description,
    this.remaining,
  });

  /// Clé du contrat public, résolue dans le périmètre du slug événement.
  final int key;
  final String name;
  final String? description;
  final int priceMinor;
  final String currency;
  final int? remaining;
  final int minPerOrder;
  final int maxPerOrder;
  final bool isFree;
  final bool isOnSale;

  bool get isAvailable =>
      isOnSale && (remaining == null || remaining! >= minPerOrder);

  static PublicEventTicketType? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final key = _eventInt(json['key']);
    final name = _eventString(json['name']);
    if (key == null || key < 1 || name == null) return null;

    return PublicEventTicketType(
      key: key,
      name: name,
      description: _eventString(json['description']),
      priceMinor: _eventInt(json['price_minor']) ?? 0,
      currency: _eventString(json['currency']) ?? 'EUR',
      remaining: _eventInt(json['remaining']),
      minPerOrder: _eventInt(json['min_per_order']) ?? 1,
      maxPerOrder: _eventInt(json['max_per_order']) ?? 10,
      isFree: json['is_free'] == true,
      isOnSale: json['is_on_sale'] == true,
    );
  }
}

class PublicEventProfile extends PublicEventSummary {
  const PublicEventProfile({
    required super.slug,
    required super.title,
    super.typeLabel,
    super.description,
    super.venueName,
    super.city,
    super.startsAt,
    super.timezone,
    super.currency,
    super.ticketingMode,
    super.isSoldOut,
    super.remainingSeats,
    super.coverImagePath,
    super.organizer,
    this.program,
    this.venueAddress,
    this.contactPhone,
    this.rsvpEnabled = false,
    this.ticketTypes = const [],
  });

  final String? program;
  final String? venueAddress;
  final String? contactPhone;
  final bool rsvpEnabled;
  final List<PublicEventTicketType> ticketTypes;

  static PublicEventProfile? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final summary = PublicEventSummary.tryParse(json);
    if (summary == null) return null;
    final rawTickets = json['ticket_types'];
    final tickets = <PublicEventTicketType>[];
    if (rawTickets is List) {
      for (final item in rawTickets) {
        final ticket = PublicEventTicketType.tryParse(item);
        if (ticket != null) tickets.add(ticket);
      }
    }

    return PublicEventProfile(
      slug: summary.slug,
      title: summary.title,
      typeLabel: summary.typeLabel,
      description: summary.description,
      venueName: summary.venueName,
      city: summary.city,
      startsAt: summary.startsAt,
      timezone: summary.timezone,
      currency: summary.currency,
      ticketingMode: summary.ticketingMode,
      isSoldOut: summary.isSoldOut,
      remainingSeats: summary.remainingSeats,
      coverImagePath: summary.coverImagePath,
      organizer: summary.organizer,
      program: _eventString(json['program']),
      venueAddress: _eventString(json['venue_address']),
      contactPhone: _eventString(json['contact_phone']),
      rsvpEnabled: json['rsvp_enabled'] == true,
      ticketTypes: tickets,
    );
  }
}

class PublicEventOrderConfirmation {
  const PublicEventOrderConfirmation({
    required this.reference,
    required this.statusLabel,
    required this.ticketsCount,
    required this.totalMinor,
    required this.currency,
    required this.paymentInstructions,
  });

  final String reference;
  final String statusLabel;
  final int ticketsCount;
  final int totalMinor;
  final String currency;
  final String? paymentInstructions;

  static PublicEventOrderConfirmation? tryParse(Object? value) {
    if (value is! Map) return null;
    final json = Map<String, dynamic>.from(value);
    final reference = _eventString(json['reference']);
    final statusLabel = _eventString(json['status_label']);
    final count = _eventInt(json['tickets_count']);
    final totalMinor = _eventInt(json['total_minor']);
    if (reference == null ||
        statusLabel == null ||
        count == null ||
        totalMinor == null) {
      return null;
    }

    return PublicEventOrderConfirmation(
      reference: reference,
      statusLabel: statusLabel,
      ticketsCount: count,
      totalMinor: totalMinor,
      currency: _eventString(json['currency']) ?? 'EUR',
      paymentInstructions: _eventString(json['payment_instructions']),
    );
  }
}

String? _eventString(Object? value) {
  if (value is String && value.trim().isNotEmpty) return value.trim();
  if (value is num) return value.toString();
  return null;
}

int? _eventInt(Object? value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}
