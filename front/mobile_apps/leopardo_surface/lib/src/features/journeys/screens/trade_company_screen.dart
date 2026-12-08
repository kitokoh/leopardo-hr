import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

import '../../../core/providers/app_providers.dart';
import '../domain/market_trade_models.dart';
import '../providers/journey_providers.dart';
import '../widgets/journey_widgets.dart';

/// Fiche publique d'une **entreprise B2B** + son catalogue.
///
/// Migré depuis `front/mobile_expo/leopardo_public_expo`
/// (`screens/trade/TradeScreen.tsx`). L'annuaire `trade` existait déjà via
/// `VerticalDirectoryScreen`, mais la fiche détaillée et le catalogue produits
/// n'avaient aucun équivalent Flutter.
///
/// ## Deux appels, pas un
///
/// La fiche (`/public/trade/companies/{slug}`) n'expose que des
/// `product_categories` (des chaînes). Les produits viennent de
/// `/public/trade/companies/{slug}/products` (#9768). Lire les produits sur la
/// fiche renverrait toujours une liste vide.
///
/// ## 404 uniforme
///
/// Slug inexistant, profil dépublié et société suspendue produisent la même
/// réponse : l'écran affiche « introuvable », jamais « panne ».
class TradeCompanyScreen extends ConsumerStatefulWidget {
  const TradeCompanyScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<TradeCompanyScreen> createState() => _TradeCompanyScreenState();
}

class _TradeCompanyScreenState extends ConsumerState<TradeCompanyScreen> {
  TradeCompany? _company;
  List<TradeProduct> _products = const [];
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
    final gateway = ref.read(tradeGatewayProvider);
    try {
      final company = await gateway.company(widget.slug);
      // Le catalogue est un endpoint séparé : une panne du catalogue ne doit
      // pas masquer une fiche qui, elle, a bien répondu.
      List<TradeProduct> products = const [];
      try {
        products = await gateway.products(widget.slug);
      } catch (_) {
        products = const [];
      }
      if (!mounted) return;
      setState(() {
        _company = company;
        _products = products;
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
      title: _company?.name ?? strings.t('tradeCompanyTitle'),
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
          final company = _company!;
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 40),
              children: [
                _CompanyHeader(company: company),
                const SizedBox(height: 20),
                JourneySectionTitle(text: strings.t('tradeProductsTitle')),
                const SizedBox(height: 8),
                if (_products.isEmpty)
                  Text(
                    strings.t('tradeProductsEmpty'),
                    style: AppTypography.bodySmall.copyWith(
                      color: AppColors.textSecondaryFor(context),
                    ),
                  )
                else
                  ..._products.map(
                    (product) => _ProductTile(
                      product: product,
                      priceOnRequest: strings.t('tradePriceOnRequest'),
                      moqLabel: strings.t('tradeMoq'),
                    ),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _CompanyHeader extends StatelessWidget {
  const _CompanyHeader({required this.company});

  final TradeCompany company;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surfaceFor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.borderFor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            company.name,
            style: AppTypography.title.copyWith(
              color: AppColors.textPrimaryFor(context),
            ),
          ),
          if (company.location != null) ...[
            const SizedBox(height: 4),
            Text(
              company.location!,
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textSecondaryFor(context),
              ),
            ),
          ],
          if (company.description != null) ...[
            const SizedBox(height: 10),
            Text(
              company.description!,
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textPrimaryFor(context),
              ),
            ),
          ],
          if (company.productCategories != null &&
              company.productCategories!.isNotEmpty) ...[
            const SizedBox(height: 12),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: company.productCategories!
                  .map(
                    (category) => Chip(
                      label: Text(category),
                      visualDensity: VisualDensity.compact,
                    ),
                  )
                  .toList(),
            ),
          ],
          if (company.importEnabled || company.exportEnabled) ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 6,
              children: [
                if (company.importEnabled)
                  const _Badge(label: 'Import'),
                if (company.exportEnabled)
                  const _Badge(label: 'Export'),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.surfaceFor(context),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.borderFor(context)),
      ),
      child: Text(
        label,
        style: AppTypography.bodySmall.copyWith(
          color: AppColors.textSecondaryFor(context),
        ),
      ),
    );
  }
}

class _ProductTile extends StatelessWidget {
  const _ProductTile({
    required this.product,
    required this.priceOnRequest,
    required this.moqLabel,
  });

  final TradeProduct product;
  final String priceOnRequest;
  final String moqLabel;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surfaceFor(context),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.borderFor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            product.name,
            style: AppTypography.title.copyWith(
              color: AppColors.textPrimaryFor(context),
            ),
          ),
          if (product.description != null) ...[
            const SizedBox(height: 4),
            Text(
              product.description!,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.bodySmall.copyWith(
                color: AppColors.textSecondaryFor(context),
              ),
            ),
          ],
          const SizedBox(height: 8),
          Wrap(
            spacing: 12,
            runSpacing: 4,
            children: [
              if (product.category != null)
                Text(
                  product.category!,
                  style: AppTypography.bodySmall.copyWith(
                    color: AppColors.textSecondaryFor(context),
                  ),
                ),
              if (product.originCountry != null)
                Text(
                  product.originCountry!,
                  style: AppTypography.bodySmall.copyWith(
                    color: AppColors.textSecondaryFor(context),
                  ),
                ),
              if (product.moqQuantity != null)
                Text(
                  '$moqLabel : ${product.moqQuantity}',
                  style: AppTypography.bodySmall.copyWith(
                    color: AppColors.textSecondaryFor(context),
                  ),
                ),
              // Un prix absent n'est PAS un prix nul : on dit « sur demande ».
              Text(
                product.hasIndicativePrice
                    ? '${product.indicativeUnitPriceMinor} ${product.currency ?? ''}'
                    : priceOnRequest,
                style: AppTypography.bodySmall.copyWith(
                  color: AppColors.textPrimaryFor(context),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
