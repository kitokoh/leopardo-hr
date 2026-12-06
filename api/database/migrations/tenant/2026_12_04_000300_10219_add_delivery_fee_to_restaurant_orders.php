<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10219 (RESTO-PUB-03) - Frais de livraison sur la commande publique.
 *
 * `restaurant_delivery_zones` portait deja `fee_minor` et `min_order_minor`,
 * mais `CreateOnlineOrderAction` creait la commande avec `zone_id = null` en
 * dur et `BillCalculator` n'avait aucune notion de frais : le total public ne
 * les incluait jamais.
 *
 * - `restaurant_orders.delivery_fee_minor` : frais figes a la commande (un
 *   changement de tarif de zone ne reecrit pas une commande passee) ;
 * - `restaurant_orders.payment_on_delivery` : #10220, reglement attendu a la
 *   remise (aucun paiement fantome avant l'encaissement reel).
 *
 * Tenant-scoped, sans FK, idempotente, `down()` complet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (schemaTableExists('restaurant_orders')) {
            if (! schemaHasColumn('restaurant_orders', 'delivery_fee_minor')) {
                Schema::table('restaurant_orders', function (Blueprint $table): void {
                    $table->unsignedInteger('delivery_fee_minor')->default(0)->after('discount_minor');
                });

                DB::statement("COMMENT ON COLUMN restaurant_orders.delivery_fee_minor IS 'Frais de livraison figes a la commande, en minor units (RESTO-PUB-03/#10219).';");
            }

            if (! schemaHasColumn('restaurant_orders', 'payment_on_delivery')) {
                Schema::table('restaurant_orders', function (Blueprint $table): void {
                    $table->boolean('payment_on_delivery')->default(false)->after('delivery_fee_minor');
                });

                DB::statement("COMMENT ON COLUMN restaurant_orders.payment_on_delivery IS 'Reglement attendu a la remise - aucun paiement enregistre avant encaissement (RESTO-PUB-04/#10220).';");
            }
        }
    }

    public function down(): void
    {
        if (schemaTableExists('restaurant_orders')) {
            if (schemaHasColumn('restaurant_orders', 'payment_on_delivery')) {
                Schema::table('restaurant_orders', function (Blueprint $table): void {
                    $table->dropColumn('payment_on_delivery');
                });
            }

            if (schemaHasColumn('restaurant_orders', 'delivery_fee_minor')) {
                Schema::table('restaurant_orders', function (Blueprint $table): void {
                    $table->dropColumn('delivery_fee_minor');
                });
            }
        }
    }
};
