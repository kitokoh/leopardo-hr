import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/services/push_notification_service.dart';
import 'package:leopardo_core/core/storage/app_preferences.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';
import 'package:leopardo_core/features/auth/data/auth_repository.dart';
import 'package:leopardo_core/features/auth/providers/auth_provider.dart';

/// #10312 — le timer de démarrage de `AuthNotifier` doit être annulable.
///
/// `checkAuth()` applique un délai de 12 s. Avant ce correctif, ce timer
/// survivait à la destruction du notifier : `flutter test` échouait sur
/// « A Timer is still pending even after the widget tree was disposed »
/// (check requis « Analyze leopardo_employee » rouge sur `main`).
///
/// Ces tests tournent dans une zone `FakeAsync`-like : `testWidgets` fournit
/// une horloge contrôlée, et `tester.pump` avance le temps. Un timer encore
/// armé à la fin du test fait échouer `flutter test` — c'est exactement le
/// symptôme que l'on veut interdire.
void main() {
  testWidgets('dispose() annule le timer de démarrage', (tester) async {
    final notifier = AuthNotifier(
      _NeverCompletingAuthRepository(),
      PushNotificationService(),
      ApiClient(SecureStorage(), AppPreferences()),
    );

    // Laisse le `Future.microtask(checkAuth)` s'exécuter et armer le timer.
    await tester.pump();

    notifier.dispose();

    // Si le timer n'était pas annulé, ce test échouerait à la fin avec
    // « A Timer is still pending even after the widget tree was disposed ».
    await tester.pump(const Duration(seconds: 1));
  });

  testWidgets('une réponse immédiate n\'arme aucun timer résiduel',
      (tester) async {
    final notifier = AuthNotifier(
      _ImmediateAuthRepository(),
      PushNotificationService(),
      ApiClient(SecureStorage(), AppPreferences()),
    );

    await tester.pump();
    await tester.pump();

    expect(notifier.state.isLoading, isFalse);
    notifier.dispose();
  });

  testWidgets('le délai de démarrage se résout sans laisser de timer',
      (tester) async {
    final notifier = AuthNotifier(
      _NeverCompletingAuthRepository(),
      PushNotificationService(),
      ApiClient(SecureStorage(), AppPreferences()),
    );

    await tester.pump();
    // Au-delà des 12 s : le timer se déclenche, l'état sort du chargement.
    await tester.pump(const Duration(seconds: 13));

    expect(notifier.state.isLoading, isFalse);
    notifier.dispose();
  });
}

/// Un dépôt dont `checkAuth()` ne se termine jamais : c'est ce qui figeait
/// l'écran de chargement et laissait le timer pendant.
class _NeverCompletingAuthRepository implements AuthRepository {
  @override
  Future<Map<String, dynamic>?> checkAuth() =>
      Completer<Map<String, dynamic>?>().future;

  @override
  dynamic noSuchMethod(Invocation invocation) =>
      throw UnimplementedError('Non utilisé par ce test');
}

/// Un dépôt qui répond immédiatement (session absente).
class _ImmediateAuthRepository implements AuthRepository {
  @override
  Future<Map<String, dynamic>?> checkAuth() async => null;

  @override
  dynamic noSuchMethod(Invocation invocation) =>
      throw UnimplementedError('Non utilisé par ce test');
}
