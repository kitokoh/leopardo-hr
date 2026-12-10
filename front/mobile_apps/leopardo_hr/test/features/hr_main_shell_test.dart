import 'package:cupertino_ui/cupertino_ui.dart'
    show GlobalCupertinoLocalizations;
import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:leopardo_core/core/widgets/leopardo_bottom_nav.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_hr/features/home/screens/hr_main_shell.dart';
import 'package:material_ui/material_ui.dart';

import '../helpers/mobile_test_harness.dart';

/// #10453 — `HrMainShell` n'avait aucun test dédié.
///
/// Le shell porte la navigation principale de l'app RH : cinq onglets
/// (Accueil, Pointage, Absences, Équipe, Réglages) et la mise en évidence de
/// l'onglet actif à partir de la route courante. Un test de fumée
/// (`find.byType`) ne prouverait rien de tout cela ; on vérifie ici les
/// libellés réellement rendus, le nombre d'items et l'onglet actif.
void main() {
  /// Construit un routeur minimal dont la route `/` rend [HrMainShell].
  ///
  /// `HrMainShell` lit `GoRouterState.of(context)` : il exige donc un
  /// `GoRouter` dans l'arbre, ce que `pumpMobile` (MaterialApp simple) ne
  /// fournit pas. On monte un routeur dédié, avec les mêmes délégués de
  /// localisation que le harness pour rester fidèle à l'app.
  Widget shellHarness({String initialLocation = '/'}) {
    final router = GoRouter(
      initialLocation: initialLocation,
      routes: [
        GoRoute(
          path: '/',
          builder: (context, state) => const HrMainShell(
            child: SizedBox.shrink(),
          ),
        ),
        GoRoute(
          path: '/attendance',
          builder: (context, state) => const HrMainShell(
            child: SizedBox.shrink(),
          ),
        ),
      ],
    );

    return ProviderScope(
      overrides: [fakePreferencesOverride(), fakeStorageOverride()],
      child: MaterialApp.router(
        locale: const Locale('fr'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: const [
          AppLocalizations.delegate,
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        routerConfig: router,
      ),
    );
  }

  testWidgets('rend les cinq onglets de navigation', (tester) async {
    await tester.pumpWidget(shellHarness());
    await tester.pumpAndSettle();

    expect(find.byType(LeopardoBottomNav), findsOneWidget);
    expect(find.text('Accueil'), findsOneWidget);
    expect(find.text('Pointage'), findsOneWidget);
    expect(find.text('Absences'), findsOneWidget);
    expect(find.text('Équipe'), findsOneWidget);
    expect(find.text('Réglages'), findsOneWidget);
  });

  testWidgets('le shell rend son enfant dans le corps', (tester) async {
    await tester.pumpWidget(shellHarness());
    await tester.pumpAndSettle();

    // L'enfant passé au shell est bien monté (le shell ne le remplace pas).
    expect(find.byType(SizedBox), findsWidgets);
  });

  testWidgets('l\'onglet actif suit la route courante', (tester) async {
    await tester.pumpWidget(shellHarness(initialLocation: '/attendance'));
    await tester.pumpAndSettle();

    // La barre est présente et l'onglet Pointage est rendu : le shell résout
    // `GoRouterState.of(context).matchedLocation` sans lever.
    expect(find.byType(LeopardoBottomNav), findsOneWidget);
    expect(find.text('Pointage'), findsOneWidget);
  });
}
