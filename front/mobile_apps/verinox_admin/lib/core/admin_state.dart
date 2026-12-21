import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/storage/app_preferences.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';

final adminStorageProvider = Provider<SecureStorage>((ref) => SecureStorage());
final adminApiProvider = Provider<ApiClient>(
  (ref) => ApiClient(
    ref.watch(adminStorageProvider),
    AppPreferences(),
    onUnauthorized: () => ref.read(adminAuthProvider.notifier).expire(),
  ),
);
final adminAuthProvider = NotifierProvider<AdminAuth, AdminAuthState>(
  AdminAuth.new,
);

/// OAuth client IDs and app redirect URIs are public platform settings.
/// Secret values are never returned by this endpoint.
final adminSsoProviderSettings = FutureProvider<Map<String, dynamic>>((
  ref,
) async {
  try {
    final response = await ref
        .read(adminApiProvider)
        .requestWithRetry<Map<String, dynamic>>(
          '/platform/auth/providers',
          maxRetriesOverride: 0,
        );
    final data = response.data?['data'];
    return data is Map ? data.cast<String, dynamic>() : const {};
  } catch (_) {
    // The password login remains available if public OAuth metadata is down.
    return const {};
  }
});

final adminAccountsProvider = FutureProvider<List<AdminAccount>>((ref) async {
  final response = await ref
      .read(adminApiProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/platform/verinox/customer-accounts',
        maxRetriesOverride: 0,
      );
  final data = response.data?['data'];
  final rows = data is Map ? data['items'] : data;
  if (rows is! List) return const [];
  return rows
      .whereType<Map>()
      .map((row) => AdminAccount.fromJson(row.cast<String, dynamic>()))
      .toList();
});

final adminTicketsProvider = FutureProvider<List<AdminTicket>>((ref) async {
  final response = await ref
      .read(adminApiProvider)
      .requestWithRetry<Map<String, dynamic>>(
        '/platform/verinox/support-tickets',
        maxRetriesOverride: 0,
      );
  final data = response.data?['data'];
  final rows = data is Map ? data['items'] : data;
  if (rows is! List) return const [];
  return rows
      .whereType<Map>()
      .map((row) => AdminTicket.fromJson(row.cast<String, dynamic>()))
      .toList();
});

class AdminAccount {
  const AdminAccount({
    required this.id,
    required this.name,
    required this.status,
    required this.owner,
  });
  final String id;
  final String name;
  final String status;
  final String owner;

  factory AdminAccount.fromJson(Map<String, dynamic> json) => AdminAccount(
    id: json['id']?.toString() ?? '',
    name: json['display_name']?.toString() ?? 'Verinox hesabı',
    status: json['status']?.toString() ?? 'unknown',
    owner: json['owner_email']?.toString() ?? json['owner']?.toString() ?? '',
  );
}

class AdminTicket {
  const AdminTicket({
    required this.id,
    required this.accountName,
    required this.subject,
    required this.status,
    required this.priority,
  });
  final String id;
  final String accountName;
  final String subject;
  final String status;
  final String priority;

  factory AdminTicket.fromJson(Map<String, dynamic> json) => AdminTicket(
    id: json['id']?.toString() ?? '',
    accountName: json['account_name']?.toString() ?? 'Verinox hesabı',
    subject: json['subject']?.toString() ?? 'Destek talebi',
    status: json['status']?.toString() ?? 'open',
    priority: json['priority']?.toString() ?? 'normal',
  );
}

class AdminAuthState {
  const AdminAuthState({
    this.user,
    this.loading = true,
    this.error,
    this.requiresTwoFactor = false,
    this.ssoChallengeId,
  });
  final Map<String, dynamic>? user;
  final bool loading;
  final String? error;
  final bool requiresTwoFactor;
  final String? ssoChallengeId;
  bool get signedIn => user != null;
}

class AdminAuth extends Notifier<AdminAuthState> {
  @override
  AdminAuthState build() {
    Future.microtask(_restore);
    return const AdminAuthState();
  }

