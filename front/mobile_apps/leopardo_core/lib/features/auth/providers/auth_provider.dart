import 'dart:async';

import 'package:flutter_riverpod/legacy.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/api/session_expired_handler.dart';
import 'package:leopardo_core/core/services/push_notification_service.dart';
import 'package:leopardo_core/features/auth/data/auth_repository.dart';
import 'package:leopardo_core/models/employee.dart';
import 'package:leopardo_core/core/providers/core_providers.dart';
import 'package:leopardo_core/core/api/api_exceptions.dart';

class AuthState {
  final bool isLoading;
  final Employee? employee;
  final String? error;

  /// Token de challenge 2FA (non null → l'utilisateur doit saisir son code TOTP).
  final String? mfaChallengeToken;

  AuthState({
    this.isLoading = false,
    this.employee,
    this.error,
    this.mfaChallengeToken,
  });

  AuthState copyWith({
    bool? isLoading,
    Employee? employee,
    String? error,
    bool clearError = false,
    String? mfaChallengeToken,
    bool clearMfaChallenge = false,
  }) {
    return AuthState(
      isLoading: isLoading ?? this.isLoading,
      employee: employee ?? this.employee,
      error: clearError ? null : (error ?? this.error),
      mfaChallengeToken: clearMfaChallenge
          ? null
          : (mfaChallengeToken ?? this.mfaChallengeToken),
    );
  }
}

class AuthNotifier extends StateNotifier<AuthState> {
  static const _startupAuthTimeout = Duration(seconds: 12);

  final AuthRepository _repository;
  final PushNotificationService _pushNotifications;
  final ApiClient _apiClient;

  /// #10312 — timer du délai de démarrage de `checkAuth()`.
  ///
  /// `Future.timeout()` programme un `Timer` interne qu'aucun appelant ne peut
  /// annuler. Quand le notifier est détruit alors que la requête est encore en
  /// vol (test widget qui démonte l'arbre, changement de compte, hot restart),
  /// ce timer survit à l'arbre : `flutter test` échoue avec
  /// « A Timer is still pending even after the widget tree was disposed ».
  ///
  /// Le délai est donc porté par un `Timer` que l'on possède — annulé dans
  /// `dispose()` — et la course entre la réponse et l'expiration est arbitrée
  /// par un `Completer` unique. Le comportement observable est inchangé :
  /// au-delà de `_startupAuthTimeout`, `checkAuth()` rend la main sans
  /// employé, exactement comme le faisait `timeout()`.
  Timer? _startupTimer;
  Completer<void>? _startupCompleter;

  AuthNotifier(this._repository, this._pushNotifications, this._apiClient)
      : super(AuthState(isLoading: true)) {
    Future.microtask(checkAuth);
  }

  @override
  void dispose() {
    _startupTimer?.cancel();
    _startupTimer = null;
    // Un `Completer` jamais complété laisserait l'`await` suspendu pour
    // toujours : on le clôt avant de rendre la main.
    final pending = _startupCompleter;
    if (pending != null && !pending.isCompleted) {
      pending.complete();
    }
    _startupCompleter = null;
    super.dispose();
  }

  Future<void> checkAuth() async {
    state = state.copyWith(isLoading: true);

    final completer = Completer<void>();
    _startupCompleter = completer;
    _startupTimer?.cancel();
    _startupTimer = Timer(_startupAuthTimeout, () {
      if (!completer.isCompleted) completer.complete();
    });

    try {
      final data = await Future.any<Map<String, dynamic>?>([
        _repository.checkAuth(),
        completer.future.then((_) => null),
      ]);
      // Le notifier peut avoir été disposé pendant l'attente (écran quitté,
      // arbre de widgets démonté) : écrire `state` après coup lèverait
      // « Tried to use a disposed StateNotifier » (#10280).
      if (!mounted) return;
      if (data != null) {
        state = state.copyWith(isLoading: false, employee: data['employee']);
      } else {
        state = state.copyWith(isLoading: false);
      }
    } catch (e) {
      // #10312 — le timer de démarrage est annulé dans le `finally` ci-dessous
      // (champ `_startupTimer`) ; ne jamais référencer un `_startupAuthTimer`
      // inexistant, qui cassait la compilation Dart des builds Flutter.
      if (!mounted) return;
      state = state.copyWith(isLoading: false);
    } finally {
      _startupTimer?.cancel();
      _startupTimer = null;
      if (identical(_startupCompleter, completer)) _startupCompleter = null;
    }
  }

