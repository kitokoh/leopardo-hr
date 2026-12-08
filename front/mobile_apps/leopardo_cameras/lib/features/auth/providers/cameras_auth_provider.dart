import 'dart:async';

import 'package:flutter_riverpod/legacy.dart';
import 'package:leopardo_cameras/features/auth/data/cameras_auth_repository.dart';
import 'package:leopardo_core/core/api/api_exceptions.dart';
import 'package:leopardo_core/models/employee.dart';

/// État d'authentification (pattern leopardo_travel_agent, fichier préfixé
/// « cameras_ » pour le garde anti-duplication core<->apps #7652).
class AuthState {
  const AuthState({this.isLoading = false, this.employee, this.error});

  final bool isLoading;
  final Employee? employee;
  final String? error;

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

  final CamerasAuthRepository _repository;

  /// #10312 — timer de démarrage ANNULABLE (même correctif que
  /// `leopardo_core`). `Future.timeout` arme un timer non annulable qui
  /// survit à `dispose()` et fait échouer les tests sur « A Timer is still
  /// pending even after the widget tree was disposed ».
  Timer? _startupTimer;

  AuthNotifier(this._repository) : super(const AuthState(isLoading: true)) {
    Future.microtask(checkAuth);
  }

  @override
  void dispose() {
    _startupTimer?.cancel();
    _startupTimer = null;
    super.dispose();
  }

  Future<void> checkAuth() async {
    state = state.copyWith(isLoading: true);

    final completer = Completer<Map<String, dynamic>?>();
    _startupTimer?.cancel();
    _startupTimer = Timer(_startupAuthTimeout, () {
      if (!completer.isCompleted) {
        completer.completeError(TimeoutException('checkAuth timeout'));
      }
    });

    try {
      final data = await Future.any<Map<String, dynamic>?>([
        _repository.checkAuth(),
        completer.future,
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
    // `copyWith(employee: null)` conserverait l'employé (opérateur ??) :
    // on repart d'un état vierge pour que le redirect() renvoie sur /login.
    state = const AuthState();
  }
}
