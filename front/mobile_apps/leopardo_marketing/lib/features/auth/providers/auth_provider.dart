import 'dart:async';

import 'package:flutter_riverpod/legacy.dart';
import 'package:leopardo_core/core/api/api_exceptions.dart';
import 'package:leopardo_core/models/employee.dart';
import 'package:leopardo_marketing/features/auth/data/auth_repository.dart';

/// Issue #3006 (T166) : état d'authentification de l'app Marketing — pattern
/// leopardo_manager/leopardo_hr, sans push notifications (hors périmètre).
class AuthState {
  final bool isLoading;
  final Employee? employee;
  final String? error;

  AuthState({this.isLoading = false, this.employee, this.error});

  AuthState copyWith({
    bool? isLoading,
    Employee? employee,
    String? error,
    bool clearError = false,
  }) {
    return AuthState(
      isLoading: isLoading ?? this.isLoading,
      employee: employee ?? this.employee,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class AuthNotifier extends StateNotifier<AuthState> {
  static const _startupAuthTimeout = Duration(seconds: 12);

  final AuthRepository _repository;

  /// #10312 — timer du délai de démarrage de `checkAuth()`.
  ///
  /// `Future.timeout()` programme un `Timer` interne qu'aucun appelant ne peut
  /// annuler : détruit pendant que la requête est en vol, il survit à l'arbre
  /// de widgets et `flutter test` échoue avec « A Timer is still pending even
  /// after the widget tree was disposed ». Le délai est donc porté par un
  /// `Timer` que l'on possède, annulé dans `dispose()`.
  Timer? _startupTimer;
  Completer<void>? _startupCompleter;

  AuthNotifier(this._repository) : super(AuthState(isLoading: true)) {
    Future.microtask(checkAuth);
  }

  @override
  void dispose() {
    _startupTimer?.cancel();
    _startupTimer = null;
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
      if (!mounted) return;
      if (data != null) {
        state = state.copyWith(isLoading: false, employee: data['employee']);
      } else {
        state = state.copyWith(isLoading: false);
      }
    } catch (_) {
      if (!mounted) return;
      state = state.copyWith(isLoading: false);
    } finally {
      _startupTimer?.cancel();
      _startupTimer = null;
      if (identical(_startupCompleter, completer)) _startupCompleter = null;
    }
  }

  Future<bool> login(String email, String password) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final data = await _repository.login(email, password);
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
    await _repository.logout();
    state = state.copyWith(employee: null);
  }
}
