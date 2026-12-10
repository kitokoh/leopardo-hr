import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:cupertino_ui/cupertino_ui.dart'
    show GlobalCupertinoLocalizations;

import 'dart:ui' show PlatformDispatcher;

import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/branding/tenant_theme.dart';
import 'package:leopardo_employee/core/providers/core_providers.dart';
import 'package:leopardo_core/core/theme/app_theme.dart';
import 'package:leopardo_core/core/providers/theme_mode_provider.dart';
import 'package:leopardo_core/features/auth/providers/auth_provider.dart';
import 'package:leopardo_employee/features/auth/screens/login_screen.dart';
import 'package:leopardo_employee/features/auth/screens/register_screen.dart';
import 'package:leopardo_employee/features/auth/screens/welcome_screen.dart';
import 'package:leopardo_employee/features/attendance/screens/attendance_screen.dart';
import 'package:leopardo_core/features/attendance/screens/history_screen.dart';
import 'package:leopardo_employee/features/attendance/screens/monthly_summary_screen.dart';
import 'package:leopardo_employee/features/home/screens/home_screen.dart';
import 'package:leopardo_employee/features/home/screens/modules_hub_screen.dart';
import 'package:leopardo_employee/features/absences/screens/absence_list_screen.dart';
import 'package:leopardo_employee/features/salary_advances/screens/salary_advance_list_screen.dart';
import 'package:leopardo_employee/features/payrolls/screens/payroll_list_screen.dart';
import 'package:leopardo_employee/features/notifications/screens/notification_list_screen.dart';
import 'package:leopardo_core/features/chat/screens/conversation_list_screen.dart';
import 'package:leopardo_core/features/chat/screens/conversation_screen.dart';
import 'package:leopardo_employee/features/evaluations/screens/evaluation_list_screen.dart';
import 'package:leopardo_employee/features/cabinet/screens/cabinet_screen.dart';
import 'package:leopardo_employee/features/settings/screens/settings_screen.dart';
import 'package:leopardo_core/features/settings/screens/two_factor_settings_screen.dart';
import 'package:leopardo_employee/features/profile/screens/profile_screen.dart';
import 'package:leopardo_employee/features/user_auth/screens/user_register_screen.dart';
import 'package:leopardo_employee/features/user_auth/screens/user_login_screen.dart';
import 'package:leopardo_employee/features/user_auth/screens/user_home_screen.dart';
import 'package:leopardo_employee/features/user_auth/screens/company_request_screen.dart';
// #5540 — Onboarding personnel multi-statuts
import 'package:leopardo_core/features/user_auth/screens/personal_status_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/company_integration_request_screen.dart';
import 'package:leopardo_employee/features/onboarding/screens/onboarding_screen.dart';
import 'package:leopardo_employee/features/attendance_geo/screens/attendance_geo_screen.dart';
import 'package:leopardo_employee/features/attendance_geo/screens/attendance_mode_picker_screen.dart';
import 'package:leopardo_employee/features/company_branding/providers/tenant_branding_provider.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_employee/offline_wrapper.dart';
import 'package:leopardo_core/features/auth/screens/two_factor_challenge_screen.dart';

