<?php

/**
 * Routes de la verticale TravelAgency (BC-24 TRAVEL).
 *
 * Chargé depuis routes/api.php à l'intérieur du groupe /v1 — ne JAMAIS
 * re-préfixer `v1` (règle AGENTS.md).
 *
 * Middleware du groupe (convention modules, cf. crm.php) :
 *   - throttle:api     → limite globale de l'API
 *   - auth:sanctum     → authentification (Sanctum)
 *   - token.refresh    → auto-refresh du token
 *   - tenant           → résolution de la company + garde-fous statut/archive
 *   - throttle:api-plan→ limite selon le plan tarifaire
 *   - module.travelagency → feature flag companies.features.travelagency
 *
 * Référence : docs/specifications/SOLUTION_TRAVEL_AGENCY.md (§7 API v1).
 */

use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelAdvertController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelAdvertPositionController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelAdvertPriceController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelAdvertTypeController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelArticleController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelBookingController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCancellationPolicyController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCarrierController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCityController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelClassController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCommentController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelConnectionController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelContactController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCorporateController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCountryController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCurrencyRateController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCustomerContactController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelDistributorKeyController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelDistributorReadController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelEngagementController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelExportController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelFleetTrackingController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelHealthController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelHotelController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelLoyaltyController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelManagerController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelMobileSyncController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelOfficeController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPartnerController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPaymentController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPdvController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPublicContactController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPublicContactLinkController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPublicShopController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelQuizController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelQuoteController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelRentalBookingController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelRentalVehicleController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelReportController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelRoundTripController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelRouteController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelRouteStopController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelShopController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelStaffAssignmentController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelStationController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelTicketController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelTouristSiteController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelTripController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelTripPriceController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelVehicleController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelWebhookSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'module.travelagency'])
    ->prefix('travel')
    ->group(function (): void {
        // Smoke test de la verticale (TRAVEL-101/#5977) — lecture pure.
        Route::get('/ping', [TravelHealthController::class, 'ping']);

        // Référentiel géographique en lecture (TRAVEL-301/#6031).
        Route::get('/countries', [TravelCountryController::class, 'index']);
        Route::get('/cities', [TravelCityController::class, 'index']);

        // Gares/terminaux (TRAVEL-302/#6032).
        Route::get('/stations', [TravelStationController::class, 'index']);
        Route::post('/stations', [TravelStationController::class, 'store']);
        Route::get('/stations/{travelStation}', [TravelStationController::class, 'show']);
        Route::put('/stations/{travelStation}', [TravelStationController::class, 'update']);
        Route::delete('/stations/{travelStation}', [TravelStationController::class, 'destroy']);

        // Bureaux de vente (TRAVEL-303/#6033).
        Route::get('/offices', [TravelOfficeController::class, 'index']);
        Route::post('/offices', [TravelOfficeController::class, 'store']);
        Route::get('/offices/{travelOffice}', [TravelOfficeController::class, 'show']);
        Route::put('/offices/{travelOffice}', [TravelOfficeController::class, 'update']);
        Route::delete('/offices/{travelOffice}', [TravelOfficeController::class, 'destroy']);

        // Compagnies de transport (TRAVEL-304/#6034).
        Route::get('/carriers', [TravelCarrierController::class, 'index']);
        Route::post('/carriers', [TravelCarrierController::class, 'store']);
        Route::get('/carriers/{travelCarrier}', [TravelCarrierController::class, 'show']);
        Route::put('/carriers/{travelCarrier}', [TravelCarrierController::class, 'update']);
        Route::delete('/carriers/{travelCarrier}', [TravelCarrierController::class, 'destroy']);

        // Classes de service (TRAVEL-305/#6035).
        Route::get('/classes', [TravelClassController::class, 'index']);
        Route::post('/classes', [TravelClassController::class, 'store']);
        Route::get('/classes/{travelClass}', [TravelClassController::class, 'show']);
        Route::put('/classes/{travelClass}', [TravelClassController::class, 'update']);
        Route::delete('/classes/{travelClass}', [TravelClassController::class, 'destroy']);

        // Flotte propre (TRAVEL-306/#6036).
        Route::get('/vehicles', [TravelVehicleController::class, 'index']);
        Route::post('/vehicles', [TravelVehicleController::class, 'store']);
        Route::get('/vehicles/{travelVehicle}', [TravelVehicleController::class, 'show']);
        Route::put('/vehicles/{travelVehicle}', [TravelVehicleController::class, 'update']);
        Route::delete('/vehicles/{travelVehicle}', [TravelVehicleController::class, 'destroy']);
        // Dernière position connue d'un véhicule (#8540) — ingestion par un
        // dispositif autorisé (boîtier GPS ou application).
        Route::post('/vehicles/{travelVehicle}/position', [TravelVehicleController::class, 'recordPosition']);
        // #8548 — historique des positions RÉELLEMENT transmises (borné par
        // tenant, véhicule et fenêtre temporelle). Liste vide si le véhicule
        // n'a aucun dispositif : jamais de points fabriqués.
        Route::get('/vehicles/{travelVehicle}/positions', [TravelVehicleController::class, 'positionHistory']);

        // Tableau de bord de suivi de la flotte (#8548) — lecture seule :
        // dernière position connue, fraîcheur (récente/ancienne/indisponible),
        // distinction mesure/estimation et départs à venir par véhicule.
        // Aucun fournisseur de télémétrie n'est appelé ici.
        Route::get('/fleet/tracking', [TravelFleetTrackingController::class, 'index']);

        // Routes ville→ville + étapes ordonnées (TRAVEL-307/#6037).
        Route::get('/routes', [TravelRouteController::class, 'index']);
        Route::post('/routes', [TravelRouteController::class, 'store']);
        Route::get('/routes/{travelRoute}', [TravelRouteController::class, 'show']);
        Route::put('/routes/{travelRoute}', [TravelRouteController::class, 'update']);
        Route::delete('/routes/{travelRoute}', [TravelRouteController::class, 'destroy']);
        Route::get('/routes/{travelRoute}/stops', [TravelRouteStopController::class, 'index']);
        Route::post('/routes/{travelRoute}/stops', [TravelRouteStopController::class, 'store']);
        Route::put('/routes/{travelRoute}/stops/{travelRouteStop}', [TravelRouteStopController::class, 'update']);
        Route::delete('/routes/{travelRoute}/stops/{travelRouteStop}', [TravelRouteStopController::class, 'destroy']);

        // Trajets datés + tarifs par classe (TRAVEL-308/#6038, TRAVEL-309/#6039).
        Route::get('/trips', [TravelTripController::class, 'index']);
        Route::post('/trips', [TravelTripController::class, 'store']);
        Route::get('/trips/search', [TravelTripController::class, 'search']); // TRAVEL-311/#6041 — AVANT {trip}
        Route::get('/trips/connections', [TravelTripController::class, 'connections']); // TRAVEL-809/#6099 — AVANT {trip}
        Route::get('/trips/{travelTrip}', [TravelTripController::class, 'show']);
        Route::put('/trips/{travelTrip}', [TravelTripController::class, 'update']);
        Route::delete('/trips/{travelTrip}', [TravelTripController::class, 'destroy']);
        Route::post('/trips/{travelTrip}/publish', [TravelTripController::class, 'publish']); // TRAVEL-310/#6040
        Route::post('/trips/{travelTrip}/cancel', [TravelTripController::class, 'cancel']);   // TRAVEL-310/#6040
        Route::get('/trips/{travelTrip}/prices', [TravelTripPriceController::class, 'index']);
        Route::post('/trips/{travelTrip}/prices', [TravelTripPriceController::class, 'store']);
        Route::get('/trips/{travelTrip}/prices/{travelTripPrice}', [TravelTripPriceController::class, 'show']);
        Route::put('/trips/{travelTrip}/prices/{travelTripPrice}', [TravelTripPriceController::class, 'update']);
        Route::delete('/trips/{travelTrip}/prices/{travelTripPrice}', [TravelTripPriceController::class, 'destroy']);

        // Manifeste des passagers (TRAVEL-318/#6048) + équipage (#7638).
        Route::get('/trips/{travelTrip}/manifest', [TravelTripController::class, 'manifest']);

        // #8621 — Inventaire des sièges pour le plan de sièges du back-office
        // (tenant-scopé : le responsable ne voit que ses propres trajets).
        Route::get('/trips/{travelTrip}/seats', [TravelTripController::class, 'seats']);

        // #8622 — Évaluation d'un remplacement de véhicule (aucune écriture) :
        // l'opérateur voit les conflits avant de valider.
        Route::get('/trips/{travelTrip}/vehicle-assessment', [TravelTripController::class, 'assessVehicle']);

        // Affectations d'équipage — pont RH employee_id (TRAVEL-STAFF/#7638).
        Route::get('/staff-assignments', [TravelStaffAssignmentController::class, 'index']);
        Route::post('/staff-assignments', [TravelStaffAssignmentController::class, 'store']);
        Route::get('/staff-assignments/{travelStaffAssignment}', [TravelStaffAssignmentController::class, 'show']);
        Route::put('/staff-assignments/{travelStaffAssignment}', [TravelStaffAssignmentController::class, 'update']);
        Route::post('/staff-assignments/{travelStaffAssignment}/revoke', [TravelStaffAssignmentController::class, 'revoke']);
        Route::delete('/staff-assignments/{travelStaffAssignment}', [TravelStaffAssignmentController::class, 'destroy']);

        // Réservations & billetterie (TRAVEL-312..316/#6042..#6046).
        Route::get('/bookings', [TravelBookingController::class, 'index']);
        Route::post('/bookings', [TravelBookingController::class, 'store']);
        Route::get('/bookings/{travelBooking}', [TravelBookingController::class, 'show']);
        Route::post('/bookings/{travelBooking}/confirm', [TravelBookingController::class, 'confirm']);
        Route::post('/bookings/{travelBooking}/cancel', [TravelBookingController::class, 'cancel']);
        Route::post('/bookings/{travelBooking}/refund', [TravelBookingController::class, 'refund']);
        Route::post('/bookings/{travelBooking}/issue-ticket', [TravelBookingController::class, 'issueTickets']);
        Route::post('/bookings/{travelBooking}/refund-passenger', [TravelBookingController::class, 'refundPassenger']); // TRAVEL-808/#6098

        // Vérification d'authenticité d'un billet (#8538) — LECTURE SEULE,
        // distincte de la consommation (check-in ci-dessous).
        Route::post('/tickets/verify', [TravelTicketController::class, 'verify']);

        // #8546 — recherche manuelle par référence (secours caméra
        // indisponible). LECTURE SEULE également : ne consomme jamais.
        Route::post('/tickets/lookup', [TravelTicketController::class, 'lookup']);

        // Check-in / embarquement (TRAVEL-317/#6047).
        Route::post('/tickets/{travelTicket}/check-in', [TravelTicketController::class, 'checkIn']);

        // Locations : véhicules + images (TRAVEL-319/#6049).
        Route::get('/rental-vehicles', [TravelRentalVehicleController::class, 'index']);
        Route::post('/rental-vehicles', [TravelRentalVehicleController::class, 'store']);
        Route::get('/rental-vehicles/{travelRentalVehicle}', [TravelRentalVehicleController::class, 'show']);
        Route::put('/rental-vehicles/{travelRentalVehicle}', [TravelRentalVehicleController::class, 'update']);
        Route::delete('/rental-vehicles/{travelRentalVehicle}', [TravelRentalVehicleController::class, 'destroy']);
        Route::get('/rental-vehicles/{travelRentalVehicle}/images', [TravelRentalVehicleController::class, 'images']);
        Route::post('/rental-vehicles/{travelRentalVehicle}/images', [TravelRentalVehicleController::class, 'storeImage']);
        Route::delete('/rental-vehicles/{travelRentalVehicle}/images/{travelRentalVehicleImage}', [TravelRentalVehicleController::class, 'destroyImage']);

        // Réservations de location (TRAVEL-320/#6050).
        Route::get('/rental-bookings', [TravelRentalBookingController::class, 'index']);
        Route::post('/rental-bookings', [TravelRentalBookingController::class, 'store']);
        Route::get('/rental-bookings/{travelRentalBooking}', [TravelRentalBookingController::class, 'show']);
        Route::post('/rental-bookings/{travelRentalBooking}/cancel', [TravelRentalBookingController::class, 'cancel']);

        // Fidélité voyageur (TRAVEL-811/#6101) — #7445 : une SEULE déclaration.
        // Les routes nommées passent avant le joker `/loyalty/{contact}`, et le
        // joker exclut les segments réservés : sans cela « account », « entries »,
        // « rewards » ou « redeem » étaient capturés comme identifiant de contact
        // (et le paramètre était typé `int`, d'où un 500).
        Route::post('/loyalty/opt-in', [TravelLoyaltyController::class, 'optIn']);
        Route::post('/loyalty/opt-out', [TravelLoyaltyController::class, 'optOut']);
        Route::get('/loyalty/account', [TravelLoyaltyController::class, 'account']);
        Route::get('/loyalty/entries', [TravelLoyaltyController::class, 'entries']);
        Route::get('/loyalty/rewards', [TravelLoyaltyController::class, 'rewards']);
        Route::post('/loyalty/rewards', [TravelLoyaltyController::class, 'storeReward']);
        Route::post('/loyalty/redeem', [TravelLoyaltyController::class, 'redeemReward']);
        Route::post('/loyalty/{contact}/redeem', [TravelLoyaltyController::class, 'redeemPoints']);
        Route::get('/loyalty/{contact}', [TravelLoyaltyController::class, 'balance'])
            ->where('contact', '^(?!opt-in$|opt-out$|account$|entries$|rewards$|redeem$).+$');

        // Politiques d'annulation configurables (TRAVEL-813/#6103).
        Route::get('/cancellation-policies', [TravelCancellationPolicyController::class, 'index']);
        Route::post('/cancellation-policies', [TravelCancellationPolicyController::class, 'store']);
        Route::put('/cancellation-policies/{travelCancellationPolicy}', [TravelCancellationPolicyController::class, 'update']);
        Route::delete('/cancellation-policies/{travelCancellationPolicy}', [TravelCancellationPolicyController::class, 'destroy']);

        // Clés API transporteurs (TRAVEL-807/#6086).
        Route::post('/partner-keys', [TravelPartnerController::class, 'storePartnerKey']);
        Route::delete('/partner-keys/{travelCarrierApiKey}', [TravelPartnerController::class, 'revokePartnerKey']);

        // Clés API de lecture distributeurs (TRAVEL-DISTRIBUTION/#7641) —
        // gérées par le tenant (policy principal/rh), token affiché une fois.
        Route::get('/distributor-keys', [TravelDistributorKeyController::class, 'index']);
        Route::post('/distributor-keys', [TravelDistributorKeyController::class, 'store']);
        Route::post('/distributor-keys/{travelDistributorKey}/rotate', [TravelDistributorKeyController::class, 'rotate']);
        Route::post('/distributor-keys/{travelDistributorKey}/revoke', [TravelDistributorKeyController::class, 'revoke']);

        // Taux de conversion multi-devise (TRAVEL-805/#6096).
        Route::get('/currency-rates', [TravelCurrencyRateController::class, 'index']);
        Route::post('/currency-rates', [TravelCurrencyRateController::class, 'store']);
        Route::get('/currency-rates/convert', [TravelCurrencyRateController::class, 'convert']);
        Route::get('/currency-rates/{travelCurrencyRate}', [TravelCurrencyRateController::class, 'show']);
        Route::put('/currency-rates/{travelCurrencyRate}', [TravelCurrencyRateController::class, 'update']);

        // Devis & réservations de groupe (TRAVEL-803/#6094).
        Route::get('/quotes', [TravelQuoteController::class, 'index']);
        Route::post('/quotes', [TravelQuoteController::class, 'store']);
        Route::get('/quotes/{travelQuote}', [TravelQuoteController::class, 'show']);
        Route::post('/quotes/{travelQuote}/book', [TravelQuoteController::class, 'book']);

        // Allers-retours combinés (TRAVEL-802/#6093).
        Route::post('/round-trips', [TravelRoundTripController::class, 'store']);
        Route::get('/round-trips/{travelRoundTrip}', [TravelRoundTripController::class, 'show']);

        // Hôtels + chambres (TRAVEL-321/#6051).
        Route::get('/hotels', [TravelHotelController::class, 'index']);
        Route::post('/hotels', [TravelHotelController::class, 'store']);
        Route::get('/hotels/{travelHotel}', [TravelHotelController::class, 'show']);
        Route::put('/hotels/{travelHotel}', [TravelHotelController::class, 'update']);
        Route::delete('/hotels/{travelHotel}', [TravelHotelController::class, 'destroy']);
        Route::get('/hotels/{travelHotel}/rooms', [TravelHotelController::class, 'rooms']);
        Route::post('/hotels/{travelHotel}/rooms', [TravelHotelController::class, 'storeRoom']);
        Route::put('/hotels/{travelHotel}/rooms/{travelHotelRoom}', [TravelHotelController::class, 'updateRoom']);
        Route::delete('/hotels/{travelHotel}/rooms/{travelHotelRoom}', [TravelHotelController::class, 'destroyRoom']);

        // M4 — inventaire hôtelier PAR DATE + réservations (contrôle de
        // surréservation). Le catalogue seul ne permettait pas de vendre une
        // nuit : `rooms_total`/`rooms_booked` par (chambre, date) portent
        // désormais la disponibilité, et `BookHotelRoomAction` verrouille les
        // nuits avant de décider (409 si une nuit manque).
        Route::get('/hotels/{travelHotel}/rooms/{travelHotelRoom}/inventory', [TravelHotelController::class, 'inventory']);
        Route::put('/hotels/{travelHotel}/rooms/{travelHotelRoom}/inventory', [TravelHotelController::class, 'updateInventory']);
        Route::get('/hotels/{travelHotel}/rooms/{travelHotelRoom}/bookings', [TravelHotelController::class, 'bookings']);
        Route::post('/hotels/{travelHotel}/rooms/{travelHotelRoom}/bookings', [TravelHotelController::class, 'storeBooking']);

        // Formulaire de contact → lead CRM (TRAVEL-416/#6068) — publication
        // asynchrone de l'événement travel.contact.submitted.v1 (outbox).
        Route::post('/contact', [TravelContactController::class, 'store']);

        // Générateur de lien public signé (TRAVEL-913/#6425) — manager
        // uniquement (hasManagerRole principal/rh/manager), lien valable
        // expires_in_hours (1..168, défaut 24).
        Route::post('/public-contact-link', [TravelPublicContactLinkController::class, 'store']);

    });

