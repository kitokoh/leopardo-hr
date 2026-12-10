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
import 'package:leopardo_manager/core/providers/core_providers.dart';
import 'package:leopardo_core/core/theme/app_theme.dart';
import 'package:leopardo_core/core/providers/theme_mode_provider.dart';
import 'package:leopardo_core/features/auth/providers/auth_provider.dart';
import 'package:leopardo_core/features/auth/screens/access_denied_screen.dart';
import 'package:leopardo_core/features/auth/screens/login_screen.dart';
import 'package:leopardo_core/features/auth/screens/register_screen.dart';
import 'package:leopardo_core/features/auth/screens/welcome_screen.dart';
import 'package:leopardo_core/features/auth/screens/two_factor_challenge_screen.dart';
import 'package:leopardo_core/features/attendance/screens/attendance_screen.dart';
import 'package:leopardo_core/features/attendance/screens/history_screen.dart';
import 'package:leopardo_core/features/attendance/screens/monthly_summary_screen.dart';
import 'package:leopardo_core/features/home/screens/home_screen.dart';
import 'package:leopardo_core/features/home/screens/modules_hub_screen.dart';
import 'package:leopardo_core/features/absences/screens/absence_list_screen.dart';
import 'package:leopardo_core/features/salary_advances/screens/salary_advance_list_screen.dart';
import 'package:leopardo_manager/features/payrolls/screens/payroll_list_screen.dart';
import 'package:leopardo_core/features/notifications/screens/notification_list_screen.dart';
import 'package:leopardo_core/features/chat/screens/conversation_list_screen.dart';
import 'package:leopardo_core/features/chat/screens/conversation_screen.dart';
import 'package:leopardo_core/features/evaluations/screens/evaluation_list_screen.dart';
import 'package:leopardo_core/features/cabinet/screens/cabinet_screen.dart';
import 'package:leopardo_core/features/settings/screens/settings_screen.dart';
import 'package:leopardo_core/features/settings/screens/two_factor_settings_screen.dart';
import 'package:leopardo_core/features/team/screens/team_screen.dart';
import 'package:leopardo_core/features/tasks/screens/task_list_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/user_register_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/user_login_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/user_home_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/company_request_screen.dart';
// #5540
import 'package:leopardo_core/features/user_auth/screens/personal_status_screen.dart';
import 'package:leopardo_core/features/user_auth/screens/company_integration_request_screen.dart';
import 'package:leopardo_manager/features/crm/screens/crm_hub_screen.dart';
import 'package:leopardo_manager/features/crm/screens/crm_accounts_screen.dart';
import 'package:leopardo_manager/features/crm/screens/crm_account_detail_screen.dart';
import 'package:leopardo_manager/features/crm/screens/crm_leads_screen.dart';
import 'package:leopardo_manager/features/crm/screens/crm_opportunities_screen.dart';
import 'package:leopardo_manager/features/ai_chat/screens/ai_chat_screen.dart';
import 'package:leopardo_manager/features/fuel_station/screens/fuel_pumpist_screen.dart';
import 'package:leopardo_manager/features/vehicle_position/screens/vehicle_map_screen.dart';
import 'package:leopardo_manager/features/approvals/screens/approval_screen.dart';
import 'package:leopardo_manager/features/restaurant/screens/restaurant_hub_screen.dart';
import 'package:leopardo_manager/features/restaurant/screens/restaurant_server_screen.dart';
import 'package:leopardo_manager/features/restaurant/screens/restaurant_rider_screen.dart';
import 'package:leopardo_manager/features/restaurant/screens/restaurant_manager_screen.dart';
import 'package:leopardo_manager/features/restaurant/screens/restaurant_stock_screen.dart';
import 'package:leopardo_core/features/manager/screens/manager_attendance_monitoring_screen.dart';
import 'package:leopardo_core/features/company_branding/screens/company_branding_screen.dart';
import 'package:leopardo_core/features/company_branding/providers/tenant_branding_provider.dart';
import 'package:leopardo_core/features/schedules/screens/schedule_list_screen.dart';
import 'package:leopardo_core/features/attendance_geo/screens/attendance_geo_dashboard_screen.dart';
import 'package:leopardo_core/features/attendance_geo/screens/pending_sessions_screen.dart';
// #10469 (suivi) — écrans Production (BC-42) et Farm OS migrés depuis Expo :
// ils vivaient dans `leopardo_core` mais n'étaient branchés dans AUCUN routeur
// (code mort). Le manifeste mobile les sert désormais (MobileExperienceService)
// et ces routes les rendent atteignables — sans quoi la suppression d'Expo
// retirait le seul accès mobile à ces deux verticales.
import 'package:leopardo_core/features/production/screens/production_screen.dart';
import 'package:leopardo_core/features/farm/screens/farm_dashboard_screen.dart';