import 'package:leopardo_employee/features/home/screens/employee_main_shell.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
// #10469 (suivi) — verticales terrain migrees depuis Expo : Production (BC-42)
// et Farm OS. Les ecrans vivaient dans `leopardo_core` sans routeur ; le
// producteur terrain etant un COLLABORATEUR, ils sont routes ici aussi.
import 'package:leopardo_core/features/production/screens/production_screen.dart';
import 'package:leopardo_core/features/farm/screens/farm_dashboard_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final authListenable = ValueNotifier<AuthState>(ref.read(authProvider));

  ref.listen<AuthState>(authProvider, (_, next) {
    authListenable.value = next;
  });

  ref.onDispose(authListenable.dispose);

  return GoRouter(
    initialLocation: '/welcome',
    refreshListenable: authListenable,
    // Issue #2748 — écran de secours au lieu d'une page blanche/erreur
    // quand une navigation ne matche aucune route.
    errorBuilder: (context, state) => Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.error_outline,
                size: 48,
                color: Colors.redAccent,
              ),
              const SizedBox(height: 12),
              Text(
                context.l10n.errorUnexpected,
                style: const TextStyle(
                  fontSize: AppTypography.sizeSubtitle,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 8),
              Text(context.l10n.pageNotFound, textAlign: TextAlign.center),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () => context.go('/'),
                child: Text(context.l10n.backToHome),
              ),
            ],
          ),
        ),
      ),
    ),
    redirect: (context, state) {
      final authState = authListenable.value;
      final isAuth = authState.employee != null;
      final hasMfaChallenge = authState.mfaChallengeToken != null;
      final location = state.matchedLocation;

      // Pendant l'hydratation auth, garder l'ecran courant visible.
      if (authState.isLoading) {
        return null;
      }

      // #5627 — Challenge 2FA en attente : rediriger vers l'écran de vérification.
      if (hasMfaChallenge && location != '/2fa-challenge') {
        return '/2fa-challenge';
      }
      // Si le challenge est résolu (employee défini), quitter l'écran 2FA.
      if (isAuth && location == '/2fa-challenge') {
        return '/';
      }

      const publicRoutes = {
        '/welcome',
        '/login',
        '/register',
        '/user-register',
        '/user-login',
        '/user-home',
        '/company-request',
        '/2fa-challenge',
        '/user-personal-status', // #5540
        '/user-company-integration', // #5540
      };
      final onPublic = publicRoutes.contains(location);

      if (!isAuth && !hasMfaChallenge && !onPublic) return '/welcome';
      if (isAuth && onPublic) return '/';
      return null;
    },
    routes: [
      // --- Public routes (no bottom nav) ---
      GoRoute(
        path: '/welcome',
        builder: (context, state) => const WelcomeScreen(),
      ),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(
        path: '/register',
        builder: (context, state) => const RegisterScreen(),
      ),
      // #5627 — Écran de vérification 2FA post-login.
      GoRoute(
        path: '/2fa-challenge',
        builder: (context, state) => const TwoFactorChallengeScreen(),
      ),
      GoRoute(
        path: '/user-register',
        builder: (context, state) => const UserRegisterScreen(),
      ),
      GoRoute(
        path: '/user-login',
        builder: (context, state) => const UserLoginScreen(),
      ),
      GoRoute(
        path: '/user-home',
        builder: (context, state) => const UserHomeScreen(),
      ),
      GoRoute(
        path: '/company-request',
        builder: (context, state) => const CompanyRequestScreen(),
      ),
      // #5540 — Onboarding personnel multi-statuts
      GoRoute(
        path: '/user-personal-status',
        builder: (context, state) => const PersonalStatusScreen(),
      ),
      GoRoute(
        path: '/user-company-integration',
        builder: (context, state) => const CompanyIntegrationRequestScreen(),
      ),

      // --- Authenticated routes with bottom nav ---
      ShellRoute(
        builder: (context, state, child) => EmployeeMainShell(child: child),
        routes: [
          GoRoute(path: '/', builder: (context, state) => const HomeScreen()),
          GoRoute(
            path: '/modules',
            builder: (context, state) => const ModulesHubScreen(),
          ),
          GoRoute(
            path: '/absences',
            builder: (context, state) => const AbsenceListScreen(),
          ),
          GoRoute(
            path: '/salary-advances',
            builder: (context, state) => const SalaryAdvanceListScreen(),
          ),
          GoRoute(
            path: '/payrolls',
            builder: (context, state) => const PayrollListScreen(),
          ),
          GoRoute(
            path: '/notifications',
            builder: (context, state) => const NotificationListScreen(),
          ),
          // #8754 [BOS-CHAT] — messagerie HUMAINE (BC-13 COMMS,
          // `/conversations/*`). Écran distinct de tout assistant IA : aucun
          // historique partagé, aucune action métier déclenchée par un message.
          GoRoute(
            path: '/chat',
            builder: (context, state) => const ConversationListScreen(),
          ),
          GoRoute(
            path: '/chat/:threadId',
            builder: (context, state) {
              final threadId = int.tryParse(
                state.pathParameters['threadId'] ?? '',
              );
              // Deep-link non numérique : écran vide plutôt qu'une exception,
              // même choix que `/cabinet/folder/:folderId` ci-dessus.
              if (threadId == null) {
                return const Scaffold(body: SizedBox.shrink());
              }

              return ConversationScreen(threadId: threadId);
            },
          ),
          GoRoute(
            path: '/evaluations',
            builder: (context, state) => const EvaluationListScreen(),
          ),
          GoRoute(
            path: '/attendance',
            builder: (context, state) => const AttendanceScreen(),
          ),
          GoRoute(
            path: '/history',
            builder: (context, state) => const HistoryScreen(),
          ),
          GoRoute(
            path: '/me/monthly',
            builder: (context, state) => const MonthlySummaryScreen(),
          ),
          GoRoute(
            path: '/cabinet',
            builder: (context, state) => const CabinetScreen(),
          ),
          GoRoute(
            path: '/cabinet/folder/:folderId',
            builder: (context, state) {
              final folderId = int.tryParse(
                state.pathParameters['folderId'] ?? '',
              );
              if (folderId == null) {
                // T121 : deep-link avec folderId non numérique → écran vide
                // plutôt qu'un crash int.parse.
                return const Scaffold(body: SizedBox.shrink());
              }
              final folderName = state.extra as String?;
              return CabinetScreen(folderId: folderId, folderName: folderName);
            },
          ),
          GoRoute(
            path: '/settings',
            builder: (context, state) => const SettingsScreen(),
          ),
          GoRoute(
            path: '/settings/2fa',
            builder: (context, state) => const TwoFactorSettingsScreen(),
          ),
          GoRoute(
            path: '/profile',
            builder: (context, state) => const ProfileScreen(),
          ),
          GoRoute(
            path: '/onboarding',
            builder: (context, state) => const OnboardingScreen(),
          ),
          GoRoute(
            path: '/attendance/geo',
            builder: (context, state) => const AttendanceGeoScreen(),
            routes: [
              // #3958 : sélecteur de mode de pointage déclaré dans GoRouter
              // (deep-links + état de navigation) au lieu d'un push
              // MaterialPageRoute hors table de routes.
              GoRoute(
                path: 'mode',
                builder: (context, state) => AttendanceModePickerScreen(
                  currentMode: state.extra is String
                      ? state.extra as String
                      : 'gps',
                ),
              ),
            ],
          ),
          // ── Verticales terrain migrées depuis Expo (#10469 suivi) ──────────
          // Entrée pilotée par le manifeste backend (`mobileExperience`,
          // modules `production` / `farm_os`, flags tenant) : la carte n'est
          // cliquable que si le flag est actif.
          GoRoute(
            path: '/production',
            builder: (context, state) => const ProductionScreen(),
          ),
          GoRoute(
            path: '/farm',
            builder: (context, state) => const FarmDashboardScreen(),
          ),
        ],
      ),
    ],
  );
});