  Future<bool> login(String email, String password) async {
    state = state.copyWith(
      isLoading: true,
      clearError: true,
      clearMfaChallenge: true,
    );
    try {
      final data = await _repository.login(email, password);

      // #5627 — Challenge 2FA.
      if (data.containsKey('mfa_challenge_token')) {
        state = state.copyWith(
          isLoading: false,
          mfaChallengeToken: data['mfa_challenge_token'] as String,
        );
        return false;
      }

      state = state.copyWith(isLoading: false, employee: data['employee']);
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  /// Vérifie le code TOTP (ou de récupération) après un challenge 2FA.
  Future<bool> verifyMfaChallenge({String? code, String? recoveryCode}) async {
    final challengeToken = state.mfaChallengeToken;
    if (challengeToken == null) return false;

    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final data = await _repository.verifyMfaChallenge(
        challengeToken: challengeToken,
        code: code,
        recoveryCode: recoveryCode,
      );
      state = state.copyWith(
        isLoading: false,
        employee: data['employee'],
        clearMfaChallenge: true,
      );
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  Future<bool> loginWithGoogle() async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final data = await _repository.loginWithGoogle();
      state = state.copyWith(isLoading: false, employee: data['employee']);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  Future<bool> register({
    required String firstName,
    required String lastName,
    required String email,
    required String password,
  }) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final data = await _repository.register(
        firstName: firstName,
        lastName: lastName,
        email: email,
        password: password,
      );
      state = state.copyWith(isLoading: false, employee: data['employee']);
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  Future<void> logout() async {
    await _pushNotifications.unregisterCurrentToken(apiClient: _apiClient);
    await _repository.logout();
    state = AuthState(); // reset completely
  }

  /// Issue #2737 (QA 2026-08-15) — session révoquée (401) : reset local
  /// complet SANS appel API (l'intercepteur 401 a déjà supprimé le token ;
  /// un logout() complet récurserait via l'intercepteur).
  void handleSessionExpired() {
    state = AuthState();
  }

  Future<bool> updateProfile({
    required String firstName,
    required String lastName,
    required String email,
    String? personalEmail,
    String? recoveryEmail,
    String? personalPhone,
  }) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final employee = await _repository.updateProfile(
        firstName: firstName,
        lastName: lastName,
        email: email,
        personalEmail: personalEmail,
        recoveryEmail: recoveryEmail,
        personalPhone: personalPhone,
      );
      state = state.copyWith(isLoading: false, employee: employee);
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  Future<bool> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmation,
  }) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      await _repository.changePassword(
        currentPassword: currentPassword,
        newPassword: newPassword,
        confirmation: confirmation,
      );
      state = state.copyWith(isLoading: false);
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }

  Future<bool> updatePreferredLanguage(String language) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final employee = await _repository.updatePreferredLanguage(language);
      state = state.copyWith(isLoading: false, employee: employee);
      return true;
    } catch (e) {
      if (e is ApiException) {
        state = state.copyWith(isLoading: false, error: e.message);
        return false;
      }
      state = state.copyWith(isLoading: false, error: e.toString());
      return false;
    }
  }
}

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  final notifier = AuthNotifier(
    ref.watch(authRepositoryProvider),
    ref.watch(pushNotificationServiceProvider),
    ref.watch(apiClientProvider),
  );
  // Issue #3153 : enregistrement du handler de session expirée via un holder
  // pour ne pas referencer `authProvider` depuis `apiClientProvider`
  // (cycle statique de providers → top_level_cycle).
  ref.watch(sessionExpiredHandlerProvider).callback =
      notifier.handleSessionExpired;
  return notifier;
});
