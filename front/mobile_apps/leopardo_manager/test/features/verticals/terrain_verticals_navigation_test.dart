import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_manager/app.dart';
import 'package:leopardo_core/features/production/screens/production_screen.dart';
import 'package:leopardo_core/features/farm/screens/farm_dashboard_screen.dart';

import '../../helpers/mobile_test_harness.dart';

/// #10469 (suivi) — les écrans Flutter `ProductionScreen` (BC-42) et
/// `FarmDashboardScreen` (Farm OS) ont été migrés depuis Expo vers
/// `leopardo_core`, mais AUCUN routeur ne les servait : la suppression d'Expo
/// avait donc retiré le seul accès mobile à ces deux verticales en laissant du
/// code mort à la place.
///
/// Ce test verrouille le correctif : les routes `/production` et `/farm`
/// existent dans le routeur de `leopardo_manager` et mènent bien aux écrans.
/// Sans lui, une régression pourrait débrancher ces routes sans que rien ne
/// le signale (le garde `check-mobile-manifest-routes.sh` couvre l'alignement
/// manifeste ↔ routeur, ce test couvre la navigation réelle).
void main() {
  GoRouterAccess goRouter(WidgetTester tester) {
    final container = ProviderScope.containerOf(
      tester.element(find.byType(LeopardoApp)),
    );
    return GoRouterAccess(container.read(routerProvider));
  }

  testWidgets('manager authentifié atteint l\'écran Production', (
    tester,
  ) async {
    await tester.pumpWidget(
      appRouterHarness(
        overrides: [
          authOverride(testEmployee(role: 'manager', managerRole: 'principal')),
        ],
      ),
    );
    await tester.pumpAndSettle();

    goRouter(tester).go('/production');
    await tester.pumpAndSettle();

    // L'écran s'affiche (la donnée dépend de l'API ; l'état loading/erreur est
    // géré par l'écran lui-même — ici on vérifie la NAVIGATION).
    expect(find.byType(ProductionScreen), findsOneWidget);
  });

  testWidgets('manager authentifié atteint le tableau de bord Farm OS', (
    tester,
  ) async {
    await tester.pumpWidget(
      appRouterHarness(
        overrides: [
          authOverride(testEmployee(role: 'manager', managerRole: 'principal')),
        ],
      ),
    );
    await tester.pumpAndSettle();

    goRouter(tester).go('/farm');
    await tester.pumpAndSettle();

    expect(find.byType(FarmDashboardScreen), findsOneWidget);
  });

  testWidgets('route terrain inconnue → errorBuilder (pas de crash)', (
    tester,
  ) async {
    await tester.pumpWidget(
      appRouterHarness(
        overrides: [
          authOverride(testEmployee(role: 'manager', managerRole: 'principal')),
        ],
      ),
    );
    await tester.pumpAndSettle();

    goRouter(tester).go('/production/inexistante');
    await tester.pumpAndSettle();

    // Pas de crash : l'errorBuilder du routeur affiche la page de secours.
    expect(find.byType(ProductionScreen), findsNothing);
  });
}

class GoRouterAccess {
  GoRouterAccess(this.router);

  final GoRouter router;

  void go(String location) => router.go(location);
}
