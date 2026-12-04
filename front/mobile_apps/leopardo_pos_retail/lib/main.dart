import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/api/retail_api_client.dart';
import 'core/offline/retail_offline_queue.dart';
import 'core/storage/retail_local_store.dart';
import 'core/theme/retail_theme.dart';
import 'features/pos/open_session_screen.dart';
import 'features/stock/stock_only_home_screen.dart';

/// Point d'entree de l'application tablette POS Retail (#9215).
///
/// Le bootstrap ouvre le stockage local (Hive) et la file hors ligne AVANT
/// d'afficher la caisse : une caisse qui demarre sans son cache local
/// afficherait un catalogue vide et ferait croire a une panne.
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final store = await RetailLocalStore.open();
  final queue = await RetailOfflineQueue.open();

  runApp(
    ProviderScope(
      overrides: [
        retailLocalStoreProvider.overrideWithValue(store),
        retailOfflineQueueProvider.overrideWithValue(queue),
      ],
      child: RetailPosApp(mode: RetailAppMode.fromEnvironment()),
    ),
  );
}

/// Application tablette POS Retail.
///
/// Deux modes d'exploitation, choisis au deploiement :
///  - `pos` (defaut) : caisse complete, demarre sur l'ouverture de session ;
///  - `stock` : **stock seul**, demarre sur le choix de l'emplacement et ne
///    demande JAMAIS d'ouvrir une caisse. Une tablette d'entrepot n'a pas de
///    tiroir-caisse : exiger une session pour receptionner un carton etait le
///    blocage identifie a l'audit.
class RetailPosApp extends StatelessWidget {
  const RetailPosApp({
    super.key,
    this.locationId = 1,
    this.mode = RetailAppMode.pos,
  });

  /// Emplacement (boutique) servi par cette tablette (injecte au deploiement).
  final int locationId;

  /// Mode d'exploitation (caisse ou stock seul).
  final RetailAppMode mode;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: mode == RetailAppMode.stock
          ? 'Leopardo Stock'
          : 'Leopardo POS Retail',
      debugShowCheckedModeBanner: false,
      theme: RetailTheme.light(),
      darkTheme: RetailTheme.dark(),
      home: mode == RetailAppMode.stock
          ? const StockOnlyHomeScreen()
          : OpenSessionScreen(locationId: locationId),
    );
  }
}
