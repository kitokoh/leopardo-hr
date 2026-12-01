<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BC-42 PRODUCTION (#10056) — adresse de livraison sur la demande de commande.
 *
 * ## Pourquoi cette colonne existe
 *
 * Le parcours du besoin va « jusqu'a la livraison et son suivi ». Or une
 * livraison BC-26 exige une adresse de destination (`dropoff_address` NOT
 * NULL). Sans adresse sur la demande, le passage de relais a Delivery ne
 * pouvait pas aboutir : l'evenement `ProductionReleased` partait, mais
 * personne ne pouvait creer la livraison.
 *
 * Les colonnes sont NULLABLE : une demande deja en base (ou une commande
 * retiree sur place) n'a pas d'adresse, et l'absence d'adresse est un cas
 * legitime — le listener ne cree alors aucune livraison, il ne fabrique pas
 * une adresse.
 *
 * Regle « une table, une migration » : ALTER dedie, idempotent, sans FK.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('production_order_requests')) {
            return;
        }

        if (! Schema::hasColumn('production_order_requests', 'delivery_address')) {
            Schema::table('production_order_requests', function (Blueprint $table): void {
                $table->text('delivery_address')->nullable()->after('customer_email');
                $table->string('delivery_city', 120)->nullable()->after('delivery_address');
                // Nature du bien livre : c'est ce qui distingue une livraison
                // de nourriture d'un colis B2B ou d'une commande B2C. Le
                // defaut `order` couvre le cas general d'un bien fabrique
                // livre a un client.
                $table->string('delivery_type', 20)->default('order')->after('delivery_city');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('production_order_requests')) {
            return;
        }

        if (Schema::hasColumn('production_order_requests', 'delivery_address')) {
            Schema::table('production_order_requests', function (Blueprint $table): void {
                $table->dropColumn(['delivery_address', 'delivery_city', 'delivery_type']);
            });
        }
    }
};
