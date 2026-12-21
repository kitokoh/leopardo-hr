import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:verinox_admin/core/admin_state.dart';
import 'package:verinox_admin/features/auth/admin_login_screen.dart';
import 'package:verinox_admin/features/overview/admin_overview_screen.dart';
import 'package:verinox_admin/features/profile/admin_profile_screen.dart';
import 'package:verinox_admin/features/support/admin_support_screen.dart';

class VerinoxAdminApp extends ConsumerWidget {
  const VerinoxAdminApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => MaterialApp(
    title: 'Verinox Operasyon',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.verinoxOperationsPrimary,
      ),
      scaffoldBackgroundColor: AppColors.verinoxOperationsBackground,
      useMaterial3: true,
      inputDecorationTheme: const InputDecorationTheme(
        border: OutlineInputBorder(),
        filled: true,
        fillColor: Colors.white,
      ),
    ),
    home: const AdminShell(),
  );
}

class AdminShell extends ConsumerStatefulWidget {
  const AdminShell({super.key});
  @override
  ConsumerState<AdminShell> createState() => _AdminShellState();
}

class _AdminShellState extends ConsumerState<AdminShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(adminAuthProvider);
    if (auth.loading && auth.user == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (!auth.signedIn) return const AdminLoginScreen();
    final pages = [
      const AdminOverviewScreen(),
      const AdminSupportScreen(),
      const AdminProfileScreen(),
    ];
    return Scaffold(
      body: SafeArea(child: pages[_tab]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (value) => setState(() => _tab = value),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            label: 'Genel Bakış',
          ),
          NavigationDestination(
            icon: Icon(Icons.support_agent),
            label: 'Destek',
          ),
          NavigationDestination(
            icon: Icon(Icons.admin_panel_settings_outlined),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
