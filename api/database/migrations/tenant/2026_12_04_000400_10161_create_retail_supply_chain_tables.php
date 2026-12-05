<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10161 (BC-17 RETAIL) — chaine d'approvisionnement du module stock.
 *
 * L'audit a releve que la verticale Retail — la verticale GENERIQUE — etait
 * la seule a ne pas avoir ce que RestaurantManager possede depuis #6170 :
 * fournisseurs, unites, bons de commande, receptions et inventaires
 * physiques. Un responsable ne pouvait donc ni commander, ni tracer l'origine
 * d'une entree, ni compter son stock autrement qu'a la main.
 *
 * Tables ajoutees (toutes tenant-scoped, sans FK — conventions migrations
 * tenant §2.6, pattern #6170) :
 *
 *  - `retail_suppliers` : fournisseurs (nom indexe par tenant, statut) ;
 *  - `retail_units` : referentiel d'unites (code unique par tenant) ;
 *  - `retail_purchase_orders` : bons de commande (reference unique par
 *    tenant, statut draft|ordered|partially_received|received|cancelled) ;
 *  - `retail_purchase_order_items` : lignes (quantite, prix unitaire) ;
 *  - `retail_receivings` : receptions (reference unique par tenant) ;
 *  - `retail_receiving_items` : lignes recues (quantite, cout unitaire) ;
 *  - `retail_inventory_counts` : sessions de comptage (draft|submitted|approved) ;
 *  - `retail_inventory_count_items` : lignes comptees (attendu, compte, ecart).
 *
 * Colonnes ajoutees :
 *  - `retail_products.unit_id` + `pack_size` : conditionnement (1 carton =
 *    N unites de base) — l'unite etait un simple varchar libre ;
 *  - `retail_inventory_movements.supplier_id` + `document_ref` : rattachement
 *    d'une entree `purchase` a son fournisseur et a son bon de livraison.
 *
 * Idempotente (`schemaTableExists` / `hasColumn`) + `down()` qui ne detruit
 * que ce que `up()` a cree.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('retail_suppliers')) {
            Schema::create('retail_suppliers', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->string('name', 160);
                $table->string('contact_name', 120)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('email', 160)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('tax_id', 60)->nullable();
                $table->string('payment_terms', 120)->nullable();
                $table->string('status', 20)->default('active');
                $table->text('note')->nullable();

                $table->timestamps();

                $table->index(['company_id', 'name'], 'retail_suppliers_company_name_idx');
                $table->index(['company_id', 'status'], 'retail_suppliers_company_status_idx');
            });

            DB::statement("COMMENT ON TABLE retail_suppliers IS 'Fournisseurs du module Retail - nom indexe par tenant, statut active|inactive (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_units')) {
            Schema::create('retail_units', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->string('code', 20);
                $table->string('label', 60);
                // Facteur de conversion vers l'unite de base du tenant
                // (ex. 1 carton = 12 pieces -> 12.000). 1 par defaut.
                $table->decimal('conversion_factor', 12, 3)->default(1);
                $table->boolean('is_base')->default(false);
                $table->string('status', 20)->default('active');

                $table->timestamps();

                $table->unique(['company_id', 'code'], 'retail_units_company_code_unique');
            });

            DB::statement("COMMENT ON TABLE retail_units IS 'Referentiel d unites et conditionnements - code unique par tenant, facteur de conversion vers l unite de base (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_purchase_orders')) {
            Schema::create('retail_purchase_orders', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('supplier_id');
                $table->string('reference', 40);
                $table->string('status', 30)->default('draft');
                $table->timestamp('expected_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->unsignedBigInteger('total_minor')->nullable();
                $table->char('currency', 3)->default('XOF');
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();

                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_purchase_orders_company_reference_unique');
                $table->index(['company_id', 'supplier_id'], 'retail_purchase_orders_company_supplier_idx');
                $table->index(['company_id', 'location_id', 'status'], 'retail_purchase_orders_company_location_status_idx');
            });

            DB::statement("COMMENT ON TABLE retail_purchase_orders IS 'Bons de commande fournisseur Retail - reference unique par tenant, montants en minor units (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_purchase_order_items')) {
            Schema::create('retail_purchase_order_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->decimal('received_quantity', 12, 3)->default(0);
                $table->unsignedBigInteger('unit_price_minor');
                $table->unsignedBigInteger('line_total_minor');

                $table->timestamps();

                $table->index(['company_id', 'purchase_order_id'], 'retail_purchase_order_items_company_order_idx');
                $table->unique(['company_id', 'purchase_order_id', 'product_id'], 'retail_purchase_order_items_company_order_product_unique');
            });

            DB::statement("COMMENT ON TABLE retail_purchase_order_items IS 'Lignes de bon de commande Retail - quantite commandee et quantite deja recue (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_receivings')) {
            Schema::create('retail_receivings', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('purchase_order_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('reference', 40);
                $table->string('document_ref', 80)->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('received_by')->nullable();

                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_receivings_company_reference_unique');
                $table->index(['company_id', 'purchase_order_id'], 'retail_receivings_company_order_idx');
            });

            DB::statement("COMMENT ON TABLE retail_receivings IS 'Receptions de marchandises Retail - reference unique par tenant, rattachees a un bon de commande optionnel (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_receiving_items')) {
            Schema::create('retail_receiving_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('receiving_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->unsignedBigInteger('unit_cost_minor')->nullable();
                $table->unsignedBigInteger('movement_id')->nullable();

                $table->timestamps();

                $table->index(['company_id', 'receiving_id'], 'retail_receiving_items_company_receiving_idx');
            });

            DB::statement("COMMENT ON TABLE retail_receiving_items IS 'Lignes de reception Retail - quantite recue, cout unitaire, mouvement de stock genere (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_inventory_counts')) {
            Schema::create('retail_inventory_counts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('location_id');
                $table->timestamp('counted_at')->useCurrent();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('counted_by_user_id')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('note')->nullable();

                $table->timestamps();

                $table->index(['company_id', 'location_id', 'status'], 'retail_inventory_counts_company_location_status_idx');
            });

            DB::statement("COMMENT ON TABLE retail_inventory_counts IS 'Sessions de comptage d inventaire Retail - workflow draft|submitted|approved (BC-17/#10161).';");
        }

        if (! schemaTableExists('retail_inventory_count_items')) {
            Schema::create('retail_inventory_count_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('count_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('expected_qty', 12, 3)->nullable();
                $table->decimal('counted_qty', 12, 3)->nullable();
                $table->decimal('variance_qty', 12, 3)->nullable();
                $table->string('reason_code', 30)->nullable();

                $table->timestamps();

                $table->index(['company_id', 'count_id'], 'retail_inventory_count_items_company_count_idx');
                $table->unique(['company_id', 'count_id', 'product_id'], 'retail_inventory_count_items_company_count_product_unique');
            });

            DB::statement("COMMENT ON TABLE retail_inventory_count_items IS 'Lignes de comptage Retail - unique par (tenant, inventaire, produit), ecart calcule (BC-17/#10161).';");
        }

        // Conditionnement produit : `unit` (varchar libre) reste pour la
        // compatibilite, `unit_id` + `pack_size` portent le vrai modele.
        if (schemaTableExists('retail_products')) {
            Schema::table('retail_products', function (Blueprint $table): void {
                if (! Schema::hasColumn('retail_products', 'unit_id')) {
                    $table->unsignedBigInteger('unit_id')->nullable();
                }

                if (! Schema::hasColumn('retail_products', 'pack_size')) {
                    $table->decimal('pack_size', 12, 3)->nullable();
                }
            });
        }

        // Rattachement d'une entree `purchase` a son fournisseur et a son bon
        // de livraison : sans ces colonnes, le seul endroit ou ecrire « recu
        // de X » etait le champ `note` libre.
        if (schemaTableExists('retail_inventory_movements')) {
            Schema::table('retail_inventory_movements', function (Blueprint $table): void {
                if (! Schema::hasColumn('retail_inventory_movements', 'supplier_id')) {
                    $table->unsignedBigInteger('supplier_id')->nullable();
                }

                if (! Schema::hasColumn('retail_inventory_movements', 'document_ref')) {
                    $table->string('document_ref', 80)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (schemaTableExists('retail_inventory_movements')) {
            Schema::table('retail_inventory_movements', function (Blueprint $table): void {
                if (Schema::hasColumn('retail_inventory_movements', 'document_ref')) {
                    $table->dropColumn('document_ref');
                }

                if (Schema::hasColumn('retail_inventory_movements', 'supplier_id')) {
                    $table->dropColumn('supplier_id');
                }
            });
        }

        if (schemaTableExists('retail_products')) {
            Schema::table('retail_products', function (Blueprint $table): void {
                if (Schema::hasColumn('retail_products', 'pack_size')) {
                    $table->dropColumn('pack_size');
                }

                if (Schema::hasColumn('retail_products', 'unit_id')) {
                    $table->dropColumn('unit_id');
                }
            });
        }

        foreach ([
            'retail_inventory_count_items',
            'retail_inventory_counts',
            'retail_receiving_items',
            'retail_receivings',
            'retail_purchase_order_items',
            'retail_purchase_orders',
            'retail_units',
            'retail_suppliers',
        ] as $table) {
            if (schemaTableExists($table)) {
                Schema::dropIfExists($table);
            }
        }
    }
};
