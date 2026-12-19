import 'journey_http.dart';

class SalonCardData {
  const SalonCardData({
    required this.id,
    required this.name,
    required this.durationMin,
    required this.priceCents,
    this.description,
  });

  final int id;
  final String name;
  final int durationMin;
  final int priceCents;
  final String? description;

  factory SalonCardData.fromJson(Map raw) => SalonCardData(
        id: _asInt(raw['id']),
        name: raw['name']?.toString() ?? '',
        durationMin: _asInt(raw['duration_min']),
        priceCents: _asInt(raw['price_cents']),
        description: raw['description']?.toString(),
      );
}

class SalonStaffData {
  const SalonStaffData({required this.id, required this.name, this.title});

  final int id;
  final String name;
  final String? title;

  factory SalonStaffData.fromJson(Map raw) => SalonStaffData(
        id: _asInt(raw['id']),
        name: raw['name']?.toString() ?? '',
        title: raw['title']?.toString(),
      );
}

class SalonSlotData {
  const SalonSlotData({
    required this.startAt,
    required this.endAt,
    required this.staffId,
    required this.venueHour,
    required this.venueMinute,
  });

  final DateTime startAt;
  final DateTime endAt;
  final int staffId;

  /// Wall-clock time emitted with the salon's timezone offset.
  final int venueHour;
  final int venueMinute;

  factory SalonSlotData.fromJson(Map raw) {
    final startAtText = raw['start_at'].toString();
    final wallTime = RegExp(
      r'^\d{4}-\d{2}-\d{2}T(\d{2}):(\d{2})',
    ).firstMatch(startAtText);
    if (wallTime == null) {
      throw FormatException('Invalid salon slot start_at: $startAtText');
    }
    return SalonSlotData(
      startAt: DateTime.parse(startAtText),
      endAt: DateTime.parse(raw['end_at'].toString()),
      staffId: _asInt(raw['staff_id']),
      venueHour: int.parse(wallTime.group(1)!),
      venueMinute: int.parse(wallTime.group(2)!),
    );
  }
}

class SalonPublicData {
  const SalonPublicData({
    required this.slug,
    required this.name,
    required this.currency,
    required this.localDate,
    required this.services,
    required this.staff,
    this.address,
    this.phone,
    this.description,
  });

  final String slug;
  final String name;
  final String currency;
  final String localDate;
  final String? address;
  final String? phone;
  final String? description;
  final List<SalonCardData> services;
  final List<SalonStaffData> staff;

  factory SalonPublicData.fromJson(Map<String, dynamic> json) {
    final salon = json['salon'] is Map
        ? Map<String, dynamic>.from(json['salon'] as Map)
        : const <String, dynamic>{};
    final services =
        json['services'] is List ? json['services'] as List : const [];
    final staff = json['staff'] is List ? json['staff'] as List : const [];
    return SalonPublicData(
      slug: salon['slug']?.toString() ?? '',
      name: salon['name']?.toString() ?? '',
      currency: salon['currency']?.toString() ?? 'EUR',
      localDate: salon['current_date']?.toString() ?? '',
      address: salon['address']?.toString(),
      phone: salon['phone']?.toString(),
      description: salon['description']?.toString(),
      services: services.whereType<Map>().map(SalonCardData.fromJson).toList(),
      staff: staff.whereType<Map>().map(SalonStaffData.fromJson).toList(),
    );
  }
}

class SalonGateway {
  SalonGateway(this._api);
  final JourneyApi _api;

  Future<SalonPublicData> load(String slug) async {
    final response = await _api.get(
      '/public/salon/${Uri.encodeComponent(slug)}',
    );
    return SalonPublicData.fromJson(JourneyApi.dataOf(response));
  }

  Future<List<SalonSlotData>> availability({
    required String slug,
    required int serviceId,
    required DateTime date,
    int? staffId,
  }) async {
    final day =
        '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
    final response = await _api.get(
      '/public/salon/${Uri.encodeComponent(slug)}/availability',
      query: {
        'service_id': serviceId,
        'date': day,
        if (staffId != null) 'staff_id': staffId,
      },
    );
    final data = JourneyApi.dataOf(response);
    final slots = data['slots'] is List ? data['slots'] as List : const [];
    return slots.whereType<Map>().map(SalonSlotData.fromJson).toList();
  }

  Future<void> book({
    required String slug,
    required int serviceId,
    required SalonSlotData slot,
    required String clientName,
    required String phone,
    String? email,
  }) async {
    await _api.post('/public/salon/${Uri.encodeComponent(slug)}/appointments', {
      'service_id': serviceId,
      'staff_id': slot.staffId,
      'start_at': slot.startAt.toIso8601String(),
      'client_name': clientName.trim(),
      if (phone.trim().isNotEmpty) 'client_phone': phone.trim(),
      if (email != null && email.trim().isNotEmpty)
        'client_email': email.trim(),
    });
  }
}

int _asInt(Object? value) =>
    value is num ? value.toInt() : int.tryParse('$value') ?? 0;
