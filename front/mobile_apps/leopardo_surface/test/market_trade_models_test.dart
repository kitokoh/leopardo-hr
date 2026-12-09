import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_surface/src/features/journeys/domain/market_trade_models.dart';

/// Modèles des parcours publics Boutiques et Commerce international.
///
/// Migrés depuis l ancienne application Expo publique : ces tests verrouillent les règles de
/// parsing qui évitent d'afficher une donnée inventée (note sans avis, prix
/// nul, produit sans nom).
void main() {
  group('MarketSeller', () {
    test('parses a seller row', () {
      final seller = MarketSeller.tryParse({
        'slug': 'atelier-bois',
        'name': 'Atelier Bois',
        'city': 'Lyon',
        'description': 'Mobilier sur mesure',
        'products_count': 12,
        'rating_avg': 4.6,
        'rating_count': 8,
      });

      expect(seller, isNotNull);
      expect(seller!.slug, 'atelier-bois');
      expect(seller.productsCount, 12);
      expect(seller.hasRating, isTrue);
    });

    test('a seller without slug is not openable and is dropped', () {
      expect(MarketSeller.tryParse({'name': 'Sans slug'}), isNull);
    });

    test('a rating without reviews is not shown', () {
      final seller = MarketSeller.tryParse({
        'slug': 'x',
        'rating_avg': 5,
        'rating_count': 0,
      });
      expect(seller!.hasRating, isFalse);
    });
  });

  group('TradeCompany', () {
    test('parses the profile and its declarative categories', () {
      final company = TradeCompany.tryParse({
        'slug': 'acme-export',
        'name': 'ACME Export',
        'city': 'Casablanca',
        'country': 'Maroc',
        'currency': 'MAD',
        'product_categories': ['Agroalimentaire', 'Textile'],
        'import_enabled': true,
        'export_enabled': false,
      });

      expect(company, isNotNull);
      expect(company!.location, 'Casablanca, Maroc');
      expect(company.productCategories, ['Agroalimentaire', 'Textile']);
      expect(company.importEnabled, isTrue);
      expect(company.exportEnabled, isFalse);
    });

    test('a company without slug is dropped', () {
      expect(TradeCompany.tryParse({'name': 'Sans slug'}), isNull);
    });
  });

  group('TradeProduct', () {
    test('parses a catalogue row', () {
      final product = TradeProduct.tryParse({
        'name': 'Huile d olive',
        'category': 'Agroalimentaire',
        'origin_country': 'Maroc',
        'unit': 'L',
        'moq_quantity': 500,
        'indicative_unit_price_minor': 1200,
        'currency': 'MAD',
      });

      expect(product, isNotNull);
      expect(product!.name, 'Huile d olive');
      expect(product.moqQuantity, 500);
      expect(product.hasIndicativePrice, isTrue);
    });

    test('a product without name is not a product', () {
      expect(TradeProduct.tryParse({'category': 'x'}), isNull);
    });

    test('an absent price is "on request", never zero', () {
      final product = TradeProduct.tryParse({'name': 'Coton brut'});
      expect(product!.hasIndicativePrice, isFalse);
      expect(product.indicativeUnitPriceMinor, isNull);
    });
  });
}
