import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:cupertino_ui/cupertino_ui.dart'
    show GlobalCupertinoLocalizations;
import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/widgets/startup_gate.dart';
import 'package:leopardo_core/l10n/l10n.dart';

/// #10458 : `StartupGate` resout ses libelles via `context.l10n`. Le widget
/// exige donc un `Localizations` ancetre — sans les delegues, `AppLocalizations.of`
/// leve une `_TypeError` (null check) au premier build.
Widget _wrap(Widget child) => MaterialApp(
  locale: const Locale('fr'),
  supportedLocales: AppLocalizations.supportedLocales,
  localizationsDelegates: const [
    AppLocalizations.delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
  ],
  home: child,
);

void main() {
  testWidgets(
    'renders a visible startup guard before async bootstrap finishes',
    (tester) async {
      final completer = Completer<void>();

      await tester.pumpWidget(
        _wrap(
          StartupGate(
            appName: 'Leopardo Test',
            initializer: () => completer.future,
            child: const Directionality(
              textDirection: TextDirection.ltr,
              child: Text('Real app screen'),
            ),
          ),
        ),
      );

      expect(find.text('Leopardo Test'), findsOneWidget);
      expect(find.text('Ouverture de votre espace…'), findsOneWidget);
      expect(find.text('Real app screen'), findsOneWidget);

      completer.complete();
      await tester.pump();
      await tester.pump();

      expect(find.text('Ouverture de votre espace…'), findsNothing);
      expect(find.text('Real app screen'), findsOneWidget);
    },
  );

  testWidgets('auto-continues after a critical bootstrap timeout', (
    tester,
  ) async {
    await tester.pumpWidget(
      _wrap(
        StartupGate(
          appName: 'Leopardo Test',
          criticalTimeout: const Duration(milliseconds: 10),
          initializer: () => Completer<void>().future,
          child: const Text('Real app screen'),
        ),
      ),
    );

    await tester.pump(const Duration(milliseconds: 20));

    expect(find.text('Leopardo Test'), findsOneWidget);
    expect(find.text('Démarrage en mode sécurisé'), findsOneWidget);
    expect(find.text('Continuer'), findsOneWidget);

    await tester.pump(const Duration(milliseconds: 1300));

    expect(find.text('Démarrage en mode sécurisé'), findsNothing);
    expect(find.text('Real app screen'), findsOneWidget);
  });
}
