<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10165 (BC-17 RETAIL) — journal des surventes.
 *
 * L'audit a releve un defaut de conception : la confirmation d'une commande
 * en ligne decremente le stock, et quand le stock est insuffisant le service
 * cree un mouvement `adjustment` de regularisation PUIS la vente. Le stock
 * reste coherent, mais le journal des mouvements se remplit d'ajustements
 * automatiques qu'un auditeur ne peut pas distinguer d'une correction
 * manuelle — et la survente elle-meme n'est visible nulle part.
 *
 * Cette table rend la survente EXPLICITE et consultable :
 *  - `requested_quantity` : ce que la commande demandait ;
 *  - `available_quantity` : ce que le stock contenait reellement ;
 *  - `shortfall` : le manque comble par l'ajustement automatique ;
 *  - `status` : `open` tant que personne ne l'a traitee, `resolved` ensuite.
 *
 * Le mouvement `adjustment` reste cree (le stock doit rester coherent), mais
 * il porte desormais `reference_type = 'retail_oversell'` et son
 * `reference_id` pointe sur cette ligne : l'ajustement n'est plus anonyme.
 *
 * Tenant-scoped, sans FK (conventions migrations tenant §2.6), idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (schemaTableExists('retail_stock_oversells')) {
            return;
        }

        Schema::create('retail_stock_oversells', function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();

            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('order_reference', 40)->nullable();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_name', 200)->nullable();

            $table->decimal('requested_quantity', 12, 3);
            $table->decimal('available_quantity', 12, 3);
            $table->decimal('shortfall', 12, 3);

            $table->string('status', 20)->default('open');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('resolved_by_user_id')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(
                ['company_id', 'status', 'created_at'],
                'retail_stock_oversells_company_status_idx'
            );
            $table->index(
                ['company_id', 'product_id'],
                'retail_stock_oversells_company_product_idx'
            );
        });

        DB::statement(
            "COMMENT ON TABLE retail_stock_oversells IS 'Surventes constatees a la confirmation d une commande en ligne - rend explicite l ajustement automatique de stock (BC-17/#10165).';"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_stock_oversells');
    }
};
