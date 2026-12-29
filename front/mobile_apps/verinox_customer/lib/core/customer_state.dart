import 'dart:math';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/storage/app_preferences.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';

final secureStorageProvider = Provider<SecureStorage>((ref) => SecureStorage());
final preferencesProvider = Provider<AppPreferences>((ref) => AppPreferences());
final apiClientProvider = Provider<ApiClient>((ref) {
  // Each authenticated session has its own requests and ETag cache.
  ref.watch(customerAuthProvider.select((auth) => auth.user));
  final api = ApiClient(
    ref.watch(secureStorageProvider),
    ref.watch(preferencesProvider),
    onUserUnauthorized: () {
      if (ref.mounted) ref.read(customerAuthProvider.notifier).expire();
    },
  );
  ref.onDispose(api.close);
  return api;
});

final customerAuthProvider = NotifierProvider<CustomerAuth, CustomerAuthState>(
  CustomerAuth.new,
);
final accountsProvider = FutureProvider.autoDispose<List<CustomerAccount>>((
  ref,
) async {
  final api = ref.watch(apiClientProvider);
  final response = await api.requestWithRetry<Map<String, dynamic>>(
    '/verinox/customer-accounts',
    useUserSession: true,
  );
  final data = response.data?['data'];
  if (data is! List) return const [];
  return data
      .whereType<Map>()
      .map((row) => CustomerAccount.fromJson(row.cast<String, dynamic>()))
      .toList();
});

final customerWorkspaceProvider = FutureProvider.autoDispose
    .family<CustomerWorkspace, String>((ref, accountId) async {
      final response = await ref
          .watch(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts/${Uri.encodeComponent(accountId)}/workspace',
            useUserSession: true,
          );
      final data = response.data?['data'];
      if (data is! Map) {
        throw const FormatException('Hesap çalışma alanı yanıtı geçersiz.');
      }
      return CustomerWorkspace.fromJson(data.cast<String, dynamic>());
    });

final notificationPreferencesProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
      final response = await ref
          .watch(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/notification-preferences',
            useUserSession: true,
          );
      final data = response.data?['data'];
      if (data is! Map) {
        throw const FormatException('Bildirim tercihleri alınamadı.');
      }
      final preferences = data.cast<String, dynamic>();
      for (final key in [
        'support_email_enabled',
        'support_whatsapp_enabled',
        'whatsapp_available',
        'whatsapp_phone_verified',
      ]) {
        if (preferences[key] is! bool) {
          throw const FormatException('Bildirim yanıtı geçersiz.');
        }
      }
      return preferences;
    });

final ticketsProvider = FutureProvider.autoDispose
    .family<List<CustomerTicket>, String>((ref, accountId) async {
      final response = await ref
          .watch(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/verinox/customer-accounts/${Uri.encodeComponent(accountId)}/support-tickets',
            useUserSession: true,
          );
      final data = response.data?['data'];
      final rows = data is Map ? data['items'] : data;
      if (rows is! List) return const [];
      return rows
          .whereType<Map>()
          .map((row) => CustomerTicket.fromJson(row.cast<String, dynamic>()))
          .toList();
    });

class CustomerAccount {
  const CustomerAccount({
    required this.id,
    required this.name,
    required this.role,
  });
  final String id;
  final String name;
  final String role;

  factory CustomerAccount.fromJson(Map<String, dynamic> json) =>
      CustomerAccount(
        id: json['id']?.toString() ?? '',
        name: json['display_name']?.toString() ?? 'Verinox hesabı',
        role: json['role']?.toString() ?? 'member',
      );
}

class CustomerWorkspace {
  const CustomerWorkspace({
    required this.services,
    required this.mailboxes,
    required this.invoices,
  });

  final CustomerWorkspaceSection services;
  final CustomerWorkspaceSection mailboxes;
  final CustomerWorkspaceSection invoices;

  factory CustomerWorkspace.fromJson(Map<String, dynamic> json) =>
      CustomerWorkspace(
        services: CustomerWorkspaceSection.fromJson(json['services']),
        mailboxes: CustomerWorkspaceSection.fromJson(json['mailboxes']),
        invoices: CustomerWorkspaceSection.fromJson(json['invoices']),
      );
}

class CustomerWorkspaceSection {
  const CustomerWorkspaceSection({
    required this.status,
    required this.reasonCode,
    required this.items,
  });

  final String status;
  final String? reasonCode;
  final List<Map<String, dynamic>> items;
  bool get available => status == 'available';

