import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/widgets/startup_gate.dart';

import 'package:sentry_flutter/sentry_flutter.dart';

import 'src/platform_admin_app.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await _ensureFirebaseInitialized();
  } catch (error) {
    debugPrint('Firebase background init skipped (platform_admin): $error');
  }
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  FlutterError.onError = (details) {
    FlutterError.presentError(details);
  };
  ErrorWidget.builder = (details) => _StartupRuntimeError(details: details);

  await SentryFlutter.init(
    (options) {
      options.dsn = const String.fromEnvironment(
        'SENTRY_DSN',
        defaultValue: '',
      );
      options.tracesSampleRate =
          0.2; // #2766 : échantillonnage borné (PII plateforme)
    },
    appRunner: () => runApp(
      StartupGate(
        appName: 'Leopardo Platform Admin',
        initializer: _bootstrap,
        criticalInitializer: _bootstrapCritical,
        optionalInitializer: _initFirebase,
        child: const ProviderScope(child: PlatformAdminApp()),
      ),
    ),
  );
}

Future<void> _bootstrap() async {
  await _bootstrapCritical();
}

Future<void> _bootstrapCritical() async {
  await _runStartupStep('Hive offline cache', _openOfflineCache);
  await _runStartupStep('Locale formatting', _initializeLocales);
}

Future<void> _initFirebase() async {
  try {
    await _ensureFirebaseInitialized().timeout(const Duration(seconds: 6));
    FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);
  } catch (error, stackTrace) {
    debugPrint('Firebase init skipped (platform_admin): $error');
    debugPrintStack(stackTrace: stackTrace);
  }
}

Future<void> _ensureFirebaseInitialized() async {
  if (Firebase.apps.isNotEmpty) return;
  await Firebase.initializeApp();
}

Future<void> _openOfflineCache() async {
  await Hive.initFlutter();
  try {
    await Hive.openBox('offlineCache');
    SecureStorage.purgeLegacyHiveToken();
  } catch (error, stackTrace) {
    debugPrint('Hive offlineCache recovery after open failure: $error');
    debugPrintStack(stackTrace: stackTrace);
    await Hive.deleteBoxFromDisk('offlineCache');
    await Hive.openBox('offlineCache');
  }
}

Future<void> _initializeLocales() async {
  await initializeDateFormatting('fr_FR', null);
  await initializeDateFormatting('ar', null);
  await initializeDateFormatting('tr_TR', null);
  await initializeDateFormatting('en_US', null);
}

Future<void> _runStartupStep(String label, Future<void> Function() step) async {
  try {
    await step();
  } catch (error, stackTrace) {
    debugPrint('Startup step skipped ($label): $error');
    debugPrintStack(stackTrace: stackTrace);
  }
}

class _StartupRuntimeError extends StatelessWidget {
  const _StartupRuntimeError({required this.details});

  final FlutterErrorDetails details;

  @override
  Widget build(BuildContext context) {
    return ColoredBox(
      color: AppColors.mobileDarkBg,
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(
            'Erreur d affichage Leopardo Platform Admin\n${details.exceptionAsString()}',
            textAlign: TextAlign.center,
            style: const TextStyle(
              color: AppColors.mobileDarkText,
              fontSize: AppTypography.sizeBodyCompact,
            ),
          ),
        ),
      ),
    );
  }
}
