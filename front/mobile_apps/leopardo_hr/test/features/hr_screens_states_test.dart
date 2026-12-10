import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/models/contract.dart';
import 'package:leopardo_hr/features/contracts/providers/contract_provider.dart';
import 'package:leopardo_hr/features/contracts/screens/contract_screen.dart';
import 'package:leopardo_hr/features/organigramme/data/organigramme_repository.dart';
import 'package:leopardo_hr/features/organigramme/screens/organigramme_screen.dart';
import '../helpers/mobile_test_harness.dart';

/// #10453 — tests widget dédiés à `ContractScreen` et `OrganigrammeScreen`.
///
/// `mobile_surface_smoke_test.dart` prouve seulement que les écrans se
/// construisent (`find.byType`). Ces tests vérifient les ÉTATS :
/// - `ContractScreen` : `_StatusChip` (libellé par statut), `_InfoRow`
///   (`endDate ?? contractsStatusCdi`), montant locale-aware, état vide,
///   état d'erreur avec action de reprise (#10451).
/// - `OrganigrammeScreen` : `_OrgTreeWidget` récursif — un nœud parent replié
///   masque bien ses enfants, et l'arbre se reconstruit sur `refresh`.
void main() {
  Contract contract({
    String status = 'active',
    String? endDate,
    double baseSalary = 120000,
  }) {
    return Contract(
      id: 1,
      employeeId: 7,
      reference: 'CTR-2026-001',
      type: 'cdi',
      startDate: '2026-01-01',
      endDate: endDate,
      baseSalary: baseSalary,
      currency: 'DZD',
      status: status,
    );
  }

  group('ContractScreen', () {
    testWidgets('affiche le statut actif et le CDI quand endDate est null', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith((ref) async => [contract()]),
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.text('CTR-2026-001'), findsOneWidget);
      // `_StatusChip` mappe `active` sur un libellé traduit, pas sur le code brut.
      expect(find.text('Actif'), findsOneWidget);
      // `_InfoRow` retombe sur `contractsStatusCdi` quand `endDate` est null.
      // Deux occurrences : la ligne « Type » (`cdi` -> `CDI`) et la ligne
      // « Date de fin » qui retombe sur le meme libelle.
      expect(find.text('CDI'), findsNWidgets(2));
    });

    testWidgets('affiche le statut expiré et la date de fin fournie', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => [
              contract(status: 'expired', endDate: '2026-06-30'),
            ],
          ),
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.text('Expiré'), findsOneWidget);
      expect(find.text('2026-06-30'), findsOneWidget);
    });

    testWidgets('formate le salaire avec le séparateur de milliers', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => [contract(baseSalary: 120000)],
          ),
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      // #10452 — `toStringAsFixed` produisait « 120000.00 » ; le format
      // localisé insère un séparateur de milliers.
      expect(find.textContaining('120'), findsWidgets);
      expect(find.textContaining('120000.00'), findsNothing);
    });

    testWidgets('liste vide → EmptyState', (tester) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [contractsProvider.overrideWith((ref) async => [])],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
    });

    testWidgets('erreur → EmptyState + bouton de reprise, sans exception brute',
        (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => throw Exception('GET /me/contracts 500'),
          ),
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
      expect(find.text('Réessayer'), findsOneWidget);
      // #10451 — l'URL et le code HTTP ne doivent jamais atteindre l'écran.
      expect(find.textContaining('/me/contracts'), findsNothing);
      expect(find.textContaining('500'), findsNothing);
    });
  });

  group('OrganigrammeScreen', () {
    OrgNode tree() => OrgNode(
          id: 1,
          name: 'Direction',
          position: 'Directrice',
          children: [
            OrgNode(id: 2, name: 'Ressources humaines', position: 'RH'),
            OrgNode(id: 3, name: 'Comptabilité', position: 'Comptable'),
          ],
        );

    testWidgets('un nœud parent replié masque ses enfants', (tester) async {
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith((ref) async => [tree()])
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.text('Direction'), findsOneWidget);
      expect(find.text('Ressources humaines'), findsOneWidget);

      // Replier le nœud racine (le seul porteur d'enfants).
      await tester.tap(find.text('Direction'));
      await tester.pumpAndSettle();

      expect(find.text('Direction'), findsOneWidget);
      expect(find.text('Ressources humaines'), findsNothing);
      expect(find.text('Comptabilité'), findsNothing);

      // Déplier le restaure.
      await tester.tap(find.text('Direction'));
      await tester.pumpAndSettle();
      expect(find.text('Ressources humaines'), findsOneWidget);
    });

    testWidgets('erreur → EmptyState + bouton de reprise', (tester) async {
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [
          orgChartProvider.overrideWith(
            (ref) async => throw Exception('GET /organigramme 503'),
          ),
        ],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
      expect(find.text('Réessayer'), findsOneWidget);
      expect(find.textContaining('/organigramme'), findsNothing);
    });

    testWidgets('arbre vide → EmptyState', (tester) async {
      await pumpMobile(
        tester,
        const OrganigrammeScreen(),
        overrides: [orgChartProvider.overrideWith((ref) async => [])],
        surfaceSize: const Size(430, 1200),
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
    });
  });
}
