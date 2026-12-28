import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:verinox_customer/core/customer_state.dart';
import 'package:verinox_customer/features/auth/customer_login_screen.dart';
import 'package:verinox_customer/features/home/customer_home_screen.dart';
import 'package:verinox_customer/features/notifications/customer_notifications_screen.dart';
import 'package:verinox_customer/features/profile/customer_profile_screen.dart';
import 'package:verinox_customer/features/support/customer_support_screen.dart';

class VerinoxCustomerApp extends ConsumerWidget {
  const VerinoxCustomerApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) => MaterialApp(
    // Discard pushed routes and dialogs when the signed-in user changes.
    key: ObjectKey(ref.watch(customerAuthProvider.select((auth) => auth.user))),
    title: 'Verinox',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.verinoxCustomerPrimary,
      ),
      scaffoldBackgroundColor: AppColors.verinoxCustomerBackground,
      useMaterial3: true,
      inputDecorationTheme: const InputDecorationTheme(
        border: OutlineInputBorder(),
        filled: true,
        fillColor: Colors.white,
      ),
    ),
    home: const CustomerShell(),
  );
}

class CustomerShell extends ConsumerStatefulWidget {
  const CustomerShell({super.key});

  @override
  ConsumerState<CustomerShell> createState() => _CustomerShellState();
}

class _CustomerShellState extends ConsumerState<CustomerShell> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(customerAuthProvider);
    if (auth.loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (!auth.signedIn) return const CustomerLoginScreen();

    final pages = [
      const CustomerHomeScreen(),
      const CustomerSupportScreen(),
      const CustomerNotificationsScreen(),
      const CustomerProfileScreen(),
    ];
    return Scaffold(
      body: SafeArea(child: pages[_tab]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (value) => setState(() => _tab = value),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.grid_view_rounded),
            label: 'Hesaplar',
          ),
          NavigationDestination(
            icon: Icon(Icons.support_agent),
            label: 'Destek',
          ),
          NavigationDestination(
            icon: Icon(Icons.notifications_outlined),
            label: 'Bildirimler',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