class LeopardoApp extends ConsumerWidget {
  const LeopardoApp({super.key});

  Locale _resolveLocale(String rawLocale) {
    final normalized = rawLocale.trim().replaceAll('_', '-');
    final parts = normalized
        .split('-')
        .where((part) => part.isNotEmpty)
        .toList();

    if (parts.isEmpty) {
      return const Locale('fr');
    }

    final languageCode = parts.first.toLowerCase();
    final countryCode = parts.length > 1 ? parts[1].toUpperCase() : null;

    if (!const {'fr', 'ar', 'tr', 'en'}.contains(languageCode)) {
      return const Locale('fr');
    }

    return countryCode == null || countryCode.isEmpty
        ? Locale(languageCode)
        : Locale(languageCode, countryCode);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.listen<AuthState>(authProvider, (previous, next) {
      final previousEmployeeId = previous?.employee?.id;
      final currentEmployeeId = next.employee?.id;

      if (currentEmployeeId != null &&
          currentEmployeeId != previousEmployeeId) {
        unawaited(
          ref
              .read(pushNotificationServiceProvider)
              .initialize(apiClient: ref.read(apiClientProvider)),
        );
        // Replay any check-in/check-out saved offline while unauthenticated
        // or disconnected (issue #1290): without this the offline_punches
        // Hive box is never drained.
        unawaited(ref.read(offlineSyncServiceProvider).init());
      }
    });

    // Edge/Cloud/Offline mode detection (issue #1287): without this,
    // `leopardo_core/lib/offline/*` (SyncService, EdgeDatabase,
    // AttendanceOfflineService) stays fully dead code and the app can never
    // detect or use a locally-paired Edge node. `syncServiceProvider`
    // itself calls `SyncService.start()` exactly once, the first time it is
    // read (see core_providers.dart) — watching it here just keeps it alive
    // for the app's lifetime and exposes it to the status banner below.
    final syncService = ref.watch(syncServiceProvider);

    final router = ref.watch(routerProvider);
    final authState = ref.watch(authProvider);
    final preferences = ref.watch(appPreferencesProvider);
    final deviceLanguage = PlatformDispatcher.instance.locale
        .toLanguageTag()
        .toLowerCase();
    final languageCode =
        authState.employee?.language ??
        (preferences.preferredLanguage.isNotEmpty
            ? preferences.preferredLanguage
            : deviceLanguage);
    final isRtl = authState.employee?.isRtl ?? preferences.isRtl;
    final locale = _resolveLocale(languageCode);
    final branding = ref.watch(
      tenantBrandingProvider.select(
        (value) => value.maybeWhen(data: (data) => data, orElse: () => null),
      ),
    );

    return MaterialApp.router(
      title: branding?.displayName ?? 'Leopardo RH',
      theme: TenantTheme.apply(AppTheme.lightTheme, branding),
      darkTheme: TenantTheme.apply(AppTheme.darkTheme, branding),
      // Issue #5624 — thème dynamique depuis le réglage in-app.
      themeMode: ref.watch(themeModeProvider),
      routerConfig: router,
      debugShowCheckedModeBanner: false,
      locale: locale,
      supportedLocales: const [
        Locale('fr'),
        Locale('fr', 'FR'),
        Locale('fr', 'BE'),
        Locale('fr', 'CA'),
        Locale('ar'),
        Locale('ar', 'SA'),
        Locale('ar', 'MA'),
        Locale('tr'),
        Locale('tr', 'TR'),
        Locale('en'),
        Locale('en', 'US'),
        Locale('en', 'GB'),
      ],
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      builder: (context, child) {
        return Directionality(
          textDirection: isRtl ? TextDirection.rtl : TextDirection.ltr,
          child: OfflineWrapper(
            syncService: syncService,
            child: child ?? const SizedBox.shrink(),
          ),
        );
      },
      localeResolutionCallback: (requestedLocale, supportedLocales) {
        if (requestedLocale == null) {
          return const Locale('fr');
        }

        final normalized = _resolveLocale(
          requestedLocale.countryCode == null
              ? requestedLocale.languageCode
              : '${requestedLocale.languageCode}-${requestedLocale.countryCode}',
        );

        for (final supported in supportedLocales) {
          if (supported.languageCode == normalized.languageCode &&
              (supported.countryCode == null ||
                  supported.countryCode == normalized.countryCode)) {
            return supported;
          }
        }

        for (final supported in supportedLocales) {
          if (supported.languageCode == normalized.languageCode) {
            return supported;
          }
        }

        return const Locale('fr');
      },
    );
  }
}