// ── Formulaire de contact PUBLIC (TRAVEL-913/#6425) — hors groupe auth :
// URL signée (pattern restaurant/public/*, RESTO-805) — le `company` est un
// paramètre signé (forger un lien pour un autre tenant est impossible) ;
// throttle dédié anti-spam.
Route::post('/travel/public/contact', [TravelPublicContactController::class, 'store'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('travel.public.contact.store');

// ── API entrante transporteurs (TRAVEL-807/#6086) — hors auth:sanctum : le
// transporteur s'authentifie par sa clé API (header X-Partner-Key), le
// middleware travel.partner pose le contexte tenant. Idempotence par clé
// externe (external_ref), lot borné (200/200).
Route::middleware(['throttle:api', 'travel.partner'])
    ->prefix('travel/partner')
    ->group(function (): void {
        // TRAVEL-807/#6086 : API entrante transporteurs — sync uniquement.
        // (Les rapports TravelReportController exigent un Employee auth:sanctum
        // + policy travel.reports — surfaces internes, pas partner.)
        Route::post('/sync', [TravelPartnerController::class, 'sync']);
    });

// ── Surface de LECTURE distributeurs (TRAVEL-DISTRIBUTION/#7641) — hors
// auth:sanctum : le distributeur s'authentifie par sa clé (header
// X-Distributor-Key), le middleware travel.distributor:<scope> pose le
// contexte tenant, vérifie le scope de lecture (fail-closed) et trace
// l'usage. Rate limit dédié 60/min par IP (même posture que le formulaire
// public TRAVEL-913).
Route::middleware(['throttle:60,1'])
    ->prefix('travel/distributor')
    ->group(function (): void {
        Route::get('/catalog', [TravelDistributorReadController::class, 'catalog'])
            ->middleware('travel.distributor:catalog.read');
        Route::get('/bookings/{reference}', [TravelDistributorReadController::class, 'booking'])
            ->middleware('travel.distributor:bookings.read');
    });

// ── Boutique en ligne (TRAVEL-401..404/#6053..#6056), PDV (TRAVEL-301/#6031),
// corporate, articles, quiz & adverts — surfaces INTERNES du portail tenant
// (auth:sanctum). Groupe principal restauré (le fold-merge avait fait tomber
// ces routes sous le groupe transporteur travel/partner — leçon train #6817).
Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'module.travelagency'])
    ->prefix('travel')
    ->group(function (): void {
        // Rapports d'exploitation (TRAVEL-401..404/#6053..#6056) — internes.
        Route::get('/reports/sales', [TravelReportController::class, 'sales']);
        Route::get('/reports/occupancy', [TravelReportController::class, 'occupancy']);
        Route::get('/reports/revenue', [TravelReportController::class, 'revenue']);
        Route::get('/reports/cancellations', [TravelReportController::class, 'cancellations']);
        Route::get('/reports/dashboard', [TravelReportController::class, 'dashboard']);
        // #8545 — vue consolidée par agence (ventilation + ligne « sans agence »).
        Route::get('/reports/offices', [TravelReportController::class, 'offices']);

        // #10247 (TRAVEL-MGR) — surface de PILOTAGE du responsable : cockpit
        // actionnable, performance de l'équipe et fiche client 360. Lectures
        // agrégées bornées au tenant, gardées par `travel.reports`.
        Route::get('/manager/overview', [TravelManagerController::class, 'overview']);
        Route::get('/manager/team', [TravelManagerController::class, 'team']);
        Route::get('/manager/customers', [TravelManagerController::class, 'customers']);
        Route::post('/reports/export', [TravelExportController::class, 'store']);
        Route::get('/reports/export/{travelExportAsset}', [TravelExportController::class, 'show']);

        // Webhooks sortants (TRAVEL-7xx). Le controller et les FormRequests
        // existaient mais AUCUNE route ne les exposait : la surface entiere
        // repondait 405 alors que les tests et la doc la decrivent (#8396).
        Route::get('/webhook-subscriptions', [TravelWebhookSubscriptionController::class, 'index']);
        Route::post('/webhook-subscriptions', [TravelWebhookSubscriptionController::class, 'store']);
        Route::get('/webhook-subscriptions/{travelWebhookSubscription}', [TravelWebhookSubscriptionController::class, 'show']);
        Route::put('/webhook-subscriptions/{travelWebhookSubscription}', [TravelWebhookSubscriptionController::class, 'update']);
        Route::delete('/webhook-subscriptions/{travelWebhookSubscription}', [TravelWebhookSubscriptionController::class, 'destroy']);
        Route::get('/quizzes', [TravelQuizController::class, 'index']);
        Route::post('/quizzes', [TravelQuizController::class, 'store']);
        Route::get('/quizzes/{travelQuiz}', [TravelQuizController::class, 'show']);
        Route::put('/quizzes/{travelQuiz}', [TravelQuizController::class, 'update']);
        Route::delete('/quizzes/{travelQuiz}', [TravelQuizController::class, 'destroy']);
        Route::get('/quizzes/{travelQuiz}/questions', [TravelQuizController::class, 'questionsIndex']);
        Route::post('/quizzes/{travelQuiz}/questions', [TravelQuizController::class, 'storeQuestion']);
        Route::put('/quizzes/{travelQuiz}/questions/{travelQuizQuestion}', [TravelQuizController::class, 'updateQuestion']);
        Route::delete('/quizzes/{travelQuiz}/questions/{travelQuizQuestion}', [TravelQuizController::class, 'destroyQuestion']);
        Route::post('/quizzes/{travelQuiz}/participate', [TravelQuizController::class, 'participate']);
        Route::get('/quizzes/{travelQuiz}/participations', [TravelQuizController::class, 'participations']);
        Route::get('/tourist-sites', [TravelTouristSiteController::class, 'index']);
        Route::post('/tourist-sites', [TravelTouristSiteController::class, 'store']);
        // #9676 — la route statique `search` DOIT être déclarée avant la route
        // paramétrée `{travelTouristSite}` : sinon Laravel la capture et passe la
        // chaîne "search" au route-model-binding comme un id bigint (500).
        Route::get('/tourist-sites/search', [TravelTouristSiteController::class, 'search']);
        Route::get('/tourist-sites/{travelTouristSite}', [TravelTouristSiteController::class, 'show']);
        Route::put('/tourist-sites/{travelTouristSite}', [TravelTouristSiteController::class, 'update']);
        Route::delete('/tourist-sites/{travelTouristSite}', [TravelTouristSiteController::class, 'destroy']);
        Route::get('/advert-types', [TravelAdvertTypeController::class, 'index']);
        Route::post('/advert-types', [TravelAdvertTypeController::class, 'store']);
        Route::put('/advert-types/{travelAdvertType}', [TravelAdvertTypeController::class, 'update']);
        Route::delete('/advert-types/{travelAdvertType}', [TravelAdvertTypeController::class, 'destroy']);
        Route::get('/advert-positions', [TravelAdvertPositionController::class, 'index']);
        Route::post('/advert-positions', [TravelAdvertPositionController::class, 'store']);
        Route::put('/advert-positions/{travelAdvertPosition}', [TravelAdvertPositionController::class, 'update']);
        Route::delete('/advert-positions/{travelAdvertPosition}', [TravelAdvertPositionController::class, 'destroy']);
        Route::get('/advert-prices', [TravelAdvertPriceController::class, 'index']);
        Route::post('/advert-prices', [TravelAdvertPriceController::class, 'store']);
        Route::put('/advert-prices/{travelAdvertPrice}', [TravelAdvertPriceController::class, 'update']);
        Route::delete('/advert-prices/{travelAdvertPrice}', [TravelAdvertPriceController::class, 'destroy']);
        // Annonces payantes (TRAVEL-907/908, #6110/#6111) — issue #7398 : une
        // seule déclaration par couple (verbe, URI) ; les alias périmés
        // (`indexAdverts`, `storeAdvert`, `showAdvert`, `payAdvert`,
        // `renewAdvert`, `validateAd`, `indexManage`) pointaient vers des
        // méthodes inexistantes. `/adverts/manage` est déclaré AVANT
        // `/adverts/{travelAdvert}` pour ne pas être capturé comme identifiant
        // d'annonce (404 sur l'écran de modération).
        Route::get('/adverts/manage', [TravelAdvertController::class, 'manageIndex']);
        Route::get('/adverts', [TravelAdvertController::class, 'index']);
        Route::post('/adverts', [TravelAdvertController::class, 'store']);
        Route::get('/adverts/{travelAdvert}', [TravelAdvertController::class, 'show']);
        Route::post('/adverts/{travelAdvert}/pay', [TravelAdvertController::class, 'pay']);
        Route::post('/adverts/{travelAdvert}/validate', [TravelAdvertController::class, 'validateAdvert']);
        Route::post('/adverts/{travelAdvert}/reject', [TravelAdvertController::class, 'reject']);
        Route::post('/adverts/{travelAdvert}/renew', [TravelAdvertController::class, 'renew']);
        Route::delete('/adverts/{travelAdvert}', [TravelAdvertController::class, 'destroyAdvert']);
        Route::get('/articles', [TravelArticleController::class, 'index']);
        Route::post('/articles', [TravelArticleController::class, 'store']);
        Route::get('/articles/{travelArticle}', [TravelArticleController::class, 'show']);
        Route::put('/articles/{travelArticle}', [TravelArticleController::class, 'update']);
        Route::post('/articles/{travelArticle}/moderate', [TravelArticleController::class, 'moderate']);
        Route::delete('/articles/{travelArticle}', [TravelArticleController::class, 'destroy']);
        Route::get('/article-categories', [TravelArticleController::class, 'indexCategories']);
        Route::post('/article-categories', [TravelArticleController::class, 'storeCategory']);
        Route::get('/comments', [TravelCommentController::class, 'index']);
        Route::post('/comments', [TravelCommentController::class, 'store']);
        Route::post('/comments/{travelComment}/moderate', [TravelCommentController::class, 'moderate']);
        Route::post('/comments/{travelComment}/report', [TravelCommentController::class, 'report']);
        Route::delete('/comments/{travelComment}', [TravelCommentController::class, 'destroy']);
        Route::post('/articles/{travelArticle}/like', [TravelEngagementController::class, 'like']);
        Route::post('/articles/{travelArticle}/unlike', [TravelEngagementController::class, 'unlike']);
        Route::post('/articles/{travelArticle}/share', [TravelEngagementController::class, 'share']);
        Route::post('/articles/{travelArticle}/rate', [TravelEngagementController::class, 'rate']);
        Route::get('/articles/{travelArticle}/engagement', [TravelEngagementController::class, 'aggregates']);
        Route::get('/tickets/{travelTicket}/pdf', [TravelTicketController::class, 'pdf']);
        // #8544 — historique des impressions (émission + réimpressions).
        Route::get('/tickets/{travelTicket}/print-events', [TravelTicketController::class, 'printHistory']);
        Route::post('/tickets/{travelTicket}/revoke', [TravelTicketController::class, 'revoke']);
        // GET /reports/export (sync legacy) supprimé — le flux canonique est POST /reports/export (asset async, TravelExportController@store).
        // #9098 — `GET`/`POST /webhook-subscriptions` étaient déclarés DEUX fois
        // dans ce même groupe (ici, puis plus bas) : Laravel ne conserve que la
        // dernière déclaration, la première implémentation était inatteignable.
        // Déclaration canonique unique conservée dans le bloc « webhooks
        // sortants » plus haut (#8396), ou figure aussi desormais le `DELETE`.
        // Le redeclarer ici creait une SECONDE declaration de
        // `DELETE /travel/webhook-subscriptions/{...}` dans le MEME groupe,
        // ce que `RouteCollisionGuardTest` refuse.
        Route::get('/cancellation-policies/{travelCancellationPolicy}', [TravelCancellationPolicyController::class, 'show']);
        // #7445 — ce second bloc redéclarait les routes de fidélité, dont
        // `/loyalty/redeem` vers une méthode exigeant un paramètre de route
        // absent : la dernière déclaration gagnant chez Laravel, l'échange de
        // points répondait 500. Déclaration canonique unique dans le bloc
        // « réseau & contenu ».
        Route::post('/mobile/sync', [TravelMobileSyncController::class, 'sync']);
        Route::get('/public-shop-token', [TravelPublicShopController::class, 'token']);
        Route::post('/public-shop-token/rotate', [TravelPublicShopController::class, 'rotateToken']);
        Route::post('/pdv/session/open', [TravelPdvController::class, 'open']);
        Route::get('/pdv/session/current', [TravelPdvController::class, 'current']);
        Route::post('/pdv/session/close', [TravelPdvController::class, 'close']);
        Route::get('/pdv/receipts/{booking}', [TravelPdvController::class, 'receipt']);
        Route::get('/shop/connections', [TravelConnectionController::class, 'search']);
        Route::post('/shop/connections/book', [TravelConnectionController::class, 'book']);
        Route::get('/shop/trips', [TravelShopController::class, 'search']);
        Route::get('/shop/trips/{travelTrip}', [TravelShopController::class, 'show']);
        Route::post('/shop/bookings', [TravelShopController::class, 'storeBooking']);
        Route::get('/shop/bookings/{reference}', [TravelShopController::class, 'track']);
        Route::post('/shop/bookings/{reference}/cancel', [TravelShopController::class, 'cancel']);
        Route::post('/payments/initiate', [TravelPaymentController::class, 'initiate']);
        Route::get('/payments/{travelPayment}', [TravelPaymentController::class, 'show']);
        Route::post('/payments/{travelPayment}/verify', [TravelPaymentController::class, 'verify']);
        Route::post('/payments/{travelPayment}/refund', [TravelPaymentController::class, 'refund']);
        Route::get('/corporate-accounts', [TravelCorporateController::class, 'indexAccounts']);
        Route::post('/corporate-accounts', [TravelCorporateController::class, 'storeAccount']);
        Route::put('/corporate-accounts/{account}', [TravelCorporateController::class, 'updateAccount']);
        Route::get('/corporate-quotes', [TravelCorporateController::class, 'indexQuotes']);
        Route::post('/corporate-quotes', [TravelCorporateController::class, 'storeQuote']);
        Route::post('/corporate-quotes/{quote}/accept', [TravelCorporateController::class, 'acceptQuote']);
        Route::post('/corporate-quotes/{quote}/cancel', [TravelCorporateController::class, 'cancelQuote']);
        // #9098 — ce bloc redéclarait 15 routes déjà déclarées plus haut dans le
        // MÊME groupe `travel` (articles, commentaires, engagement, quiz) : la
        // dernière déclaration gagnant chez Laravel, les premières étaient
        // inatteignables. Pire, `/articles/{travelArticle}/engagement` divergeait
        // (`aggregates` ici, `summary` plus bas) — le contrat réellement servi
        // dépendait de l'ordre du fichier. Déclarations canoniques uniques
        // conservées dans le bloc « réseau & contenu » ; ne restent ici que les
        // routes qui n'y figurent pas.
        Route::get('/categories', [TravelArticleController::class, 'indexCategories']);
        Route::post('/categories', [TravelArticleController::class, 'storeCategory']);
        Route::put('/categories/{category}', [TravelArticleController::class, 'updateCategory']);
        Route::delete('/categories/{category}', [TravelArticleController::class, 'destroyCategory']);
        Route::post('/articles/{travelArticle}/publish', [TravelArticleController::class, 'publish']);
        // #8396 — même défaut que dans le groupe `community` : `{article}`
        // côté route, `$travelArticle`/`$travelComment` côté contrôleur. Les
        // noms de paramètres doivent coïncider pour la liaison implicite.
        Route::get('/articles/{travelArticle}/comments', [TravelCommentController::class, 'index']);
        Route::post('/articles/{travelArticle}/comments', [TravelCommentController::class, 'store']);
        Route::post('/comments/{travelComment}/approve', [TravelCommentController::class, 'approve']);
        Route::post('/comments/{travelComment}/reject', [TravelCommentController::class, 'reject']);
        Route::post('/quizzes/{travelQuiz}/publish', [TravelQuizController::class, 'publish']);
        Route::delete('/quiz-questions/{travelQuizQuestion}', [TravelQuizController::class, 'destroyQuestion']);
        Route::get('/quizzes/{travelQuiz}/results', [TravelQuizController::class, 'results']);
        // #9098 (suite) — `PUT`/`DELETE /tourist-sites/{...}` etaient declares ici
        // ET dans le bloc « reseau & contenu » plus haut (l. 375-376) : seconde
        // declaration inatteignable, rejetee par `RouteCollisionGuardTest`.
        // Declaration canonique unique conservee plus haut.

        // ── Alias /travel/community/* rétro-compatibles pour la suite Feature (#8127) ──
        Route::prefix('community')->group(function (): void {
            Route::get('/categories', [TravelArticleController::class, 'indexCategories']);
            Route::post('/categories', [TravelArticleController::class, 'storeCategory']);
            Route::put('/categories/{category}', [TravelArticleController::class, 'updateCategory']);
            Route::delete('/categories/{category}', [TravelArticleController::class, 'destroyCategory']);

            Route::get('/articles', [TravelArticleController::class, 'index']);
            Route::post('/articles', [TravelArticleController::class, 'store']);
            Route::get('/articles/{travelArticle}', [TravelArticleController::class, 'show']);
            Route::put('/articles/{travelArticle}', [TravelArticleController::class, 'update']);
            Route::delete('/articles/{travelArticle}', [TravelArticleController::class, 'destroy']);
            Route::post('/articles/{travelArticle}/publish', [TravelArticleController::class, 'publish']);
            Route::post('/articles/{travelArticle}/moderate', [TravelArticleController::class, 'moderate']);

            // #8396 — le paramètre de route était `{article}` alors que le
            // contrôleur injecte `TravelArticle $travelArticle`. La liaison
            // implicite se fait par NOM de paramètre : `$travelArticle` restait
            // vide et Laravel renvoyait 404 pour tout identifiant valide. Le
            // nom doit correspondre à celui du contrôleur.
            Route::get('/articles/{travelArticle}/comments', [TravelCommentController::class, 'index']);
            Route::post('/articles/{travelArticle}/comments', [TravelCommentController::class, 'store']);
            Route::delete('/comments/{travelComment}', [TravelCommentController::class, 'destroy']);
            Route::post('/comments/{travelComment}/approve', [TravelCommentController::class, 'approve']);
            Route::post('/comments/{travelComment}/reject', [TravelCommentController::class, 'reject']);
            Route::post('/comments/{travelComment}/report', [TravelCommentController::class, 'report']);

            Route::post('/articles/{travelArticle}/like', [TravelEngagementController::class, 'like']);
            Route::post('/articles/{travelArticle}/unlike', [TravelEngagementController::class, 'unlike']);
            Route::post('/articles/{travelArticle}/share', [TravelEngagementController::class, 'share']);
            Route::post('/articles/{travelArticle}/rate', [TravelEngagementController::class, 'rate']);
            Route::get('/articles/{travelArticle}/engagement', [TravelEngagementController::class, 'summary']);

            Route::get('/quizzes/{travelQuiz}', [TravelQuizController::class, 'show']);
            Route::post('/quizzes/{travelQuiz}/publish', [TravelQuizController::class, 'publish']);
            Route::get('/quizzes/{travelQuiz}/questions', [TravelQuizController::class, 'questionsIndex']);
            Route::post('/quizzes/{travelQuiz}/questions', [TravelQuizController::class, 'storeQuestion']);
            Route::delete('/quiz-questions/{travelQuizQuestion}', [TravelQuizController::class, 'destroyQuestion']);
            Route::post('/quizzes/{travelQuiz}/participate', [TravelQuizController::class, 'participate']);
            Route::get('/quizzes/{travelQuiz}/results', [TravelQuizController::class, 'results']);

            Route::post('/tourist-sites', [TravelTouristSiteController::class, 'store']);
            Route::get('/tourist-sites/search', [TravelTouristSiteController::class, 'search']);
            Route::put('/tourist-sites/{travelTouristSite}', [TravelTouristSiteController::class, 'update']);
            Route::delete('/tourist-sites/{travelTouristSite}', [TravelTouristSiteController::class, 'destroy']);
        });

        Route::get('/contacts', [TravelCustomerContactController::class, 'index']);
        // #8396 — PATCH/PUT `/consent` (contrat `{channel, given}`, un canal)
        // étaient branchés sur `updateConsent` (le bulk `{*_consent_given}`) :
        // le corps était ignoré, la réponse renvoyait `channel: null` et un
        // canal inconnu passait en 200 au lieu de 422. Le POST documenté du
        // bulk n'existait pas du tout (405).
        Route::patch('/contacts/{travelCustomerContact}/consent', [TravelCustomerContactController::class, 'updateConsentChannel'])->whereNumber('travelCustomerContact');
        Route::put('/contacts/{travelCustomerContact}/consent', [TravelCustomerContactController::class, 'updateConsentChannel'])->whereNumber('travelCustomerContact');
        Route::post('/contacts/{travelCustomerContact}/consent', [TravelCustomerContactController::class, 'updateConsent'])->whereNumber('travelCustomerContact');
        Route::post('/contacts/{travelCustomerContact}/notify', [TravelCustomerContactController::class, 'notify']);
    });