  factory CustomerWorkspaceSection.fromJson(Object? value) {
    if (value is! Map) {
      throw const FormatException('Hesap bölümü yanıtı geçersiz.');
    }
    final json = value.cast<String, dynamic>();
    final status = json['status'];
    final rawItems = json['items'];
    final reasonCode = json['reason_code'];
    if (status is! String ||
        !['available', 'unavailable'].contains(status) ||
        rawItems is! List ||
        (reasonCode != null && reasonCode is! String)) {
      throw const FormatException('Hesap bölümü yanıtı geçersiz.');
    }
    final items = rawItems.map((row) {
      if (row is! Map) {
        throw const FormatException('Hesap bölümü öğesi geçersiz.');
      }
      return row.cast<String, dynamic>();
    }).toList();
    if ((status == 'available' && reasonCode != null) ||
        (status == 'unavailable' && (reasonCode == null || items.isNotEmpty))) {
      throw const FormatException('Hesap bölümü durumu ve verisi tutarsız.');
    }
    return CustomerWorkspaceSection(
      status: status,
      reasonCode: reasonCode as String?,
      items: items,
    );
  }
}

class CustomerTicket {
  const CustomerTicket({
    required this.id,
    required this.subject,
    required this.status,
  });
  final String id;
  final String subject;
  final String status;

  factory CustomerTicket.fromJson(Map<String, dynamic> json) => CustomerTicket(
    id: json['id']?.toString() ?? '',
    subject: json['subject']?.toString() ?? 'Destek talebi',
    status: json['status']?.toString() ?? 'open',
  );
}

class CustomerAuthState {
  const CustomerAuthState({this.user, this.loading = true, this.error});
  final Map<String, dynamic>? user;
  final bool loading;
  final String? error;
  bool get signedIn => user != null;
}

class CustomerAuth extends Notifier<CustomerAuthState> {
  @override
  CustomerAuthState build() {
    Future.microtask(_restore);
    return const CustomerAuthState();
  }

  Future<void> _restore() async {
    final token = await ref.read(secureStorageProvider).getUserToken();
    if (token == null) {
      state = const CustomerAuthState(loading: false);
      return;
    }
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/me',
            useUserSession: true,
            maxRetriesOverride: 0,
          );
      state = CustomerAuthState(
        user: _map(response.data?['data']),
        loading: false,
      );
    } catch (_) {
      await ref.read(secureStorageProvider).deleteUserToken();
      state = const CustomerAuthState(loading: false);
    }
  }

  Future<void> login(String email, String password) async {
    state = const CustomerAuthState(loading: true);
    try {
      final response = await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/login',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'email': email.trim(),
              'password': password,
              'device_name': 'verinox-customer-mobile',
            },
          );
      final payload = response.data ?? const <String, dynamic>{};
      final token = payload['token']?.toString() ?? '';
      if (token.length < 16 || payload['token_type'] != 'Bearer') {
        throw const FormatException('Oturum açılamadı.');
      }
      await ref.read(secureStorageProvider).saveUserToken(token);
      state = CustomerAuthState(user: _map(payload['data']), loading: false);
      ref.invalidate(accountsProvider);
    } catch (error) {
      state = CustomerAuthState(
        loading: false,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> acceptVerifiedRegistration(Map<String, dynamic> payload) async {
    final token = payload['token']?.toString() ?? '';
    if (token.length < 16 || payload['token_type'] != 'Bearer') {
      throw const FormatException('Doğrulama oturum açamadı.');
    }
    await ref.read(secureStorageProvider).saveUserToken(token);
    state = CustomerAuthState(user: _map(payload['data']), loading: false);
    ref.invalidate(accountsProvider);
  }

  Future<void> logout() async {
    try {
      await ref
          .read(apiClientProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/user/logout',
            method: 'POST',
            useUserSession: true,
            maxRetriesOverride: 0,
          );
    } catch (_) {
      // Local credential removal remains mandatory if the API is unavailable.
    }
    await ref.read(secureStorageProvider).deleteUserToken();
    state = const CustomerAuthState(loading: false);
  }

  void expire() {
    // ApiClient has already removed the rejected user token.
    state = const CustomerAuthState(loading: false);
  }
}

Map<String, dynamic>? _map(Object? value) =>
    value is Map ? value.cast<String, dynamic>() : null;

String createIdempotencyKey() {
  final random = Random.secure();
  final suffix = List.generate(
    20,
    (_) => random.nextInt(16).toRadixString(16),
  ).join();
  return 'mobile-${DateTime.now().toUtc().microsecondsSinceEpoch}-$suffix';
}