import 'package:leopardo_core/l10n/l10n.dart';

import 'package:leopardo_manager/features/home/screens/manager_main_shell.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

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
    // quand une navigation ne matche aucune route (ex. Cabinet avant fix).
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

      // #5627 — Challenge 2FA en attente.
      if (hasMfaChallenge && location != '/2fa-challenge') {
        return '/2fa-challenge';
      }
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
        '/user-personal-status', // #5540
        '/user-company-integration', // #5540
        '/access-denied',
        '/2fa-challenge',
      };
      final onPublic = publicRoutes.contains(location);
      final isAuthorized =
          isAuth && (authState.employee!.isManager || authState.employee!.isHr);

      if (!isAuth && !hasMfaChallenge && !onPublic) return '/welcome';
      if (isAuth && !isAuthorized) {
        // T116 : plus de boucle /welcome ↔ / — écran « accès refusé » explicite
        // pour un utilisateur connecté sans le rôle de cette app.
        return location == '/access-denied' ? null : '/access-denied';
      }
      if (isAuth && onPublic) return '/';

      return null;
    },
    routes: [
      // --- Public routes (no bottom nav) ---
      GoRoute(
        path: '/welcome',
        builder: (context, state) => const WelcomeScreen(),
      ),
      GoRoute(
        path: '/access-denied',
        builder: (context, state) => const AccessDeniedScreen(),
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
      // #5540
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
        builder: (context, state, child) => ManagerMainShell(child: child),
        routes: [
          GoRoute(path: '/', builder: (context, state) => const HomeScreen()),
          // Issue #3205 — routes modules/quick actions restaurées : le manifeste
          // MobileExperienceService les sert toujours et l'UI les pousse
          // (context.push sur module.route / action.route). La PR #3117 les
          // avait retirées par erreur (régression #2212 — garde CI rouge).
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
          // #8754 [BOS-CHAT] — messagerie HUMAINE (BC-13 COMMS). Le manager
          // utilise le MÊME module que l'employé (`leopardo_core`) : un seul
          // client, aucune duplication. L'autorisation reste serveur (404 pour
          // un non-participant).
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
              if (threadId == null) {
                return const Scaffold(body: SizedBox.shrink());
              }

              return ConversationScreen(threadId: threadId);
            },
          ),
          GoRoute(
            path: '/crm',
            builder: (context, state) => const CrmHubScreen(),
          ),
          GoRoute(
            path: '/crm/accounts',
            builder: (context, state) => const CrmAccountsScreen(),
          ),
          GoRoute(
            path: '/crm/accounts/:id',
            builder: (context, state) => CrmAccountDetailScreen(
              accountId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
            ),
          ),
          GoRoute(
            path: '/crm/leads',
            builder: (context, state) => const CrmLeadsScreen(),
          ),
          GoRoute(
            path: '/crm/opportunities',
            builder: (context, state) => const CrmOpportunitiesScreen(),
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
            path: '/team',
            builder: (context, state) => const TeamScreen(),
          ),
          GoRoute(
            path: '/tasks',
            builder: (context, state) => const TaskListScreen(),
          ),
          GoRoute(
            path: '/cabinet',
            builder: (context, state) => const CabinetScreen(),
          ),
          // Issue #2748 — l'écran Cabinet pousse /cabinet/folder/{id}
          // (même convention que employee/HR) : la route 3 segments
          // manquait ici → GoError au tap sur un dossier.
          // T121/#3004 : garde int.tryParse — deep-link non numérique → écran
          // vide plutôt qu'un crash FormatException (route déclarée UNE fois).
          GoRoute(
            path: '/cabinet/folder/:folderId',
            builder: (context, state) {
              final folderId = int.tryParse(
                state.pathParameters['folderId'] ?? '',
              );
              if (folderId == null) {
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
            path: '/ai-chat',
            builder: (context, state) => const AiChatScreen(),
          ),
          GoRoute(
            path: '/vehicle-map',
            builder: (context, state) => const VehicleMapScreen(),
          ),
          GoRoute(
            path: '/fuel-pumpist',
            builder: (context, state) => const FuelPumpistScreen(),
          ),
          GoRoute(
            path: '/approvals',
            builder: (context, state) => const ApprovalScreen(),
          ),
          // RESTO-028 (#6155/#6406) — surfaces mobiles RestaurantManager
          // (serveur / livreur / gérant). Entrée pilotée par le backend
          // `mobileExperience` (quick action) comme /ai-chat et /vehicle-map.
          GoRoute(
            path: '/restaurant',
            builder: (context, state) => const RestaurantHubScreen(),
          ),
          GoRoute(
            path: '/restaurant/server',
            builder: (context, state) => const RestaurantServerScreen(),
          ),
          GoRoute(
            path: '/restaurant/rider',
            builder: (context, state) => const RestaurantRiderScreen(),
          ),
          GoRoute(
            path: '/restaurant/manager',
            builder: (context, state) => const RestaurantManagerScreen(),
          ),
          // #9273 — écran de stock du gérant : niveaux, mouvements, réception
          // et ajustement. Le mobile reste une OPTION : toutes ces opérations
          // existent aussi en web (docs/mobile/STOCK_MOBILE.md).
          GoRoute(
            path: '/restaurant/stock',
            builder: (context, state) => const RestaurantStockScreen(),
          ),

          GoRoute(
            path: '/schedules',
            builder: (context, state) => const ScheduleListScreen(),
          ),
          GoRoute(
            path: '/company/branding',
            builder: (context, state) => const CompanyBrandingScreen(),
          ),
          GoRoute(
            path: '/manager/attendance',
            builder: (context, state) =>
                const ManagerAttendanceMonitoringScreen(),
          ),
          GoRoute(
            path: '/manager/anomalies',
            builder: (context, state) => const ManagerAnomaliesScreen(),
          ),
          GoRoute(
            path: '/manager/corrections',
            builder: (context, state) => const ManagerCorrectionsScreen(),
          ),
          // ── Smart Attendance ──────────────────────────────────────────
          GoRoute(
            path: '/attendance/geo',
            builder: (context, state) => const AttendanceGeoDashboardScreen(),
          ),
          GoRoute(
            path: '/attendance/geo/pending',
            builder: (context, state) => const PendingGeoSessionsScreen(),
          ),
          // ── Verticales terrain migrées depuis Expo (#10469 suivi) ────────────
          // Production (BC-42) — le producteur terrain agit sur ses ordres.
          // Entrée pilotée par le manifeste backend (`mobileExperience`,
          // module `production`, flag tenant `production`) comme /ai-chat ou
          // /vehicle-map : la carte n'est cliquable que si le flag est actif.
          GoRoute(
            path: '/production',
            builder: (context, state) => const ProductionScreen(),
          ),
          // Farm OS — tableau de bord de l'exploitation (élevage, opérations,
          // parcelles). Même mécanique : module `farm_os`, flag `farm_os`.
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
        // Replay any check-in/check-out saved offline while disconnected
        // (issue #1289): without this the offline_punches Hive box is
        // never drained.
        unawaited(ref.read(offlineSyncServiceProvider).init());
      }
    });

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
          child: child ?? const SizedBox.shrink(),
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
