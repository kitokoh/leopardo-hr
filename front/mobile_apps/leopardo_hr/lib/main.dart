import 'dart:async';
import 'dart:ui' show PlatformDispatcher;

// `kDebugMode` n'est pas re-exporte par `material_ui` : import explicite.
import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:material_ui/material_ui.dart';
import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:leopardo_core/core/storage/secure_storage.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/widgets/startup_gate.dart';
import 'package:sentry_flutter/sentry_flutter.dart';

import 'app.dart';

import 'package:leopardo_core/core/i18n/device_locale.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
// `deviceL10n` : libelles hors BuildContext (pattern #5278).
import 'package:leopardo_core/l10n/l10n.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  FlutterError.onError = (details) {
    FlutterError.presentError(details);
  };
  ErrorWidget.builder = (details) => _StartupRuntimeError(details: details);

  // #2827 : Sentry initialisé comme les autres apps (employee/manager/platform admin),
  // non bloquant — le premier rendu passe par StartupGate dans appRunner.
  await SentryFlutter.init(
    (options) {
      options.dsn = const String.fromEnvironment(
        'SENTRY_DSN',
        defaultValue: '',
      );
      options.tracesSampleRate = 0.2; // #2766 : échantillonnage borné (PII)
    },
    appRunner: () => runApp(
      StartupGate(
        appName: 'Leopardo RH',
        initializer: _bootstrap,
        criticalInitializer: _bootstrapCritical,
        optionalInitializer: _safeGoogleSignInInitialize,
        child: const ProviderScope(child: LeopardoApp()),
      ),
    ),
  );
}

/// Ops critiques : JAMAIS soumises à un timeout.
Future<void> _bootstrapCritical() async {
  await _runStartupStep('Hive offline cache', _openOfflineCache);
  await _runStartupStep('Locale formatting', _initializeLocales);
}

/// Conservé pour compatibilité.
Future<void> _bootstrap() async {
  unawaited(_safeGoogleSignInInitialize());
  await _openOfflineCache();
  await _initializeLocales();
}

Future<void> _safeGoogleSignInInitialize() async {
  try {
    await GoogleSignIn.instance.initialize(
      // serverClientId est le web client id (type 3) — obligatoire pour que
      // authenticate() retourne un idToken vérifiable par le backend.
      serverClientId: const String.fromEnvironment(
        'GOOGLE_WEB_CLIENT_ID',
        // T095 (QA 2026-08-15) : l'ID n'est plus codé en dur — fourni par
        // --dart-define en build ; repli DEBUG uniquement (masqué en release).
        // #3294 : aucun repli en dur — l'ID doit venir de --dart-define
        // (GOOGLE_WEB_CLIENT_ID), sinon le sign-in Google est désactivé.
        defaultValue: '',
      ),
    );
  } catch (error, stackTrace) {
    debugPrint('Google Sign-In init skipped: $error');
    debugPrintStack(stackTrace: stackTrace);
  }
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
  await initializeDateFormatting(deviceIntlDateLocale, null);
  await initializeDateFormatting('fr_CA', null);
  await initializeDateFormatting('fr_BE', null);
  await initializeDateFormatting('ar', null);
  await initializeDateFormatting('ar_SA', null);
  await initializeDateFormatting('ar_MA', null);
  await initializeDateFormatting('tr', null);
  await initializeDateFormatting('tr_TR', null);
  await initializeDateFormatting('en', null);
  await initializeDateFormatting('en_US', null);
  await initializeDateFormatting('en_GB', null);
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

  /// Libelle de l'ecran de secours, dans la langue du device.
  ///
  /// `ErrorWidget.builder` est construit hors de l'arbre `MaterialApp` :
  /// `context.l10n` n'existe pas ici. On passe donc par [deviceL10n], le
  /// helper prevu exactement pour ce cas (pattern #5278 : providers,
  /// repositories, callbacks sans BuildContext) — il derive la locale de
  /// l'appareil et retombe sur le francais.
  ///
  /// Les libelles vivaient EN DUR dans un `switch` sur `languageCode` :
  /// la garde `check-i18n-diff.js` les a signales comme du texte
  /// utilisateur hors catalogue (4 chaines, #10453). La cle
  /// `startupErrorTitle` existe desormais dans les 4 ARB.
  String _startupErrorLabel() {
    final label = deviceL10n.startupErrorTitle;
    // Le detail technique n'est utile qu'en debug : en release il exposerait
    // des informations internes a l'utilisateur final.
    return kDebugMode ? '$label\n${details.exceptionAsString()}' : label;
  }

  @override
  Widget build(BuildContext context) {
    final label = labelFor(PlatformDispatcher.instance.locale);
    // #10458 — le détail technique de l'exception n'est affiché qu'en debug :
    // en release l'écran de secours reste neutre et ne fuit rien.
    final text = kDebugMode ? '$label\n${details.exceptionAsString()}' : label;

    return ColoredBox(
      color: AppColors.mobileDarkBg,
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(
            // #audit-mobile : l'apostrophe avait ete perdue (« Erreur d
            // affichage ») et l'exception brute etait affichee meme en release.
            // `ErrorWidget.builder` s'execute HORS de l'arbre MaterialApp :
            // `context.l10n` n'y est pas disponible, on lit donc la locale du
            // device directement. Le detail technique reste en debug seulement.
            _startupErrorLabel(),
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
