/// Modèles des parcours publics **Boutiques** et **Commerce international**.
///
/// Migrés depuis `front/mobile_expo/leopardo_public_expo` (`api/public.ts`) :
/// l'annuaire des vendeurs opt-in et la fiche/catalogue d'une entreprise B2B
/// n'avaient aucun équivalent Flutter.
///
/// ## Ce que ces modèles refusent d'inventer
///
/// - Un vendeur sans `slug` n'est pas ouvrable : il est écarté au parsing.
/// - `ratingAvg` reste `null` sans avis : une note par défaut inventerait une
///   réputation.
/// - Un produit sans `name` est écarté : une ligne vide n'est pas un produit.
/// - `indicativeUnitPriceMinor` reste `null` quand l'entreprise ne publie pas
///   de prix : afficher « 0 » ferait croire à la gratuité.
library;

/// Une boutique opt-in (`GET /public/market/sellers`).
class MarketSeller {
  const MarketSeller({
    required this.slug,
    required this.name,
    required this.productsCount,
    required this.ratingCount,
    this.city,
    this.description,
    this.ratingAvg,
  });

  final String slug;
  final String name;
  final int productsCount;
  final int ratingCount;
  final String? city;
  final String? description;
  final double? ratingAvg;

  bool get hasRating => ratingAvg != null && ratingCount > 0;

  static MarketSeller? tryParse(Object? raw) {
    if (raw is! Map) return null;
    final slug = _str(raw['slug']);
    if (slug == null) return null;
    return MarketSeller(
      slug: slug,
      name: _str(raw['name']) ?? slug,
      productsCount: _int(raw['products_count']) ?? 0,
      ratingCount: _int(raw['rating_count']) ?? 0,
      city: _str(raw['city']),
      description: _str(raw['description']),
      ratingAvg: _dbl(raw['rating_avg']),
    );
  }
}

/// Fiche publique d'une entreprise B2B (`GET /public/trade/companies/{slug}`).
class TradeCompany {
  const TradeCompany({
    required this.slug,
    required this.name,
    required this.importEnabled,
    required this.exportEnabled,
    this.city,
    this.country,
    this.description,
    this.currency,
    this.productCategories,
  });

  final String slug;
  final String name;
  final bool importEnabled;
  final bool exportEnabled;
  final String? city;
  final String? country;
  final String? description;
  final String? currency;

  /// Catégories déclaratives (chaînes) — PAS des produits.
  final List<String>? productCategories;

  String? get location {
    final parts = [city, country].whereType<String>().toList();
    if (parts.isEmpty) return null;
    return parts.join(', ');
  }

  static TradeCompany? tryParse(Object? raw) {
    if (raw is! Map) return null;
    final slug = _str(raw['slug']);
    if (slug == null) return null;
    final categories = raw['product_categories'];
    return TradeCompany(
      slug: slug,
      name: _str(raw['name']) ?? slug,
      importEnabled: raw['import_enabled'] == true,
      exportEnabled: raw['export_enabled'] == true,
      city: _str(raw['city']),
      country: _str(raw['country']),
      description: _str(raw['description']),
      currency: _str(raw['currency']),
      productCategories: categories is List
          ? categories.whereType<String>().toList()
          : null,
    );
  }
}

/// Un produit du catalogue public B2B
/// (`GET /public/trade/companies/{slug}/products`).
class TradeProduct {
  const TradeProduct({
    required this.name,
    this.description,
    this.category,
    this.originCountry,
    this.unit,
    this.moqQuantity,
    this.indicativeUnitPriceMinor,
    this.currency,
  });

  final String name;
  final String? description;
  final String? category;
  final String? originCountry;
  final String? unit;
  final double? moqQuantity;
  final int? indicativeUnitPriceMinor;
  final String? currency;

  bool get hasIndicativePrice => indicativeUnitPriceMinor != null;

  static TradeProduct? tryParse(Object? raw) {
    if (raw is! Map) return null;
    final name = _str(raw['name']);
    if (name == null) return null;
    return TradeProduct(
      name: name,
      description: _str(raw['description']),
      category: _str(raw['category']),
      originCountry: _str(raw['origin_country']),
      unit: _str(raw['unit']),
      moqQuantity: _dbl(raw['moq_quantity']),
      indicativeUnitPriceMinor: _int(raw['indicative_unit_price_minor']),
      currency: _str(raw['currency']),
    );
  }
}

String? _str(Object? value) {
  if (value is String && value.trim().isNotEmpty) return value.trim();
  if (value is num) return value.toString();
  return null;
}

int? _int(Object? value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}

double? _dbl(Object? value) {
  if (value is double) return value;
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value);
  return null;
}
