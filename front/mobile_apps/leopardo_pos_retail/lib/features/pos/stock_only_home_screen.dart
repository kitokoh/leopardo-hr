import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/features/stock/data/stock_repository.dart';

import '../../core/api/retail_api_client.dart';
import '../../core/theme/retail_theme.dart';
import 'retail_pos_stock_screen.dart';

/// Mode d'exploitation de l'application tablette.
///
/// `pos` (defaut) : caisse complete — ouverture de session, ventes, stock.
/// `stock` : **stock seul** — aucun geste de caisse, aucune session a ouvrir.
///
/// Le mode est injecte au deploiement (`--dart-define=APP_MODE=stock`) : une
/// tablette d'entrepot n'a pas de tiroir-caisse et ne doit pas demander a son
/// utilisateur d'« ouvrir une caisse » pour receptionner un carton. C'est la
/// reponse au besoin « un responsable qui veut uniquement gerer le stock ».
enum RetailAppMode {
  pos,
  stock;

  static RetailAppMode fromEnvironment() {
    const raw = String.fromEnvironment('APP_MODE', defaultValue: 'pos');

    return raw.toLowerCase() == 'stock' ? RetailAppMode.stock : RetailAppMode.pos;
  }
}

/// Emplacement tel que renvoye par `GET /retail/locations`.
class RetailLocationSummary {
  const RetailLocationSummary({
    required this.id,
    required this.name,
    this.code,
    this.type,
    this.isActive = true,
  });

  final int id;
  final String name;
  final String? code;
  final String? type;
  final bool isActive;

  factory RetailLocationSummary.fromJson(Map<String, dynamic> json) {
    return RetailLocationSummary(
      id: (json['id'] as num).toInt(),
      name: (json['name'] as String?) ?? 'Emplacement',
      code: json['code'] as String?,
      type: json['type'] as String?,
      isActive: json['is_active'] as bool? ?? true,
    );
  }
}

/// Provider des emplacements du tenant.
///
/// En mode stock seul, c'est le premier ecran : l'utilisateur choisit
/// l'emplacement qu'il gere, puis arrive directement sur les niveaux, les
/// mouvements et les alertes — sans passer par la caisse.
final retailLocationsProvider =
    FutureProvider.autoDispose<List<RetailLocationSummary>>((ref) async {
  final api = ref.watch(retailApiClientProvider);

  final response = await api.dio.get<Map<String, dynamic>>(
    '/retail/locations',
    queryParameters: {'is_active': true, 'per_page': 100},
  );

  final data = response.data?['data'];

  if (data is! List) {
    return const [];
  }

  return data
      .whereType<Map<dynamic, dynamic>>()
      .map((raw) => RetailLocationSummary.fromJson(raw.cast<String, dynamic>()))
      .toList();
});

/// Ecran d'accueil du mode **stock seul** (#10162).
///
/// Il remplace `OpenSessionScreen` : aucune session de caisse n'est ouverte,
/// aucun fonds de caisse n'est demande. L'utilisateur choisit son emplacement
/// et travaille. Le meme `StockScreen` partage est reutilise, donc les gestes
/// (niveaux, mouvements, alertes, reception, scan) sont identiques a ceux de
/// la caisse — une seule implementation, pas de divergence.
class StockOnlyHomeScreen extends ConsumerWidget {
  const StockOnlyHomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locationsAsync = ref.watch(retailLocationsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Gestion de stock'),
        actions: [
          IconButton(
            tooltip: 'Rafraichir',
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(retailLocationsProvider),
          ),
        ],
      ),
      body: locationsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => _ErrorPanel(
          message: 'Impossible de charger les emplacements.',
          onRetry: () => ref.invalidate(retailLocationsProvider),
        ),
        data: (locations) {
          if (locations.isEmpty) {
            return const _ErrorPanel(
              message:
                  'Aucun emplacement actif. Creez un magasin ou un entrepot '
                  'depuis l\'interface web avant d\'utiliser cette tablette.',
            );
          }

          return ListView.separated(
            padding: const EdgeInsets.all(20),
            itemCount: locations.length,
            separatorBuilder: (_, __) => const SizedBox(height: 12),
            itemBuilder: (context, index) {
              final location = locations[index];

              return Card(
                child: ListTile(
                  leading: Icon(
                    location.type == 'warehouse'
                        ? Icons.warehouse_outlined
                        : Icons.storefront_outlined,
                    color: RetailTheme.seed,
                  ),
                  title: Text(location.name),
                  subtitle: Text(
                    [
                      if (location.code != null) location.code!,
                      if (location.type != null) location.type!,
                    ].join(' · '),
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          RetailPosStockScreen(locationId: location.id),
                    ),
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class _ErrorPanel extends StatelessWidget {
  const _ErrorPanel({required this.message, this.onRetry});

  final String message;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline, size: 40),
            const SizedBox(height: 12),
            Text(message, textAlign: TextAlign.center),
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              FilledButton(
                onPressed: onRetry,
                child: const Text('Reessayer'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
