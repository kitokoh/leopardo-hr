import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_hr/features/organigramme/data/organigramme_repository.dart';
import 'package:leopardo_hr/features/organigramme/screens/organigramme_screen.dart';

import '../helpers/mobile_test_harness.dart';

/// #10453 — OrganigrammeScreen n'avait aucun test dedie. Le vrai risque est
/// `_OrgTreeWidget`, un StatefulWidget RECURSIF dont l'etat `_expanded` est
/// local a chaque noeud : rien ne verifiait qu'un parent replie masque bien
/// ses enfants, ni que le repli d'un noeud n'entraine pas celui des autres.
OrgNode node(
  int id,
  String name, {
  List<OrgNode> children = const [],
  String? position,
}) {
  return OrgNode(id: id, name: name, position: position, children: children);
}

void main() {
  group('OrganigrammeScreen — etats', () {
    testWidgets('loading : affiche un indicateur de progression', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith(
            (ref) => Completer<List<OrgNode>>().future,
          ),
        ],
      );

      expect(find.byType(CircularProgressIndicator), findsOneWidget);
    });

    testWidgets('data vide : affiche EmptyState', (tester) async {
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async => <OrgNode>[]),
        ],
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
    });

    testWidgets('error : etat traduit + bouton de reprise (#10451)', (
      tester,
    ) async {
      var attempts = 0;
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async {
            attempts++;
            throw Exception('timeout 10s');
          }),
        ],
      );
      await tester.pumpAndSettle();

      expect(find.text('Une erreur est survenue'), findsOneWidget);
      expect(find.textContaining('timeout 10s'), findsNothing);
      expect(find.text('Réessayer'), findsOneWidget);

      final before = attempts;
      await tester.tap(find.text('Réessayer'));
      await tester.pumpAndSettle();
      expect(attempts, greaterThan(before));
    });
  });

  group('OrganigrammeScreen — arbre recursif', () {
    testWidgets('affiche la racine et les enfants developpes par defaut', (
      tester,
    ) async {
      final tree = node(
        1,
        'Direction',
        position: 'Directeur',
        children: [
          node(2, 'Samia RH', position: 'Responsable RH'),
          node(3, 'Karim Compta'),
        ],
      );

      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async => [tree])
        ],
      );
      await tester.pumpAndSettle();

      expect(find.text('Direction'), findsOneWidget);
      expect(find.text('Samia RH'), findsOneWidget);
      expect(find.text('Karim Compta'), findsOneWidget);
    });

    testWidgets('replier un parent masque ses enfants, le deplier les remet', (
      tester,
    ) async {
      final tree = node(
        1,
        'Direction',
        children: [node(2, 'Samia RH'), node(3, 'Karim Compta')],
      );

      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async => [tree])
        ],
      );
      await tester.pumpAndSettle();

      expect(find.text('Samia RH'), findsOneWidget);

      // #10453 : on vise l'icone elle-meme. `bySemanticsLabel` dependait du
      // noeud de semantique fusionne par le `GestureDetector` parent, qui ne
      // l'expose pas de facon stable en test ; l'icone, elle, est unique.
      await tester.tap(find.byIcon(Icons.expand_less));
      await tester.pumpAndSettle();

      expect(find.text('Samia RH'), findsNothing);
      expect(find.text('Karim Compta'), findsNothing);
      // Le parent reste visible : c'est bien un repli, pas une suppression.
      expect(find.text('Direction'), findsOneWidget);

      await tester.tap(find.byIcon(Icons.expand_more));
      await tester.pumpAndSettle();

      expect(find.text('Samia RH'), findsOneWidget);
      expect(find.text('Karim Compta'), findsOneWidget);
    });

    testWidgets('replier une sous-branche ne replie pas la racine', (
      tester,
    ) async {
      final tree = node(
        1,
        'Direction',
        children: [
          node(2, 'Samia RH', children: [node(4, 'Yacine Stagiaire')]),
          node(3, 'Karim Compta'),
        ],
      );

      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async => [tree])
        ],
      );
      await tester.pumpAndSettle();

      expect(find.text('Yacine Stagiaire'), findsOneWidget);
      expect(find.text('Karim Compta'), findsOneWidget);

      // Deux noeuds sont developpables ici (1 et 2) : `first` vise la racine.
      // On vise la sous-branche en repliant le DERNIER declencheur visible.
      final collapseTargets = find.byIcon(Icons.expand_less);
      await tester.tap(collapseTargets.last);
      await tester.pumpAndSettle();

      expect(find.text('Yacine Stagiaire'), findsNothing);
      // La racine est restee ouverte : son second enfant est toujours la.
      expect(find.text('Karim Compta'), findsOneWidget);
      expect(find.text('Samia RH'), findsOneWidget);
    });
  });

  group('OrgNode.fromJson — nom manquant', () {
    test('compose le nom depuis first_name / last_name quand name est absent',
        () {
      final n = OrgNode.fromJson({
        'id': 1,
        'first_name': 'Samia',
        'last_name': 'Benali',
      });
      expect(n.name, 'Samia Benali');
    });

    test('name vide ou blanc : repli sur first_name / last_name (#10453)', () {
      final n = OrgNode.fromJson({
        'id': 1,
        'name': '   ',
        'first_name': 'Karim',
        'last_name': 'Haddad',
      });
      // Avant le correctif, `name` restait '   ' puis s'affichait '?' dans
      // l'avatar alors qu'un nom etait disponible.
      expect(n.name, 'Karim Haddad');
    });

    test('name present : il gagne sur first_name / last_name, rogne', () {
      final n = OrgNode.fromJson({
        'id': 1,
        'name': '  Direction Generale  ',
        'first_name': 'Ignore',
        'last_name': 'Ignore',
      });
      expect(n.name, 'Direction Generale');
    });

    test('aucun nom du tout : chaine vide (l\'UI affiche ?)', () {
      final n = OrgNode.fromJson({'id': 1});
      expect(n.name, '');
    });

    test('children recursifs sont construits', () {
      final n = OrgNode.fromJson({
        'id': 1,
        'name': 'Direction',
        'children': [
          {'id': 2, 'name': 'Samia'},
          {
            'id': 3,
            'name': 'Karim',
            'children': [
              {'id': 4, 'name': 'Yacine'},
            ],
          },
        ],
      });
      expect(n.children.length, 2);
      expect(n.children[1].children.single.name, 'Yacine');
    });
  });
}
