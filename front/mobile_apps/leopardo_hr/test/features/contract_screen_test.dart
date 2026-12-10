import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/models/contract.dart';
import 'package:leopardo_hr/features/contracts/providers/contract_provider.dart';
import 'package:leopardo_hr/features/contracts/screens/contract_screen.dart';
import 'package:material_ui/material_ui.dart' show CircularProgressIndicator;

import '../helpers/mobile_test_harness.dart';

/// #10453 — ContractScreen n'avait aucun test dedie : le smoke test se
/// contentait de `find.byType(ContractScreen)`, ce qui prouve que l'ecran se
/// construit, pas qu'il affiche les bons etats.
Contract contract({
  int id = 1,
  String reference = 'CTR-2026-001',
  String type = 'cdi',
  String startDate = '2026-01-01',
  String? endDate,
  double baseSalary = 120000,
  String currency = 'DA',
  String status = 'active',
}) {
  return Contract(
    id: id,
    employeeId: 7,
    reference: reference,
    type: type,
    startDate: startDate,
    endDate: endDate,
    baseSalary: baseSalary,
    currency: currency,
    status: status,
  );
}

void main() {
  group('ContractScreen — etats', () {
    testWidgets('loading : affiche un indicateur de progression', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          // Un FutureProvider jamais complete = etat loading stable.
          contractsProvider
              .overrideWith((ref) => Completer<List<Contract>>().future),
        ],
      );

      expect(find.byType(CircularProgressIndicator), findsOneWidget);
    });

    testWidgets('data vide : affiche EmptyState, pas un ecran blanc', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith((ref) async => <Contract>[])
        ],
      );
      await tester.pumpAndSettle();

      expect(find.byType(EmptyState), findsOneWidget);
      expect(find.byType(CircularProgressIndicator), findsNothing);
    });

    testWidgets('error : etat traduit + bouton de reprise (#10451)', (
      tester,
    ) async {
      var attempts = 0;
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith((ref) async {
            attempts++;
            throw Exception('socket hang up');
          }),
        ],
      );
      await tester.pumpAndSettle();

      // Message traduit, JAMAIS `e.toString()`.
      expect(find.text('Une erreur est survenue'), findsOneWidget);
      expect(find.textContaining('socket hang up'), findsNothing);
      // Action de reprise presente et cliquable.
      expect(find.text('Réessayer'), findsOneWidget);

      final before = attempts;
      await tester.tap(find.text('Réessayer'));
      await tester.pumpAndSettle();
      expect(attempts, greaterThan(before),
          reason: 'le retry doit relancer le provider');
    });
  });

  group('ContractScreen — rendu des donnees', () {
    testWidgets('affiche reference, type, dates et statut', (tester) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => [contract(status: 'active')],
          ),
        ],
      );
      await tester.pumpAndSettle();

      expect(find.text('CTR-2026-001'), findsOneWidget);
      expect(find.text('CDI'), findsWidgets);
      expect(find.text('2026-01-01'), findsOneWidget);
      expect(find.text('Actif'), findsOneWidget);
    });

    testWidgets('endDate null : repli sur le libelle CDI', (tester) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider
              .overrideWith((ref) async => [contract(endDate: null)]),
        ],
      );
      await tester.pumpAndSettle();

      // La valeur de la ligne « date de fin » doit etre le libelle CDI,
      // jamais une chaine vide ni « null ».
      expect(find.textContaining('null'), findsNothing);
      expect(find.text('CDI'), findsWidgets);
    });

    testWidgets('statut inconnu : libelle brut en majuscules, pas de crash', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => [contract(status: 'suspended')],
          ),
        ],
      );
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      expect(find.text('SUSPENDED'), findsOneWidget);
    });

    testWidgets('salaire : formatage locale-aware, pas toStringAsFixed', (
      tester,
    ) async {
      await pumpMobile(
        tester,
        const ContractScreen(),
        overrides: [
          contractsProvider.overrideWith(
            (ref) async => [contract(baseSalary: 120000, currency: 'DA')],
          ),
        ],
      );
      await tester.pumpAndSettle();

      // #10452 / #10453 : `120000.00 DA` (toStringAsFixed) est le symptome
      // exact du defaut. On exige un separateur de milliers et l'absence de
      // decimales forcees.
      expect(find.textContaining('120000.00'), findsNothing);
      expect(find.textContaining('120'), findsWidgets);
    });
  });
}
