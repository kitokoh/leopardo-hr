import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:cupertino_ui/cupertino_ui.dart'
    show GlobalCupertinoLocalizations;
import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/providers/core_providers.dart';
import 'package:leopardo_core/core/theme/app_spacing.dart';
import 'package:leopardo_core/core/widgets/empty_state.dart';
import 'package:leopardo_core/core/widgets/glass_tile.dart';
import 'package:leopardo_core/core/widgets/shimmer_loading.dart';
import 'package:leopardo_core/features/auth/data/auth_repository.dart';
import 'package:leopardo_core/features/company_branding/providers/tenant_branding_provider.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_core/models/employee.dart';
import 'package:leopardo_core/models/mobile_experience.dart';
import 'package:leopardo_employee/features/home/screens/home_screen.dart';

/// Tests de l'écran d'accueil employé (#10212).
///
/// Ils verrouillent les trois états que l'écran ne distinguait pas : le
/// chargement (squelette), le contenu, et le vide (EmptyState par section).
///
/// Le vrai [AuthNotifier] appelle `checkAuth()` au démarrage ; on surcharge
/// donc [authRepositoryProvider] par un faux repository qui répond
/// immédiatement, sans réseau ni plugin.
void main() {
  Widget app(_FakeAuthRepository repository, {double textScale = 1.0}) {
    return ProviderScope(
      overrides: [
        tenantBrandingProvider.overrideWith((ref) async => null),
        authRepositoryProvider.overrideWithValue(repository),
      ],
      child: MaterialApp(
        theme: ThemeData.dark(useMaterial3: true),
        // Les libelles de l'accueil viennent du catalogue i18n (#10214) :
        // sans les delegates, `context.l10n` leve au premier build.
        locale: const Locale('fr'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: const [
          AppLocalizations.delegate,
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        home: MediaQuery(
          data: MediaQueryData(textScaler: TextScaler.linear(textScale)),
          child: const HomeScreen(),
        ),
      ),
    );
  }

  testWidgets('affiche un squelette pendant le chargement initial',
      (tester) async {
    // Un repository qui ne repond pas tout de suite : l'ecran reste en
    // chargement. On le complete en fin de test pour annuler le timer de
    // `.timeout(12s)` de `checkAuth` — sinon le framework signale un timer
    // encore pendant apres la destruction de l'arbre.
    final repository = _FakeAuthRepository.pending();
    await tester.pumpWidget(app(repository));
    await tester.pump();

    expect(find.byType(ShimmerLoading), findsWidgets);
    expect(find.text('Actions rapides'), findsNothing);

    // `AuthNotifier.checkAuth` arme un `timeout(12 s)` : laisser ce timer
    // pendant après la destruction de l'arbre fait échouer le test
    // (« A Timer is still pending even after the widget tree was disposed »,
    // #10280). On avance l'horloge au-delà du délai pour qu'il se résolve.
    await tester.pump(const Duration(seconds: 13));
  });

  testWidgets('affiche les actions rapides quand elles existent',
      (tester) async {
    await tester.pumpWidget(
      app(
        _FakeAuthRepository.employee(
          _employeeWith(
            const MobileExperience(
              stage: 'regular',
              modules: <MobileModule>[],
              quickActions: <MobileQuickAction>[
                MobileQuickAction(
                  key: 'attendance',
                  title: 'Pointer',
                  description: 'Badger maintenant',
                  domain: 'rh',
                  icon: 'fingerprint',
                  route: '/attendance',
                ),
              ],
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Actions rapides'), findsOneWidget);
    expect(find.text('Pointer'), findsOneWidget);
    expect(find.byType(GlassTile), findsWidgets);
  });

  testWidgets('affiche un EmptyState quand les actions rapides sont vides',
      (tester) async {
    await tester.pumpWidget(
      app(
        _FakeAuthRepository.employee(
          _employeeWith(
            const MobileExperience(
              stage: 'regular',
              modules: <MobileModule>[],
              quickActions: <MobileQuickAction>[],
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // Deux sections vides (actions rapides + modules) : deux EmptyState.
    expect(find.byType(EmptyState), findsNWidgets(2));
    expect(find.text('Aucune action rapide pour le moment'), findsOneWidget);
    expect(find.text('Aucun module ouvert'), findsOneWidget);
  });

  testWidgets('la grille ne déborde pas avec un texte agrandi', (tester) async {
    await tester.pumpWidget(
      app(
        _FakeAuthRepository.employee(
          _employeeWith(
            const MobileExperience(
              stage: 'regular',
              modules: <MobileModule>[],
              quickActions: <MobileQuickAction>[
                MobileQuickAction(
                  key: 'attendance',
                  title: 'Pointer mon arrivee',
                  description: 'Badger maintenant',
                  domain: 'rh',
                  icon: 'fingerprint',
                  route: '/attendance',
                ),
                MobileQuickAction(
                  key: 'absences',
                  title: 'Demander une absence',
                  description: 'Poser un conge',
                  domain: 'rh',
                  icon: 'event_note',
                  route: '/absences',
                ),
              ],
            ),
          ),
        ),
        textScale: 1.3,
      ),
    );
    await tester.pumpAndSettle();

    expect(tester.takeException(), isNull);
  });

  test('AppSpacing.page laisse la place à la barre de navigation', () {
    expect(AppSpacing.page.bottom, greaterThanOrEqualTo(24));
  });
}

Employee _employeeWith(MobileExperience experience) {
  return Employee(
    id: 1,
    firstName: 'Amina',
    lastName: 'Benali',
    email: 'amina@example.com',
    status: 'active',
    mobileExperience: experience,
  );
}

/// Faux [AuthRepository] : répond `checkAuth()` sans réseau ni stockage.
///
/// On ne peut pas instancier le vrai repository (il touche `GoogleSignIn`,
/// `SecureStorage` et `Dio`) ; on étend donc la classe et on remplace la seule
/// méthode que le démarrage appelle.
class _FakeAuthRepository implements AuthRepository {
  _FakeAuthRepository._(this._employee, this._pending);

  factory _FakeAuthRepository.employee(Employee employee) =>
      _FakeAuthRepository._(employee, null);

  factory _FakeAuthRepository.pending() =>
      _FakeAuthRepository._(null, Completer<Map<String, dynamic>?>());

  final Employee? _employee;
  final Completer<Map<String, dynamic>?>? _pending;

  /// Termine la reponse en attente (annule le timer de `.timeout`).
  void complete() {
    final pending = _pending;
    if (pending != null && !pending.isCompleted) pending.complete(null);
  }

  @override
  Future<Map<String, dynamic>?> checkAuth() async {
    final pending = _pending;
    if (pending != null) return pending.future;
    if (_employee == null) return null;
    return {'employee': _employee};
  }

  @override
  dynamic noSuchMethod(Invocation invocation) =>
      throw UnimplementedError('Non utilisé par ce test');
}