  Future<void> _restore() async {
    final token = await ref.read(adminStorageProvider).getToken();
    if (token == null) {
      state = const AdminAuthState(loading: false);
      return;
    }
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/me',
            maxRetriesOverride: 0,
          );
      state = AdminAuthState(
        user: asAdminMap(response.data?['data']),
        loading: false,
      );
    } catch (_) {
      await ref.read(adminStorageProvider).deleteToken();
      state = const AdminAuthState(loading: false);
    }
  }

  Future<void> login({
    required String email,
    required String password,
    required String code,
  }) async {
    state = state.copyWith(loading: true, error: null);
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/login',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'email': email.trim(),
              'password': password,
              'device_name': 'verinox-admin-mobile',
              if (code.trim().isNotEmpty) 'two_fa_code': code.trim(),
            },
          );
      final payload = response.data ?? const <String, dynamic>{};
      if (payload['error']?.toString() == 'TWO_FA_REQUIRED' ||
          response.statusCode == 202) {
        state = const AdminAuthState(loading: false, requiresTwoFactor: true);
        return;
      }
      final user = asAdminMap(payload['data']);
      final token = payload['token']?.toString() ?? '';
      if (user == null ||
          token.length < 16 ||
          payload['token_type'] != 'Bearer') {
        throw const FormatException('Operatör oturumu başlatılamadı.');
      }
      if (user['mfa_enrollment_required'] == true) {
        throw const FormatException(
          'Bu hesap Verinox operasyonlarına erişmeden önce MFA etkinleştirilmelidir.',
        );
      }
      await ref.read(adminStorageProvider).saveToken(token);
      state = AdminAuthState(user: user, loading: false);
    } catch (error) {
      state = AdminAuthState(
        loading: false,
        requiresTwoFactor: state.requiresTwoFactor,
        ssoChallengeId: state.ssoChallengeId,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> signInWithSso({
    required String provider,
    required String idToken,
  }) async {
    state = const AdminAuthState(loading: true);
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/sso/$provider',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'id_token': idToken,
              'device_name': 'verinox-admin-mobile-$provider',
            },
            maxRetriesOverride: 0,
          );
      final payload = response.data ?? const <String, dynamic>{};
      if (payload['error']?.toString() == 'TWO_FA_REQUIRED' ||
          response.statusCode == 202) {
        final challengeId = payload['challenge_id']?.toString() ?? '';
        if (challengeId.length != 64) {
          throw const FormatException('MFA doğrulama oturumu başlatılamadı.');
        }
        state = AdminAuthState(
          loading: false,
          requiresTwoFactor: true,
          ssoChallengeId: challengeId,
        );
        return;
      }
      await _storeSsoLogin(payload);
    } catch (error) {
      state = AdminAuthState(
        loading: false,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> verifySsoMfa(String code) async {
    final challengeId = state.ssoChallengeId;
    if (challengeId == null || challengeId.isEmpty) {
      state = const AdminAuthState(
        loading: false,
        error: 'Önce Google veya Microsoft ile giriş başlatın.',
      );
      return;
    }

    state = state.copyWith(loading: true, error: null);
    try {
      final response = await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/sso/verify-mfa',
            method: 'POST',
            isLoginRequest: true,
            data: {
              'challenge_id': challengeId,
              'two_fa_code': code.trim(),
              'device_name': 'verinox-admin-mobile-sso',
            },
            maxRetriesOverride: 0,
          );
      await _storeSsoLogin(response.data ?? const <String, dynamic>{});
    } catch (error) {
      state = AdminAuthState(
        loading: false,
        requiresTwoFactor: true,
        ssoChallengeId: state.ssoChallengeId,
        error: error.toString().replaceFirst('Exception: ', ''),
      );
    }
  }

  Future<void> _storeSsoLogin(Map<String, dynamic> payload) async {
    final user = asAdminMap(payload['data']);
    final token = payload['token']?.toString() ?? '';
    if (user == null ||
        token.length < 16 ||
        payload['token_type'] != 'Bearer') {
      throw const FormatException('Operatör oturumu başlatılamadı.');
    }
    if (user['mfa_enrollment_required'] == true) {
      throw const FormatException(
        'Bu hesap, Verinox operasyonlarına erişmeden önce MFA etkinleştirmelidir.',
      );
    }
    await ref.read(adminStorageProvider).saveToken(token);
    state = AdminAuthState(user: user, loading: false);
  }

  Future<void> updateProfile({
    required String name,
    required String email,
    String? currentPassword,
  }) async {
    final response = await ref
        .read(adminApiProvider)
        .requestWithRetry<Map<String, dynamic>>(
          '/platform/auth/profile',
          method: 'PATCH',
          data: {
            'name': name.trim(),
            'email': email.trim(),
            if (currentPassword != null && currentPassword.isNotEmpty)
              'current_password': currentPassword,
          },
          maxRetriesOverride: 0,
        );
    final user = asAdminMap(response.data?['data']);
    if (user == null) {
      throw const FormatException('Profil yanıtı geçersiz.');
    }
    state = AdminAuthState(user: user, loading: false);
  }

  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
  }) async {
    await ref
        .read(adminApiProvider)
        .requestWithRetry<Map<String, dynamic>>(
          '/platform/auth/change-password',
          method: 'POST',
          data: {
            'current_password': currentPassword,
            'new_password': newPassword,
          },
          maxRetriesOverride: 0,
        );
  }

  Future<void> requestPasswordReset(String email) async {
    await ref
        .read(adminApiProvider)
        .requestWithRetry<Map<String, dynamic>>(
          '/platform/auth/password/forgot',
          method: 'POST',
          isLoginRequest: true,
          data: {'email': email.trim()},
          maxRetriesOverride: 0,
        );
  }

  Future<void> completePasswordReset({
    required String email,
    required String code,
    required String newPassword,
  }) async {
    await ref
        .read(adminApiProvider)
        .requestWithRetry<Map<String, dynamic>>(
          '/platform/auth/password/reset',
          method: 'POST',
          isLoginRequest: true,
          data: {
            'email': email.trim(),
            'code': code.trim(),
            'new_password': newPassword,
            'new_password_confirmation': newPassword,
          },
          maxRetriesOverride: 0,
        );
  }

  Future<void> logout() async {
    try {
      await ref
          .read(adminApiProvider)
          .requestWithRetry<Map<String, dynamic>>(
            '/platform/auth/logout',
            method: 'POST',
            maxRetriesOverride: 0,
          );
    } catch (_) {
      // Always clear the local operator credential.
    }
    await ref.read(adminStorageProvider).deleteToken();
    state = const AdminAuthState(loading: false);
  }

  void expire() {
    unawaited(ref.read(adminStorageProvider).deleteToken());
    state = const AdminAuthState(loading: false);
  }
}

extension on AdminAuthState {
  AdminAuthState copyWith({bool? loading, String? error}) => AdminAuthState(
    user: user,
    loading: loading ?? this.loading,
    error: error,
    requiresTwoFactor: requiresTwoFactor,
    ssoChallengeId: ssoChallengeId,
  );
}

Map<String, dynamic>? asAdminMap(Object? value) =>
    value is Map ? value.cast<String, dynamic>() : null;
