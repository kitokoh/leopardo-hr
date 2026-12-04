<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #10166 — attribution du serveur sur la commande, socle de la répartition
 * des pourboires par collaborateur.
 *
 * ## Le trou que cette migration ferme
 *
 * `restaurant_order_payments.tip_minor` existe depuis #6174 et
 * `ClosePosSessionAction` additionne bien les pourboires d'une session. Mais
 * la commande ne portait **aucune référence à l'employé qui l'a servie** :
 * impossible de répondre à « combien de pourboires ai-je gagnés ce service ? »,
 * ni de répartir un pourboire par collaborateur. Le total existait, la
 * personne à qui il revient n'existait pas.
 *
 * ## Pourquoi sur la commande
 *
 * Le pourboire est attaché au PAIEMENT, mais le bénéficiaire est attaché au
 * SERVICE : c'est le serveur qui a porté la commande. Stocker l'employé sur la
 * commande (et non sur le paiement) garde une seule vérité, y compris quand
 * une commande est réglée en plusieurs fois.
 *
 * Colonne NULLABLE : les commandes historiques et les commandes publiques
 * (sans serveur) n'ont pas d'attribution — l'absence est un cas légitime, et
 * ces pourboires restent comptés dans le total « non attribué ».
 *
 * `employee_id` est une référence HR **par valeur, sans FK** (même convention
 * que `restaurant_delivery_riders.employee_id`, RESTO-211/#6176) : le module
 * restaurant ne dépend pas du schéma RH.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_orders')) {
            return;
        }

        if (! Schema::hasColumn('restaurant_orders', 'served_by_employee_id')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('served_by_employee_id')->nullable()->after('rider_id');
                $table->index(
                    ['company_id', 'served_by_employee_id'],
                    'restaurant_orders_company_served_by_idx',
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('restaurant_orders')) {
            return;
        }

        if (Schema::hasColumn('restaurant_orders', 'served_by_employee_id')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->dropIndex('restaurant_orders_company_served_by_idx');
                $table->dropColumn('served_by_employee_id');
            });
        }
    }
};
