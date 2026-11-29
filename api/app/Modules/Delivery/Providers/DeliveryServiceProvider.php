<?php

declare(strict_types=1);

namespace App\Modules\Delivery\Providers;

use App\Core\Solutions\SolutionCatalogue;
use App\Events\ProductionReleased;
use App\Events\RetailOnlineOrderConfirmed;
use App\Modules\Delivery\Application\Listeners\CreateDeliveryForProductionReleased;
use App\Modules\Delivery\Application\Listeners\CreateDeliveryForRetailOnlineOrder;
use App\Modules\Delivery\Console\Commands\CloseDeliveryRouteCommand;
use App\Modules\Delivery\Console\Commands\ExportDeliveryReportCommand;
use App\Modules\Delivery\Console\Commands\ReplayDeliveryDlqCommand;
use App\Modules\Delivery\Domain\Contracts\DeliveryAccountingContract;
use App\Modules\Delivery\Domain\Contracts\DeliveryRepositoryInterface;
use App\Modules\Delivery\Domain\Contracts\RecipientMessageContract;
use App\Modules\Delivery\Domain\Manifests\DeliveryManifest;
use App\Modules\Delivery\Domain\Models\DeliveryEvent;
use App\Modules\Delivery\Infrastructure\Repositories\DeliveryRepository;
use App\Modules\Delivery\Infrastructure\Services\DeliveryNotificationService;
use App\Modules\Delivery\Infrastructure\Services\EloquentPublicDeliveryStatusProvider;
use App\Modules\Delivery\Infrastructure\Services\LoggingDeliveryAccountingAdapter;
use App\Modules\Delivery\Infrastructure\Services\LoggingRecipientMessageAdapter;
use App\Shared\Contracts\Delivery\PublicDeliveryStatusProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Provider du module Delivery (BC-26 DELIVERY).
 *
 * Fondations du module de livraison dernier-kilomètre générique
 * (DELIVERY-101, issue #6282) : module DDD conforme aux conventions
 * (api/stubs/module-template), porte d'entrée de l'outillage opérationnel de
 * la livraison (colis/livraisons, tournées, livreurs, POD, tracking, COD,
 * rapports) pour tout tenant qui livre (agence, restaurant, retail,
 * e-commerce, CRM, pharmacie).
 *
 * `register()` enregistre les ports & adapters du module (contrats →
 * implémentations) et le manifest de solution ; les Policies métier seront
 * enregistrées dans `boot()` au fil des lots API (épics 2xx).
 *
 * L'activation par tenant passe par le feature flag `delivery`
 * (companies.features) — voir EnsureDeliveryModuleMiddleware (DELIVERY-101)
 * et la spec SOLUTION_DELIVERY.md.
 */
class DeliveryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // BOS-014 (#8201) — le manifest (contrat Core v2) est enregistré au
        // catalogue central des solutions (clé d'allowlist `delivery`) :
        // activation par `SolutionActivator`, installation des permissions
        // déclarées (BOS-013). Fin du singleton de contrat local (#7220-bis).
        if (! $this->app->bound(SolutionCatalogue::class)) {
            $this->app->singleton(SolutionCatalogue::class, static fn (): SolutionCatalogue => new SolutionCatalogue);
        }

        $this->app->resolving(SolutionCatalogue::class, function (SolutionCatalogue $catalogue): void {
            $catalogue->register('delivery', static fn (): DeliveryManifest => new DeliveryManifest);
        });

        // Ports & adapters de persistance (DELIVERY-2xx) : les implémentations
        // Eloquent seront résolues en singleton derrière leur contrat,
        // conformément au pattern CrmLeadRepository / RestaurantOrderRepository.

        // Ports & adapters de persistance (DELIVERY-201/#6285) : les
        // implémentations Eloquent sont résolues en singleton derrière leur
        // contrat, conformément au pattern CrmLeadRepository /
        // RestaurantOrderRepository.
        $this->app->singleton(DeliveryRepositoryInterface::class, DeliveryRepository::class);

        // Contrat BC-08 (DELIVERY-205/#6289) : posting comptable des
        // encaissements COD — seam journalisé tant que les écritures
        // source-référencées ne sont pas branchées.
        $this->app->singleton(DeliveryAccountingContract::class, LoggingDeliveryAccountingAdapter::class);

        // Contrat BC-13 COMMS (DELIVERY-206/#6290) : envoi destinataire externe
        // — seam journalisé (PII hachée) tant que les providers ne sont pas
        // branchés sur les destinataires externes.
        $this->app->singleton(RecipientMessageContract::class, LoggingRecipientMessageAdapter::class);

        // Port PUBLIC lecture seule (#7811) : le suivi public marketplace
        // (module Retail) lit l'état de la livraison de SA commande via ce
        // contrat Shared — jamais de requête directe sur les tables Delivery.
        $this->app->singleton(PublicDeliveryStatusProvider::class, EloquentPublicDeliveryStatusProvider::class);

        // #8004 — Laravel n'auto-découvre QUE `app/Console/Commands` : les
        // commandes du module DOIVENT être listées ici, sinon `artisan` répond
        // « Command not found » (même piège que #7420/#5729). `delivery:close-route`,
        // `delivery:export-report` et `delivery:replay-dlq` sont exercées par
        // DeliveryAsyncTest.
        $this->commands([
            CloseDeliveryRouteCommand::class,
            ExportDeliveryReportCommand::class,
            ReplayDeliveryDlqCommand::class,
        ]);
    }

    public function boot(): void
    {
        // Notifications destinataire (DELIVERY-206/#6290) : chaque événement de
        // tracking inséré planifie la notification (outbox tenant-scoped) — le
        // listener ne tire QUE sur les inserts (l'idempotence des événements
        // garantit l'absence de doublons de notification).
        Event::listen('eloquent.created: '.DeliveryEvent::class, function (DeliveryEvent $event): void {
            app(DeliveryNotificationService::class)->scheduleForEvent($event);
        });

        // Handoff Leopardo Marché (#7811) : à la confirmation d'une commande
        // en ligne Retail, création automatique de la livraison BC-26
        // (source=retail_online, idempotente par unicité source_reference) —
        // intégration par événement, jamais d'import cross-module.
        Event::listen(RetailOnlineOrderConfirmed::class, CreateDeliveryForRetailOnlineOrder::class);

        // Handoff production (#10056) : a la validation d'un ordre de
        // production (qualite passee), creation de la livraison BC-26
        // (source=production, idempotente par unicité source_reference).
        // Production publie un fait, Delivery decide s'il livre.
        Event::listen(ProductionReleased::class, CreateDeliveryForProductionReleased::class);
    }
}
