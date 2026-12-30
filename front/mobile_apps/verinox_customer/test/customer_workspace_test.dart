import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';
import 'package:material_ui/material_ui.dart';
import 'package:verinox_customer/app/verinox_customer_app.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/features/workspace/customer_workspace_screen.dart';
import 'package:verinox_customer/features/workspace/workspace_date.dart';

class _Auth extends CustomerAuth {
  @override
  CustomerAuthState build() =>
      const CustomerAuthState(user: {'name': 'Test'}, loading: false);
}

class _Storage extends SecureStorage {
  String? current = 'test-session';

  @override
  Future<String?> getUserToken() async => current;

  @override
  Future<void> deleteUserToken() async => current = null;
}

class _Transport implements HttpClientAdapter {
  final posted = <RequestOptions>[];
  int reads = 0;
  bool expired = false;
  bool unavailable = false;
  void Function()? beforeRejection;

  @override
  void close({bool force = false}) {}

  @override
  Future<ResponseBody> fetch(
    RequestOptions request,
    Stream<Uint8List>? stream,
    Future<void>? cancelFuture,
  ) async {
    ResponseBody json(int status, Object data) => ResponseBody.fromString(
      jsonEncode({'data': data}),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
    if (expired) {
      beforeRejection?.call();
      return json(401, {});
    }
    if (request.path == '/verinox/customer-accounts') {
      return json(200, [
        {'id': 'owner-id', 'display_name': 'Deniz', 'role': 'owner'},
        {'id': 'member-id', 'display_name': 'Ada', 'role': 'member'},
      ]);
    }
    if (request.path == '/verinox/customer-accounts/owner-id/workspace') {
      reads++;
      if (unavailable) {
        return json(200, {
          for (final section in ['services', 'mailboxes', 'invoices'])
            section: {
              'status': 'unavailable',
              'reason_code': section == 'invoices'
                  ? 'billing_not_configured'
                  : 'provider_not_configured',
              'items': [],
            },
        });
      }
      return json(200, {
        'services': {
          'status': 'available',
          'items': [
            {
              'name': 'Test alanı',
              'status': 'active',
              'renewal_at': '2027-06-10T22:30:00Z',
            },
          ],
        },
        'mailboxes': {
          'status': 'available',
          'items': [
            {
              'address': 'test@example.test',
              'status': 'active',
              'used_bytes': 1024,
              'quota_bytes': 1048576,
            },
          ],
        },
        'invoices': {
          'status': 'available',
          'items': [
            {
              'number': 'VX-41',
              'status': 'open',
              'total_minor': 123456,
              'currency': 'TRY',
              'due_at': '2027-01-01T00:15:00+03:00',
              'paid_at': '2026-12-31',
            },
            {
              'number': 'VX-42',
              'status': 'paid',
              'total_minor': 0,
              'currency': 'TRY',
              'due_at': null,
              'paid_at': '2027-01-01T00:15:00+03:00',
            },
          ],
        },
      });
    }
    if (request.method == 'POST') {
      posted.add(request);
      return posted.length == 1 ? json(503, {}) : json(201, {'id': 'ticket'});
    }
    return json(404, {});
  }
}

void main() {
  test(
    'the web and the app share UTC dates for instants and exact TRY totals',
    () {
      final cases = jsonDecode(
        File('../../fixtures/verinox-workspace.json').readAsStringSync(),
      ) as Map<String, dynamic>;
      for (final pair in cases['dates'] as List) {
        expect(
          formatWorkspaceDate(pair[0]),
          pair[1],
          reason: pair[0].toString(),
        );
      }
      for (final pair in cases['totals'] as List) {
        expect(
          formatInvoiceTotal(pair[0], 'TRY'),
          pair[1],
          reason: pair[0].toString(),
        );
      }
      expect(formatInvoiceTotal(100, 'XYZ'), isNull);
    },
  );

  late ProviderContainer scope;
  late _Transport transport;
  late _Storage storage;
  setUp(() {
    storage = _Storage();
    transport = _Transport();
    scope = ProviderContainer.test(
      overrides: [
        customerAuthProvider.overrideWith(_Auth.new),
        secureStorageProvider.overrideWithValue(storage),
      ],
    );
    scope.read(apiClientProvider).dio.httpClientAdapter = transport;
  });

  Future<void> open(WidgetTester tester) async {
    tester.view.physicalSize = const Size(460, 1200);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: scope,
        child: const VerinoxCustomerApp(),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Ada'));
    await tester.pumpAndSettle();
    expect(transport.reads, 0);
    await tester.tap(find.text('Deniz'));
    await tester.pumpAndSettle();
    expect(transport.reads, 1);
  }

  testWidgets(
    'owner sees details and a failed draft retries under the same account and key',
    (tester) async {
      await open(tester);
      expect(find.text('Açık · 1.234,56 TRY'), findsOneWidget);
      await tester.tap(find.text('VX-41'));
      await tester.pumpAndSettle();
      expect(find.text('Son ödeme tarihi (UTC): 31.12.2026'), findsOneWidget);
      expect(find.textContaining('Ödeme tarihi:'), findsNothing);
      expect(
        find.text('Uygulama üzerinden ödeme henüz kullanılamıyor.'),
        findsOneWidget,
      );
      await tester.tap(find.text('Destek talebi aç'));
      await tester.pumpAndSettle();
      expect(find.text('Fatura desteği · VX-41'), findsOneWidget);
      await tester.tap(find.text('Gönder'));
      await tester.pumpAndSettle();
      expect(transport.posted, isEmpty);
      expect(find.text('10–5000 karakter girin.'), findsOneWidget);
      await tester.enterText(
        find.byType(TextFormField).last,
        'Faturamı kontrol eder misiniz?',
      );
      await tester.tap(find.text('Gönder'));
      await tester.pumpAndSettle();
      expect(find.textContaining('doğrulanamadı'), findsOneWidget);
      await tester.tap(find.text('Gönder'));
      await tester.pumpAndSettle();
      expect(transport.posted, hasLength(2));
      final first = transport.posted.first;
      expect(first.path, '/verinox/customer-accounts/owner-id/support-tickets');
      expect(first.headers['X-User-Session'], 'true');
      expect(first.data['category'], 'billing');
      expect(first.headers['Idempotency-Key'], isNotEmpty);
      expect(
        transport.posted.last.headers['Idempotency-Key'],
        first.headers['Idempotency-Key'],
      );
      expect(find.byType(AlertDialog), findsNothing);
    },
  );

  testWidgets(
    'reopening refreshes the workspace and an expired session drops private routes',
    (tester) async {
      await open(tester);
      await tester.tap(find.text('Test alanı'));
      await tester.pumpAndSettle();
      expect(find.text('Yenileme (UTC): 10.06.2027'), findsOneWidget);
      await tester.tap(find.text('test@example.test'));
      await tester.pumpAndSettle();
      expect(find.text('Kota: 1.0 MB'), findsOneWidget);
      await tester.pageBack();
      await tester.pumpAndSettle();
      await tester.tap(find.text('Deniz'));
      await tester.pumpAndSettle();
      expect(transport.reads, 2);
      transport.expired = true;
      scope.invalidate(customerWorkspaceProvider('owner-id'));
      await tester.pumpAndSettle();
      expect(storage.current, isNull);
      expect(find.text('Verinox müşteri alanı'), findsOneWidget);
      expect(find.byType(CustomerWorkspaceScreen), findsNothing);
      expect(find.text('VX-41'), findsNothing);
    },
  );

  testWidgets(
    'paid invoice timestamps carry the same explicit UTC date',
    (tester) async {
      await open(tester);
      await tester.tap(find.text('VX-42'));
      await tester.pumpAndSettle();
      expect(find.text('Ödeme tarihi (UTC): 31.12.2026'), findsOneWidget);
    },
  );

  testWidgets(
    'an unconfigured account can ask for help without fabricated records',
    (tester) async {
      transport.unavailable = true;
      await open(tester);
      expect(find.textContaining('Faturalama bağlantısı'), findsOneWidget);
      expect(find.byType(ExpansionTile), findsNothing);
      await tester.tap(find.text('Hesap için destek al'));
      await tester.pumpAndSettle();
      expect(find.byType(AlertDialog), findsOneWidget);
      await tester.tap(find.text('İptal'));
      await tester.pumpAndSettle();
      expect(transport.posted, isEmpty);
    },
  );

  test('a late rejection does not clear the next session', () async {
    transport.expired = true;
    transport.beforeRejection = () => storage.current = 'another-session';
    await expectLater(
      scope
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/me',
            useUserSession: true,
          ),
      throwsA(isA<DioException>()),
    );
    expect(storage.current, 'another-session');
    expect(scope.read(customerAuthProvider).signedIn, isTrue);
  });
}
