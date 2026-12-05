<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10217 (RESTO-PUB-01) - Allergenes declares par produit.
 *
 * Le menu public n'exposait AUCUNE information d'allergene (`grep -ri allergen`
 * sur le module RestaurantManager et ses migrations ne renvoyait rien), alors
 * que c'est une obligation legale dans de nombreux pays (INCO 1169/2011 en UE,
 * FALCPA aux Etats-Unis) et un motif de refus de commande pour un client
 * allergique.
 *
 * `allergen_code` est un code du referentiel figé cote PHP
 * (`RestaurantAllergen`), jamais un texte libre : un libelle non traduit ne
 * peut pas entrer en base. `presence` distingue « contient » de « traces
 * eventuelles ».
 *
 * Tenant-scoped, sans FK, idempotente, `down()` complet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('restaurant_product_allergens')) {
            Schema::create('restaurant_product_allergens', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('product_id');
                $table->string('allergen_code', 40);
                $table->string('presence', 20)->default('contains');

                $table->timestamps();

                $table->unique(
                    ['company_id', 'product_id', 'allergen_code'],
                    'restaurant_product_allergens_company_product_code_unique',
                );
                $table->index(
                    ['company_id', 'product_id'],
                    'restaurant_product_allergens_company_product_idx',
                );
            });

            DB::statement("COMMENT ON TABLE restaurant_product_allergens IS 'Allergenes declares par produit - code du referentiel figé, presence contains|may_contain (RESTO-PUB-01/#10217).';");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_product_allergens');
    }
};
