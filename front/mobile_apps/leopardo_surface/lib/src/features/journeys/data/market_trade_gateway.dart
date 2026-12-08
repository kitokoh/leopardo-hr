import '../domain/market_trade_models.dart';
import 'journey_http.dart';

/// Parcours public **Boutiques** — annuaire des vendeurs opt-in.
///
/// Migré depuis `front/mobile_expo/leopardo_public_expo` (`fetchSellers`).
/// Le catalogue et le checkout existaient déjà dans `RetailOrderGateway` ;
/// seul l'ANNUAIRE manquait, ce qui rendait les boutiques inaccessibles
/// depuis Flutter.
///
/// ## Contrat
///
/// `GET /public/market/sellers` — `throttle:shop-public`, aucune session.
/// Le périmètre opt-in est appliqué côté serveur par
/// `RetailMarketplaceService` : la passerelle ne filtre rien.
class MarketSellerGateway {
  MarketSellerGateway(this._api);

  final JourneyApi _api;

  /// Annuaire des boutiques publiées.
  ///
  /// Une panne lève : l'écran distingue « aucune boutique publiée » (liste
  /// vide) de « service indisponible » (exception), comme le reste de
  /// `leopardo_surface`.
  Future<List<MarketSeller>> listSellers() async {
    final json = await _api.get('/public/market/sellers');
    return _listOf(json)
        .map(MarketSeller.tryParse)
        .whereType<MarketSeller>()
        .toList();
  }

  static List<Object?> _listOf(Map<String, dynamic> json) {
    final data = json['data'];
    if (data is List) return data;
    if (data is Map && data['data'] is List) {
      return (data['data'] as List).cast<Object?>();
    }
    return const [];
  }
}

/// Parcours public **Commerce international** (B2B).
///
/// Migré depuis `front/mobile_expo/leopardo_public_expo`
/// (`fetchTradeCompany` + `fetchTradeProducts`).
///
/// ## Deux endpoints, pas un
///
/// La fiche n'expose que des `product_categories` (des chaînes), pas des
/// produits : lire les produits sur la fiche renverrait toujours une liste
/// vide. Le catalogue est un endpoint séparé (#9768).
///
/// ## 404 uniforme
///
/// Un slug inexistant, un profil dépublié et une société suspendue produisent
/// la même réponse : l'écran affiche « introuvable », jamais « panne ».
class TradeGateway {
  TradeGateway(this._api);

  final JourneyApi _api;

  static const String _base = '/public/trade/companies';

  /// Fiche publique d'une entreprise.
  Future<TradeCompany> company(String slug) async {
    final clean = slug.trim();
    if (clean.isEmpty) {
      throw ArgumentError.value(slug, 'slug', 'Slug requis');
    }
    final json = await _api.get('$_base/${Uri.encodeComponent(clean)}');
    final company = TradeCompany.tryParse(_dataOf(json));
    if (company == null) {
      throw StateError('Trade company without payload');
    }
    return company;
  }

  /// Catalogue public d'une entreprise.
  Future<List<TradeProduct>> products(String slug, {int perPage = 50}) async {
    final clean = slug.trim();
    if (clean.isEmpty) {
      throw ArgumentError.value(slug, 'slug', 'Slug requis');
    }
    final json = await _api.get(
      '$_base/${Uri.encodeComponent(clean)}/products',
      query: {'per_page': perPage},
    );
    return _listOf(json)
        .map(TradeProduct.tryParse)
        .whereType<TradeProduct>()
        .toList();
  }

  static Object? _dataOf(Map<String, dynamic> json) {
    final data = json['data'];
    if (data is Map && data['data'] is Map) return data['data'];
    return data;
  }

  static List<Object?> _listOf(Map<String, dynamic> json) {
    final data = json['data'];
    if (data is List) return data;
    if (data is Map && data['data'] is List) {
      return (data['data'] as List).cast<Object?>();
    }
    return const [];
  }
}
