import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

import '../../../core/providers/app_providers.dart';
import '../domain/market_trade_models.dart';
import '../providers/journey_providers.dart';
import '../widgets/journey_widgets.dart';

/// Annuaire des **boutiques** publiées.
///
/// Migré depuis l ancienne application Expo publique
/// (`screens/shop/SellersScreen.tsx`). Le catalogue et le checkout existaient
/// déjà dans `RetailOrderScreen` ; sans cet annuaire, aucune boutique n'était
/// atteignable depuis Flutter.
///
/// ## Panne vs annuaire vide
///
/// Une liste vide signifie « aucune boutique publiée » ; une exception signifie
/// « service indisponible ». Les confondre ferait croire à une absence d'offre
/// là où le réseau a échoué.
class MarketSellersScreen extends ConsumerStatefulWidget {
  const MarketSellersScreen({super.key, this.onOpenSeller});

  /// Ouvre le catalogue d'une boutique. `null` = pas de navigation câblée.
  final void Function(MarketSeller seller)? onOpenSeller;

  @override
  ConsumerState<MarketSellersScreen> createState() =>
      _MarketSellersScreenState();
}

class _MarketSellersScreenState extends ConsumerState<MarketSellersScreen> {
  List<MarketSeller>? _sellers;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final sellers = await ref.read(marketSellerGatewayProvider).listSellers();
      if (!mounted) return;
      setState(() {
        _sellers = sellers;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = ref.watch(appStringsProvider);

    return JourneyScaffold(
      strings: strings,
      title: strings.t('marketSellersTitle'),
      child: Builder(
        builder: (context) {
          if (_loading) {
            return const Center(child: CircularProgressIndicator());
          }
          if (_error != null) {
            return JourneyErrorView(
              strings: strings,
              error: _error!,
              onRetry: _load,
            );
          }
          final sellers = _sellers ?? const <MarketSeller>[];
          if (sellers.isEmpty) {
            return JourneyMessageView(
              icon: Icons.storefront_outlined,
              title: strings.t('marketSellersEmptyTitle'),
              body: strings.t('marketSellersEmptyBody'),
            );
          }
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 40),
              itemCount: sellers.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (_, index) {
                final seller = sellers[index];
                return _SellerTile(
                  seller: seller,
                  onTap: widget.onOpenSeller == null
                      ? null
                      : () => widget.onOpenSeller!(seller),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

class _SellerTile extends StatelessWidget {
  const _SellerTile({required this.seller, this.onTap});

  final MarketSeller seller;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.surfaceFor(context),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.borderFor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    seller.name,
                    style: AppTypography.title.copyWith(
                      color: AppColors.textPrimaryFor(context),
                    ),
                  ),
                ),
                if (seller.hasRating)
                  Text(
                    '${seller.ratingAvg!.toStringAsFixed(1)} (${seller.ratingCount})',
                    style: AppTypography.bodySmall.copyWith(
                      color: AppColors.textSecondaryFor(context),
                    ),
                  ),
              ],
            ),
            if (seller.city != null) ...[
              const SizedBox(height: 2),
              Text(
                seller.city!,
                style: AppTypography.bodySmall.copyWith(
                  color: AppColors.textSecondaryFor(context),
                ),
              ),
            ],
            if (seller.description != null) ...[
              const SizedBox(height: 6),
              Text(
                seller.description!,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: AppTypography.bodySmall.copyWith(
                  color: AppColors.textPrimaryFor(context),
                ),
              ),
            ],
            const SizedBox(height: 6),
            Text(
              '${seller.productsCount} produit(s)',
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textSecondaryFor(context),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
