import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_cameras/core/i18n/app_strings.dart';

void main() {
  group('AppStrings — i18n ×4 (BC-19 DEVICE, #7426)', () {
    test('chaque locale expose exactement le même jeu de clés que fr', () {
      final frKeys = AppStrings.of(AppStrings.defaultLocale).keys;

      for (final locale in AppStrings.supportedLocales) {
        final keys = AppStrings.of(locale).keys;
        expect(
          keys,
          frKeys,
          reason: 'la locale "$locale" doit avoir exactement les clés de fr',
        );
      }
    });

    test('aucune valeur n\'est vide dans les 4 locales', () {
      for (final locale in AppStrings.supportedLocales) {
        final app = AppStrings.of(locale);
        for (final key in app.keys) {
          expect(
            app.t(key).trim(),
            isNotEmpty,
            reason: '$locale/$key ne doit pas être vide',
          );
        }
      }
    });

    test('résolution : locale inconnue et préfixes régionaux', () {
      expect(AppStrings.of(null).locale, AppStrings.defaultLocale);
      expect(AppStrings.of('').locale, AppStrings.defaultLocale);
      expect(AppStrings.of('xx').locale, AppStrings.defaultLocale);
      expect(AppStrings.of('fr-FR').locale, 'fr');
      expect(AppStrings.of('en_US').locale, 'en');
      expect(AppStrings.of('ar-MA').locale, 'ar');
      expect(AppStrings.of('tr-TR').locale, 'tr');
    });

    test('clé inconnue renvoyée telle quelle (jamais de crash)', () {
      expect(AppStrings.of('fr').t('cle.inexistante'), 'cle.inexistante');
    });

    test('ar est la seule locale RTL', () {
      expect(AppStrings.of('ar').isRtl, isTrue);
      for (final locale in ['fr', 'tr', 'en']) {
        expect(AppStrings.of(locale).isRtl, isFalse, reason: locale);
      }
    });

    test('les 4 locales sont supportées par MaterialApp', () {
      expect(
        AppStrings.supportedLocales,
        containsAll(['fr', 'ar', 'tr', 'en']),
      );
    });

    test(
        'chaque type d\'événement et statut d\'alerte du contrat API a un libellé',
        () {
      const types = ['motion', 'person', 'vehicle', 'line_crossing', 'tamper'];
      const severities = ['info', 'warning', 'high', 'critical'];
      const statuses = ['open', 'acknowledged', 'resolved'];

      for (final locale in AppStrings.supportedLocales) {
        final app = AppStrings.of(locale);
        for (final type in types) {
          expect(app.keys, contains('eventType_$type'), reason: locale);
        }
        for (final severity in severities) {
          expect(app.keys, contains('severity_$severity'), reason: locale);
        }
        for (final status in statuses) {
          expect(app.keys, contains('alertStatus_$status'), reason: locale);
        }
      }
    });
  });
}
