// This is a basic Flutter widget test.
//
// To perform an interaction with a widget in your test, use the WidgetTester
// utility in the flutter_test package. For example, you can send tap and scroll
// gestures. You can also use WidgetTester to find child widgets in the widget
// tree, read text, and verify that the values of widget properties are correct.

import 'package:flutter_test/flutter_test.dart';
import 'package:verinox_customer/app/verinox_customer_app.dart';
import 'package:verinox_customer/core/customer_state.dart';

void main() {
  test('Verinox customer app root is defined', () {
    expect(const VerinoxCustomerApp(), isNotNull);
  });

  test(
    'workspace sections surface provider unavailability without fake items',
    () {
      final section = CustomerWorkspaceSection.fromJson({
        'status': 'unavailable',
        'reason_code': 'provider_not_configured',
        'items': <Object>[],
      });

      expect(section.available, isFalse);
      expect(section.reasonCode, 'provider_not_configured');
      expect(section.items, isEmpty);
    },
  );

  test(
    'workspace sections reject data attached to an unavailable provider',
    () {
      expect(
        () => CustomerWorkspaceSection.fromJson({
          'status': 'unavailable',
          'reason_code': 'provider_not_configured',
          'items': [
            <String, Object>{'id': 'sample'},
          ],
        }),
        throwsA(isA<FormatException>()),
      );
    },
  );
}
