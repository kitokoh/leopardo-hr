<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RESTO — adresse de livraison sur la commande (#10060).
 *
 * ## Le trou que cette migration ferme
 *
 * `restaurant_orders` acceptait `order_type = 'delivery'` depuis #6173, et
 * `RestaurantDelivery` savait suivre une course (pending -> assigned ->
 * out_for_delivery -> delivered). Mais la commande ne portait **aucune
 * adresse** : le livreur recevait une course sans destination, et le client
 * qui commandait en livraison depuis la page publique ne pouvait pas indiquer
 * ou se faire livrer. La livraison de nourriture n'etait donc pas executable
 * de bout en bout.
 *
 * ## Pourquoi sur la commande et pas sur la livraison
 *
 * L'adresse est une donnee de la COMMANDE : elle existe des la prise de
 * commande, avant qu'une course ne soit creee, et elle doit rester lisible si
 * la course est annulee puis recreee. La dupliquer sur `restaurant_deliveries`
 * creerait deux verites.
 *
 * Colonnes NULLABLE : une commande sur place ou a emporter n'a pas d'adresse,
 * et l'absence est un cas legitime.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_orders')) {
            return;
        }

        if (! Schema::hasColumn('restaurant_orders', 'delivery_address')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->text('delivery_address')->nullable()->after('note_redacted');
                $table->string('delivery_instructions', 500)->nullable()->after('delivery_address');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('restaurant_orders')) {
            return;
        }

        if (Schema::hasColumn('restaurant_orders', 'delivery_address')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->dropColumn(['delivery_address', 'delivery_instructions']);
            });
        }
    }
};
