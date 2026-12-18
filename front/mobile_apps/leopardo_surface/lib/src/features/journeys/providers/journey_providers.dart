import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:leopardo_core/core/providers/base_providers.dart';

import '../data/contact_request_gateway.dart';
import '../data/journey_http.dart';
import '../data/retail_order_gateway.dart';
import '../data/restaurant_order_gateway.dart';
import '../data/stay_reservation_gateway.dart';
import '../data/travel_gateway.dart';
import '../data/careers_gateway.dart';
import '../data/pharmacy_gateway.dart';
import '../data/vertical_directory_gateway.dart';
import '../data/market_trade_gateway.dart';
import '../data/salon_gateway.dart';
import '../../discovery/providers/discovery_providers.dart';

/// Client HTTP des parcours — un seul par application, comme la découverte.
final journeyApiProvider = Provider<JourneyApi>(
  (ref) => JourneyApi(ref.watch(apiClientProvider)),
);

final retailOrderGatewayProvider = Provider<RetailOrderGateway>(
  (ref) => RetailOrderGateway(ref.watch(journeyApiProvider)),
);

final stayReservationGatewayProvider = Provider<StayReservationGateway>(
  (ref) => StayReservationGateway(ref.watch(journeyApiProvider)),
);

final contactRequestGatewayProvider = Provider<ContactRequestGateway>(
  (ref) => ContactRequestGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Billets (travel) — marketplace inter-agences.
final travelGatewayProvider = Provider<TravelGateway>(
  (ref) => TravelGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Emploi (careers) — portails carrière publics.
final careersGatewayProvider = Provider<CareersGateway>(
  (ref) => CareersGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Pharmacie (pharmacy) — annuaire des officines publiées.
///
/// Elle passe par l'agrégateur de découverte (même dépôt que l'accueil) :
/// il n'existe pas de route de lecture unitaire par slug, et réutiliser le
/// dépôt évite d'ouvrir un second client HTTP pour la même route.
final pharmacyGatewayProvider = Provider<PharmacyGateway>(
  (ref) => PharmacyGateway(ref.watch(publicDiscoveryRepositoryProvider)),
);

/// Annuaire d'une verticale grand public (#9948) — restaurant, retail,
/// hospitality, trade et vtc partagent `GET /public/discover?type=…`.
final verticalDirectoryGatewayProvider = Provider<VerticalDirectoryGateway>(
  (ref) =>
      VerticalDirectoryGateway(ref.watch(publicDiscoveryRepositoryProvider)),
);

/// Verticale Mobilité (vtc) — courses invitées.
final vtcGatewayProvider = Provider<VtcGateway>(
  (ref) => VtcGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Restaurant — commande publique par slug (#9959).
///
/// Elle ne passe PAS par l'agrégateur de découverte : le menu et la commande
/// sont servis par la surface dédiée `/public/restaurants/{slug}` (RESTO-902),
/// qui ne demande aucun jeton.
final restaurantOrderGatewayProvider = Provider<RestaurantOrderGateway>(
  (ref) => RestaurantOrderGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Boutiques — annuaire des vendeurs opt-in.
///
/// Migré depuis l ancienne application Expo publique : le catalogue et le checkout
/// existaient déjà (`RetailOrderGateway`), seul l'annuaire manquait.
final marketSellerGatewayProvider = Provider<MarketSellerGateway>(
  (ref) => MarketSellerGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Commerce international (B2B) — fiche + catalogue public.
///
/// Migré depuis l ancienne application Expo publique : deux endpoints distincts, la fiche
/// n'exposant que des catégories, pas des produits.
final tradeGatewayProvider = Provider<TradeGateway>(
  (ref) => TradeGateway(ref.watch(journeyApiProvider)),
);

/// Verticale Salon — consultation publique par slug et réservation directe.
final salonGatewayProvider = Provider<SalonGateway>(
  (ref) => SalonGateway(ref.watch(journeyApiProvider)),
);
