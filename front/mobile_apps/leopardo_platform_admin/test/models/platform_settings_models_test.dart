import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_platform_admin/src/features/platform/platform_models.dart';

void main() {
  group('PlatformPaymentGateway', () {
    test('reads resolved source and only the masked secret status', () {
      final gateway = PlatformPaymentGateway.fromJson({
        'gateway': 'stripe',
        'mode': 'test',
        'is_active': true,
        'source': 'database',
        'config': {'price_pilot': 'price_pilot_test'},
        'secrets': {
          'secret_key': {'configured': true, 'mask': 'sk_test_••••1234'},
        },
      });

      expect(gateway.gateway, 'stripe');
      expect(gateway.source, 'database');
      expect(gateway.isActive, isTrue);
      expect(gateway.config['price_pilot'], 'price_pilot_test');
      expect(gateway.secrets['secret_key']?.configured, isTrue);
      expect(gateway.secrets['secret_key']?.mask, 'sk_test_••••1234');
    });
  });

  group('PlatformConnectorType', () {
    test('maps schema fields, options and secret indicators', () {
      final connector = PlatformConnectorType.fromJson({
        'key': 'bank_transfer',
        'label': 'Virement bancaire',
        'category': 'bank',
        'provider': 'Example Bank',
        'docs_url': 'https://example.test/docs',
        'fields': [
          {
            'key': 'currency',
            'label': 'Devise',
            'type': 'select',
            'required': true,
            'options': [
              {'value': 'EUR', 'label': 'EUR — Euro'},
              {'value': 'XOF', 'label': 'XOF — Franc CFA'},
            ],
          },
          {
            'key': 'iban',
            'label': 'IBAN',
            'type': 'password',
            'secret': true,
            'required': true,
          },
        ],
      });

      expect(connector.fields, hasLength(2));
      expect(connector.fields.first.options, ['EUR', 'XOF']);
      expect(connector.fields.first.optionLabels['XOF'], 'XOF — Franc CFA');
      expect(connector.fields.last.secret, isTrue);
      expect(connector.fields.last.required, isTrue);
    });
  });

  test('maps connection status and masked secrets without a secret value', () {
    final connection = PlatformConnectorConnection.fromJson({
      'id': 18,
      'catalog_key': 'bank_transfer',
      'label': 'Compte principal',
      'status': 'active',
      'config': {'currency': 'EUR'},
      'secrets': {
        'iban': {'configured': true, 'mask': '••••2606'},
      },
      'is_default': true,
      'last_check_status': 'validated',
      'last_checked_at': '2026-12-18T10:00:00Z',
    });

    expect(connection.id, 18);
    expect(connection.status, 'active');
    expect(connection.isDefault, isTrue);
    expect(connection.lastCheckStatus, 'validated');
    expect(connection.secrets['iban']?.mask, '••••2606');
  });
}
