import 'dart:math';

String adminStatusLabel(String value) => switch (value) {
  'open' => 'Açık',
  'pending' => 'Müşteri yanıtı bekleniyor',
  'in_progress' => 'İşlemde',
  'resolved' => 'Çözüldü',
  'closed' => 'Kapalı',
  _ => value,
};

String createAdminIdempotencyKey() {
  final random = Random.secure();
  final suffix = List.generate(
    20,
    (_) => random.nextInt(16).toRadixString(16),
  ).join();
  return 'mobile-${DateTime.now().toUtc().microsecondsSinceEpoch}-$suffix';
}
