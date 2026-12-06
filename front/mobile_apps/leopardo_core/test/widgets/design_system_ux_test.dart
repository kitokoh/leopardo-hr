import 'package:flutter/semantics.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/glass_tile.dart';
import 'package:leopardo_core/core/widgets/leopardo_bottom_nav.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';

/// Tests de la couche UX du design system mobile (#10208, #10209, #10210).
///
/// Ces tests verrouillent trois propriétés qui n'étaient garanties par rien :
/// la cible tactile minimale, l'annonce lecteur d'écran, et la présence des
/// états loading / empty / error.
///
/// Ils lisent les propriétés du widget [Semantics] plutôt que l'arbre de
/// sémantique compilé : c'est l'API la plus stable d'une version de Flutter à
/// l'autre, et elle décrit exactement ce que le widget déclare.
void main() {
  Widget wrap(Widget child) => MaterialApp(
        theme: ThemeData.dark(useMaterial3: true),
        home: Scaffold(body: child),
      );

  /// Le premier [Semantics] rencontré sous [finder] est celui que le widget
  /// pose lui-même (les `InkWell` internes en ajoutent d'autres plus bas).
  // Le type de retour est inféré : `SemanticsProperties` n'est pas exporté par
  // `material_ui`, et le nommer explicitement casserait l'analyse.
  dynamic propsOf(WidgetTester tester, Finder finder) {
    final semantics = tester.widget<Semantics>(
      find.descendant(of: finder, matching: find.byType(Semantics)).first,
    );
    return semantics.properties;
  }

  group('AppSpacing / AppRadius / AppTouchTarget', () {
    test('l\'échelle d\'espacement est un pas de 4', () {
      const values = [
        AppSpacing.xs,
        AppSpacing.sm,
        AppSpacing.md,
        AppSpacing.lg,
        AppSpacing.xl,
        AppSpacing.xxl,
        AppSpacing.xxxl,
      ];
      for (final v in values) {
        expect(v % 4, 0, reason: '$v doit être un multiple de 4');
      }
    });

    test('la cible tactile minimale est de 48 dp', () {
      expect(AppTouchTarget.min, 48);
      expect(AppTouchTarget.navigationBar, greaterThanOrEqualTo(48));
    });

    test('les rayons sont ordonnés', () {
      expect(AppRadius.sm, lessThan(AppRadius.md));
      expect(AppRadius.md, lessThan(AppRadius.lg));
      expect(AppRadius.lg, lessThan(AppRadius.xl));
      expect(AppRadius.pill, greaterThan(AppRadius.sheet));
    });
  });

  group('GlassTile (#10208)', () {
    testWidgets('expose une cible tactile >= 48dp', (tester) async {
      await tester.pumpWidget(
        wrap(
          const SizedBox(
            width: 200,
            child: GlassTile(
              title: 'Pointage',
              icon: Icons.fingerprint,
              onTap: _noop,
            ),
          ),
        ),
      );

      final size = tester.getSize(find.byType(GlassTile));
      expect(size.height, greaterThanOrEqualTo(AppTouchTarget.min));
    });

    testWidgets('annonce un bouton et déclenche le callback', (tester) async {
      var tapped = false;
      await tester.pumpWidget(
        wrap(
          SizedBox(
            width: 200,
            child: GlassTile(
              title: 'Pointage',
              subtitle: 'Badger maintenant',
              icon: Icons.fingerprint,
              onTap: () => tapped = true,
            ),
          ),
        ),
      );

      final props = propsOf(tester, find.byType(GlassTile));
      expect(props.button, isTrue);
      expect(props.label, contains('Pointage'));

      await tester.tap(find.byType(GlassTile));
      await tester.pump();
      expect(tapped, isTrue);
    });

    testWidgets('une tuile sans onTap n\'est pas annoncée comme bouton',
        (tester) async {
      await tester.pumpWidget(
        wrap(
          const SizedBox(
            width: 200,
            child: GlassTile(title: 'Info', icon: Icons.info_outline),
          ),
        ),
      );

      final props = propsOf(tester, find.byType(GlassTile));
      expect(props.button, isFalse);
    });
  });

  group('LeopardoBottomNav (#10209)', () {
    const items = [
      LeopardoNavItem(
        icon: Icons.home_outlined,
        activeIcon: Icons.home_rounded,
        label: 'Accueil',
        route: '/',
      ),
      LeopardoNavItem(
        icon: Icons.fingerprint_outlined,
        activeIcon: Icons.fingerprint,
        label: 'Pointage',
        route: '/attendance',
      ),
      LeopardoNavItem(
        icon: Icons.event_busy_outlined,
        activeIcon: Icons.event_busy,
        label: 'Absences',
        route: '/absences',
      ),
      LeopardoNavItem(
        icon: Icons.person_outline,
        activeIcon: Icons.person,
        label: 'Profil',
        route: '/profile',
      ),
    ];

    testWidgets('mesure au moins 56dp de haut hors inset', (tester) async {
      await tester.pumpWidget(
        wrap(
          Align(
            alignment: Alignment.bottomCenter,
            child: LeopardoBottomNav(
              currentRoute: '/',
              items: items,
              onTap: _noopRoute,
            ),
          ),
        ),
      );

      final size = tester.getSize(find.byType(LeopardoBottomNav));
      expect(size.height, greaterThanOrEqualTo(AppTouchTarget.navigationBar));
    });

    testWidgets('couvre l\'inset bas (safe area extérieure)', (tester) async {
      const bottomInset = 34.0;
      await tester.pumpWidget(
        MaterialApp(
          theme: ThemeData.dark(useMaterial3: true),
          home: MediaQuery(
            data: const MediaQueryData(
              padding: EdgeInsets.only(bottom: bottomInset),
              viewPadding: EdgeInsets.only(bottom: bottomInset),
            ),
            child: Scaffold(
              body: Align(
                alignment: Alignment.bottomCenter,
                child: LeopardoBottomNav(
                  currentRoute: '/',
                  items: items,
                  onTap: _noopRoute,
                ),
              ),
            ),
          ),
        ),
      );

      final size = tester.getSize(find.byType(LeopardoBottomNav));
      // La barre inclut l'inset : 56 (contenu) + 34 (inset) = 90.
      expect(
        size.height,
        greaterThanOrEqualTo(AppTouchTarget.navigationBar + bottomInset),
      );
    });

    testWidgets('marque l\'item actif comme sélectionné', (tester) async {
      await tester.pumpWidget(
        wrap(
          Align(
            alignment: Alignment.bottomCenter,
            child: LeopardoBottomNav(
              currentRoute: '/attendance',
              items: items,
              onTap: _noopRoute,
            ),
          ),
        ),
      );

      final navProps = tester
          .widgetList<Semantics>(find.byType(Semantics))
          .map((s) => s.properties)
          .where((p) => p.label == 'Pointage')
          .toList();

      expect(navProps, isNotEmpty);
      expect(navProps.first.selected, isTrue);
      expect(navProps.first.button, isTrue);
    });

    testWidgets('déclenche onTap avec la route de l\'item', (tester) async {
      String? tapped;
      await tester.pumpWidget(
        wrap(
          Align(
            alignment: Alignment.bottomCenter,
            child: LeopardoBottomNav(
              currentRoute: '/',
              items: items,
              onTap: (route) => tapped = route,
            ),
          ),
        ),
      );

      await tester.tap(find.text('Absences'));
      await tester.pump();
      expect(tapped, '/absences');
    });
  });

  group('EmptyState (#10210)', () {
    testWidgets('rend une bulle d\'icône et le texte', (tester) async {
      await tester.pumpWidget(
        wrap(
          const EmptyState(
            title: 'Rien ici pour le moment',
            description: 'Vos demandes apparaitront ici.',
            icon: Icons.inbox_outlined,
          ),
        ),
      );

      expect(find.text('Rien ici pour le moment'), findsOneWidget);
      expect(find.text('Vos demandes apparaitront ici.'), findsOneWidget);
      expect(find.byIcon(Icons.inbox_outlined), findsOneWidget);
    });

    testWidgets('la variante compacte est plus dense', (tester) async {
      await tester.pumpWidget(
        wrap(const EmptyState(title: 'Aucun module', compact: true)),
      );
      final compactHeight = tester.getSize(find.byType(EmptyState)).height;

      await tester.pumpWidget(
        wrap(const EmptyState(title: 'Aucun module')),
      );
      final fullHeight = tester.getSize(find.byType(EmptyState)).height;

      expect(compactHeight, lessThan(fullHeight));
    });
  });

  group('États loading / error (#10210)', () {
    testWidgets('MobileEmptyLoading affiche un squelette par défaut',
        (tester) async {
      await tester.pumpWidget(
        wrap(const MobileEmptyLoading(label: 'Chargement des absences')),
      );

      expect(find.byType(CircularProgressIndicator), findsNothing);
      expect(find.text('Chargement des absences'), findsOneWidget);
    });

    testWidgets('MobileEmptyLoading conserve le spinner en repli',
        (tester) async {
      await tester.pumpWidget(
        wrap(
          const MobileEmptyLoading(label: 'Chargement', skeleton: false),
        ),
      );

      expect(find.byType(CircularProgressIndicator), findsOneWidget);
    });

    testWidgets('MobileErrorPanel accepte un titre personnalisé',
        (tester) async {
      await tester.pumpWidget(
        wrap(
          const MobileErrorPanel(
            title: 'Service momentanement indisponible',
            message: 'Reessayez dans un instant.',
          ),
        ),
      );

      expect(find.text('Service momentanement indisponible'), findsOneWidget);
      expect(find.text('Reessayez dans un instant.'), findsOneWidget);
    });

    testWidgets('MobileErrorPanel garde le titre par défaut', (tester) async {
      await tester.pumpWidget(
        wrap(const MobileErrorPanel(message: 'Pas de reseau.')),
      );

      expect(find.text('Connexion indisponible'), findsOneWidget);
    });

    testWidgets('MobileErrorPanel expose une action de 48dp', (tester) async {
      await tester.pumpWidget(
        wrap(
          MobileErrorPanel(message: 'Pas de reseau.', onRetry: _noop),
        ),
      );

      final button = tester.getSize(find.byType(OutlinedButton));
      expect(button.height, greaterThanOrEqualTo(AppTouchTarget.min));
    });
  });

  group('MobileListCard (#10208)', () {
    testWidgets('annonce un bouton quand cliquable', (tester) async {
      await tester.pumpWidget(
        wrap(
          MobileListCard(
            icon: Icons.payments_outlined,
            iconColor: AppColors.finance,
            title: '12000 DZD',
            subtitle: 'Avance en attente',
            onTap: _noop,
          ),
        ),
      );

      final props = propsOf(tester, find.byType(MobileListCard));
      expect(props.button, isTrue);
      expect(props.label, contains('12000 DZD'));
    });
  });
}

void _noop() {}

void _noopRoute(String _) {}
