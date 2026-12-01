<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verticale PRODUCTION (BC-42) — schema complet.
 *
 * Spec : docs/specifications/SOLUTION_PRODUCTION.md §3.
 * Issues : #10051 (socle), #10052 (disponibilite), #10053 (commande),
 * #10054 (decoupage), #10055 (approvisionnement), #10056 (qualite),
 * #10057 (RBAC producteur).
 *
 * ## Pourquoi une seule migration pour 9 tables
 *
 * Les tables forment UN agregat de lecture : un ordre de production sans ses
 * taches, ses besoins matiere et ses controles n'a aucun sens. Les separer
 * en 9 migrations donnerait 9 etats intermediaires ou le schema est
 * incoherent — et 9 occasions d'oublier la RLS sur l'une d'elles (lecon
 * #9897 : une table oubliee est une fuite silencieuse).
 *
 * ## Conventions respectees
 *
 * - `company_id` uuid, **sans FK** (conventions migrations tenant §2.6) ;
 * - index nommes explicitement (`{table}_{colonnes}_index`) ;
 * - idempotente (`schemaTableExists`) ;
 * - `down()` ne detruit QUE ce que ce fichier cree (lecon #8207) ;
 * - RLS posee dans le MEME lot que la creation (ADR-9879).
 *
 * ## Le choix `quantity` en decimal(15,3)
 *
 * Un atelier manipule des metres de tissu, des kilos de resine, des pieces.
 * `decimal(15,3)` couvre les trois sans arrondi flottant : un `float` sur
 * une quantite de matiere finit par produire des « 0.30000000000000004 »
 * qui font echouer une comparaison de couverture.
 */
return new class extends Migration
{
    /** Tables creees par ce fichier, dans l'ordre de dependance logique. */
    private const TABLES = [
        'production_workshops',
        'production_suppliers',
        'production_producer_profiles',
        'production_order_requests',
        'production_work_orders',
        'production_tasks',
        'production_material_requirements',
        'production_material_orders',
        'production_material_order_lines',
        'production_quality_checks',
    ];

    public function up(): void
    {
        if (! schemaTableExists('production_workshops')) {
            Schema::create('production_workshops', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 190);
                $table->string('code', 40)->nullable();
                $table->string('location', 190)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active'], 'production_workshops_company_active_index');
                $table->unique(['company_id', 'code'], 'production_workshops_company_code_unique');
            });
        }

        if (! schemaTableExists('production_suppliers')) {
            Schema::create('production_suppliers', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 190);
                $table->string('contact_name', 190)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 190)->nullable();
                $table->string('address', 255)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active'], 'production_suppliers_company_active_index');
            });
        }

        if (! schemaTableExists('production_producer_profiles')) {
            Schema::create('production_producer_profiles', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->boolean('is_active')->default(true);
                $table->timestamp('declared_at')->nullable();
                $table->timestamps();

                // Un employe ne se declare qu'une fois : la contrainte est
                // portee par la base, pas seulement par l'action.
                $table->unique(['company_id', 'employee_id'], 'production_producer_profiles_company_employee_unique');
            });
        }

        if (! schemaTableExists('production_order_requests')) {
            Schema::create('production_order_requests', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->string('source', 20)->default('public_space');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_label', 190);
                $table->decimal('quantity', 15, 3)->default(1);
                $table->string('customer_name', 190)->nullable();
                $table->string('customer_phone', 40)->nullable();
                $table->string('customer_email', 190)->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('received');
                $table->string('idempotency_key', 120)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_order_requests_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'production_order_requests_company_idem_unique');
                $table->index(['company_id', 'status'], 'production_order_requests_company_status_index');
            });
        }

        if (! schemaTableExists('production_work_orders')) {
            Schema::create('production_work_orders', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->unsignedBigInteger('order_request_id')->nullable();
                $table->unsignedBigInteger('workshop_id')->nullable();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_label', 190);
                $table->decimal('quantity', 15, 3)->default(1);
                $table->string('status', 30)->default('planned');
                $table->unsignedInteger('required_tasks_total')->default(0);
                $table->unsignedInteger('required_tasks_done')->default(0);
                $table->timestamp('due_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('cancellation_reason', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_work_orders_company_reference_unique');
                $table->index(['company_id', 'status'], 'production_work_orders_company_status_index');
                $table->index(['company_id', 'workshop_id', 'status'], 'production_work_orders_company_workshop_status_index');
                $table->index(['company_id', 'order_request_id'], 'production_work_orders_company_request_index');
            });
        }

        if (! schemaTableExists('production_tasks')) {
            Schema::create('production_tasks', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('label', 190);
                $table->string('kind', 30)->default('transformation');
                $table->string('status', 20)->default('todo');
                $table->boolean('is_required')->default(true);
                $table->unsignedBigInteger('assigned_employee_id')->nullable();
                $table->decimal('estimated_hours', 8, 2)->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedBigInteger('completed_by')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'work_order_id'], 'production_tasks_company_work_order_index');
                $table->index(['company_id', 'assigned_employee_id', 'status'], 'production_tasks_company_employee_status_index');
            });
        }

        if (! schemaTableExists('production_material_requirements')) {
            Schema::create('production_material_requirements', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('material_label', 190);
                $table->string('material_sku', 80)->nullable();
                $table->decimal('quantity_required', 15, 3);
                $table->decimal('quantity_available', 15, 3)->default(0);
                $table->decimal('quantity_covered', 15, 3)->default(0);
                $table->string('unit', 20)->default('unit');
                $table->string('status', 30)->default('missing');
                $table->unsignedBigInteger('material_order_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'work_order_id'], 'production_material_requirements_company_work_order_index');
                $table->index(['company_id', 'status'], 'production_material_requirements_company_status_index');
            });
        }

        if (! schemaTableExists('production_material_orders')) {
            Schema::create('production_material_orders', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->unsignedBigInteger('work_order_id');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestamp('expected_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->string('idempotency_key', 120)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_material_orders_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'production_material_orders_company_idem_unique');
                $table->index(['company_id', 'work_order_id'], 'production_material_orders_company_work_order_index');
            });
        }

        if (! schemaTableExists('production_material_order_lines')) {
            Schema::create('production_material_order_lines', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('material_order_id');
                $table->unsignedBigInteger('material_requirement_id')->nullable();
                $table->string('material_label', 190);
                $table->decimal('quantity', 15, 3);
                $table->string('unit', 20)->default('unit');
                $table->unsignedBigInteger('unit_cost_minor')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'material_order_id'], 'production_material_order_lines_company_order_index');
            });
        }

        if (! schemaTableExists('production_quality_checks')) {
            Schema::create('production_quality_checks', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('result', 20)->default('pending');
                $table->decimal('checked_quantity', 15, 3)->default(0);
                $table->decimal('rejected_quantity', 15, 3)->default(0);
                $table->string('defect_reason', 255)->nullable();
                $table->unsignedBigInteger('checked_by')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'work_order_id', 'result'], 'production_quality_checks_company_order_result_index');
            });
        }

        $this->applyRowLevelSecurity();
    }

    /**
     * ADR-9879 — la politique est posee au moment de la creation.
     *
     * Une table creee sans politique est une table qu'on oublie : le lot
     * #9896 a du « reparer des politiques manquantes » precisement parce que
     * la RLS avait ete traitee comme une etape ulterieure.
     */
    private function applyRowLevelSecurity(): void
    {
        foreach (self::TABLES as $table) {
            if (! schemaTableExists($table)) {
                continue;
            }

            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");

            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            DB::statement(<<<SQL
                CREATE POLICY {$table}_tenant_isolation
                ON {$table}
                USING (company_id::text = current_setting('app.current_company_id', true))
                WITH CHECK (company_id::text = current_setting('app.current_company_id', true))
                SQL);
        }
    }

    public function down(): void
    {
        // Ordre inverse : les lignes avant les entetes.
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
